<?php
/**
 * Leserkonto: Anmelden per Mail-Link ohne Passwort, Merkliste auf allen Geräten.
 *
 * - /konto/ zeigt das Formular (abgemeldet) oder Konto und Merkliste (angemeldet).
 * - REST POST sehenswert/v1/konto/link  { email }  schickt einen Anmeldelink (Brevo, 30 Minuten gültig).
 * - /konto/?sw_t=TOKEN meldet an und legt das Konto beim ersten Mal an (Rolle „leser“).
 * - REST GET/POST sehenswert/v1/merkliste  liest bzw. speichert die Liste (User-Meta sw_merkliste).
 * - REST POST sehenswert/v1/konto/loeschen  löscht das Konto samt Merkliste.
 * Leser sehen kein wp-admin und keine Werkzeugleiste. Angemeldete bekommen keine Seiten aus dem Cache.
 */

defined( 'ABSPATH' ) || exit;

const SW_KONTO_ROLLE  = 'leser';
const SW_KONTO_GUELTIG = 1800;

add_action( 'init', function () {
	if ( ! get_role( SW_KONTO_ROLLE ) ) {
		add_role( SW_KONTO_ROLLE, 'Leser*in', array( 'read' => true ) );
	}
} );

/** Ist der Nutzer nur Leser*in (kein Redaktionskonto)? */
function sw_konto_nur_leser( $u = null ) {
	$u = $u ? $u : wp_get_current_user();
	return $u && $u->exists() && in_array( SW_KONTO_ROLLE, (array) $u->roles, true ) && ! user_can( $u, 'edit_posts' );
}

// Kein wp-admin und keine Werkzeugleiste für Leser*innen.
add_action( 'admin_init', function () {
	if ( sw_konto_nur_leser() && ! wp_doing_ajax() ) {
		wp_safe_redirect( home_url( '/konto/' ) );
		exit;
	}
} );
add_filter( 'show_admin_bar', function ( $an ) {
	return sw_konto_nur_leser() ? false : $an;
} );
// Angemeldet bleiben: ein Jahr.
add_filter( 'auth_cookie_expiration', function ( $s, $uid, $merken ) {
	return ( $merken && sw_konto_nur_leser( get_userdata( $uid ) ) ) ? YEAR_IN_SECONDS : $s;
}, 10, 3 );

/** Mail über Brevo (Transaktionsmail). */
function sw_konto_mail( $an, $betreff, $html, $text ) {
	if ( ! function_exists( 'sw_nl_schluessel' ) || ! sw_nl_schluessel() ) {
		return false;
	}
	$r = wp_remote_post( 'https://api.brevo.com/v3/smtp/email', array(
		'timeout' => 15,
		'headers' => array( 'api-key' => sw_nl_schluessel(), 'Content-Type' => 'application/json', 'Accept' => 'application/json' ),
		'body'    => wp_json_encode( array(
			'sender'      => array( 'name' => 'SEHENSWERT', 'email' => 'redaktion@sehenswert.art' ),
			'to'          => array( array( 'email' => $an ) ),
			'subject'     => $betreff,
			'htmlContent' => $html,
			'textContent' => $text,
			'tags'        => array( 'konto-link' ),
		) ),
	) );
	return ! is_wp_error( $r ) && wp_remote_retrieve_response_code( $r ) < 300;
}

/** Sichere Rücksprungadresse (nur eigene Seiten). */
function sw_konto_ziel( $z ) {
	$z = is_string( $z ) ? $z : '';
	if ( '' === $z || '/' !== $z[0] || 0 === strpos( $z, '//' ) ) {
		return '/gemerkt/';
	}
	return substr( preg_replace( '/[^A-Za-z0-9\/\-_?=&.#%]/', '', $z ), 0, 200 );
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'sehenswert/v1', '/konto/link', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'sw_konto_link',
	) );
	register_rest_route( 'sehenswert/v1', '/merkliste', array(
		array(
			'methods'             => 'GET',
			'permission_callback' => 'is_user_logged_in',
			'callback'            => function () {
				return array( 'liste' => sw_merkliste_lesen( get_current_user_id() ) );
			},
		),
		array(
			'methods'             => 'POST',
			'permission_callback' => 'is_user_logged_in',
			'callback'            => function ( WP_REST_Request $req ) {
				$l = sw_merkliste_pruefen( $req->get_param( 'liste' ) );
				update_user_meta( get_current_user_id(), 'sw_merkliste', $l );
				return array( 'liste' => $l );
			},
		),
	) );
	register_rest_route( 'sehenswert/v1', '/konto/loeschen', array(
		'methods'             => 'POST',
		'permission_callback' => function () {
			return sw_konto_nur_leser();
		},
		'callback'            => function () {
			require_once ABSPATH . 'wp-admin/includes/user.php';
			$id = get_current_user_id();
			wp_logout();
			wp_delete_user( $id );
			return array( 'ok' => true );
		},
	) );
} );

/** Merkliste auf [{t, id}] mit bekannten Typen begrenzen. */
function sw_merkliste_pruefen( $l ) {
	$aus = array();
	$da  = array();
	foreach ( is_array( $l ) ? $l : array() as $m ) {
		$t  = is_array( $m ) ? (string) ( $m['t'] ?? '' ) : '';
		$id = is_array( $m ) ? absint( $m['id'] ?? 0 ) : 0;
		if ( $id && in_array( $t, array( 'a', 'e', 'o', 't' ), true ) && ! isset( $da[ $t . $id ] ) ) {
			$da[ $t . $id ] = 1;
			$aus[]          = array( 't' => $t, 'id' => $id );
		}
		if ( count( $aus ) >= 500 ) {
			break;
		}
	}
	return $aus;
}
/** Gespeicherte Merkliste. */
function sw_merkliste_lesen( $uid ) {
	return sw_merkliste_pruefen( get_user_meta( $uid, 'sw_merkliste', true ) );
}

/** Anmeldelink anfordern. Antwortet immer gleich, damit niemand herausfindet, wer ein Konto hat. */
function sw_konto_link( WP_REST_Request $req ) {
	$mail = sanitize_email( (string) $req->get_param( 'email' ) );
	if ( ! is_email( $mail ) ) {
		return new WP_Error( 'sw_mail', 'Bitte eine gültige E-Mail-Adresse eingeben.', array( 'status' => 400 ) );
	}
	if ( '' !== (string) $req->get_param( 'website' ) ) {
		return array( 'ok' => true ); // Falle für Bots.
	}
	$ip   = md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) . wp_salt( 'nonce' ) ); // phpcs:ignore
	$n_ip = (int) get_transient( 'sw_kl_ip_' . $ip );
	if ( $n_ip >= 8 || get_transient( 'sw_kl_m_' . md5( strtolower( $mail ) ) ) ) {
		return new WP_Error( 'sw_oft', 'Gerade wurde schon ein Link verschickt. Bitte schau in dein Postfach oder versuch es in ein paar Minuten noch einmal.', array( 'status' => 429 ) );
	}
	set_transient( 'sw_kl_ip_' . $ip, $n_ip + 1, HOUR_IN_SECONDS );
	set_transient( 'sw_kl_m_' . md5( strtolower( $mail ) ), 1, MINUTE_IN_SECONDS );

	$token = wp_generate_password( 40, false, false );
	set_transient( 'sw_kt_' . hash( 'sha256', $token ), array( 'm' => strtolower( $mail ), 'z' => sw_konto_ziel( $req->get_param( 'ziel' ) ) ), SW_KONTO_GUELTIG );
	$link = add_query_arg( 'sw_t', $token, home_url( '/konto/' ) );
	$neu  = ! get_user_by( 'email', $mail );

	$satz = $neu ? 'Mit diesem Link legst du dein kostenloses Konto bei SEHENSWERT an und bist gleich angemeldet.' : 'Mit diesem Link meldest du dich bei SEHENSWERT an.';
	$html = '<div style="font-family:Helvetica,Arial,sans-serif;max-width:520px;margin:0 auto;padding:32px 24px;color:#0b0b0b">'
		. '<p style="font-size:13px;letter-spacing:.12em;text-transform:uppercase;margin:0 0 24px">SEHENSWERT</p>'
		. '<p style="font-size:20px;line-height:1.4;margin:0 0 24px">' . esc_html( $satz ) . '</p>'
		. '<p style="margin:0 0 28px"><a href="' . esc_url( $link ) . '" style="display:inline-block;background:#0b0b0b;color:#fff;text-decoration:none;padding:14px 22px;font-size:16px">Jetzt anmelden</a></p>'
		. '<p style="font-size:14px;line-height:1.5;color:#6b6b6b;margin:0">Der Link gilt 30 Minuten und nur einmal. Wenn du das nicht angefordert hast, ignoriere diese Mail einfach, dann passiert nichts.</p>'
		. '<p style="font-size:13px;line-height:1.5;color:#6b6b6b;margin:32px 0 0;border-top:1px solid #ddd;padding-top:16px">SEHENSWERT · nolte/hammer GmbH &amp; Co. KG · Krüselblick 4 · 48341 Altenberge · <a href="' . esc_url( home_url( '/impressum/' ) ) . '" style="color:#6b6b6b">Impressum</a> · <a href="' . esc_url( home_url( '/datenschutz/' ) ) . '" style="color:#6b6b6b">Datenschutz</a></p></div>';
	$text = $satz . "\n\n" . $link . "\n\nDer Link gilt 30 Minuten und nur einmal. Wenn du das nicht angefordert hast, ignoriere diese Mail einfach.\n\nSEHENSWERT · nolte/hammer GmbH & Co. KG · Krüselblick 4 · 48341 Altenberge";

	if ( ! sw_konto_mail( $mail, 'Dein Anmeldelink für SEHENSWERT', $html, $text ) ) {
		return new WP_Error( 'sw_versand', 'Die Mail konnte gerade nicht verschickt werden. Bitte versuch es später noch einmal.', array( 'status' => 502 ) );
	}
	return array( 'ok' => true );
}

// Link einlösen: /konto/?sw_t=…
add_action( 'template_redirect', function () {
	if ( 'konto' !== get_query_var( 'sw_seite' ) ) {
		return;
	}
	nocache_headers();
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	if ( isset( $_GET['sw_abmelden'] ) && isset( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'sw_abmelden' ) ) { // phpcs:ignore
		wp_logout();
		wp_safe_redirect( home_url( '/konto/?abgemeldet=1' ) );
		exit;
	}
	if ( empty( $_GET['sw_t'] ) ) { // phpcs:ignore
		return;
	}
	$token = preg_replace( '/[^A-Za-z0-9]/', '', (string) wp_unslash( $_GET['sw_t'] ) ); // phpcs:ignore
	$key   = 'sw_kt_' . hash( 'sha256', $token );
	$d     = get_transient( $key );
	delete_transient( $key );
	if ( ! is_array( $d ) || empty( $d['m'] ) ) {
		wp_safe_redirect( home_url( '/konto/?abgelaufen=1' ) );
		exit;
	}
	$u = get_user_by( 'email', $d['m'] );
	if ( ! $u ) {
		$login = 'leser_' . substr( md5( $d['m'] . wp_salt( 'auth' ) ), 0, 12 );
		$uid   = wp_insert_user( array(
			'user_login'   => $login,
			'user_email'   => $d['m'],
			'user_pass'    => wp_generate_password( 48, true, true ),
			'role'         => SW_KONTO_ROLLE,
			'display_name' => strstr( $d['m'], '@', true ),
		) );
		if ( is_wp_error( $uid ) ) {
			wp_safe_redirect( home_url( '/konto/?fehler=1' ) );
			exit;
		}
		update_user_meta( $uid, 'show_admin_bar_front', 'false' );
		update_user_meta( $uid, 'sw_konto_seit', current_time( 'mysql' ) );
		$u = get_userdata( $uid );
	}
	wp_set_current_user( $u->ID );
	wp_set_auth_cookie( $u->ID, true, true );
	update_user_meta( $u->ID, 'sw_konto_zuletzt', current_time( 'mysql' ) );
	wp_safe_redirect( home_url( add_query_arg( 'willkommen', '1', $d['z'] ) ) );
	exit;
}, 1 );

// Angemeldete: Schnittstelle für die Merkliste ins Seiten-Skript geben (Seite kommt dann nie aus dem Cache).
add_action( 'wp_enqueue_scripts', function () {
	$an = is_user_logged_in();
	$d  = array( 'an' => $an, 'api' => rest_url( 'sehenswert/v1/' ) );
	if ( $an ) {
		$d['nonce'] = wp_create_nonce( 'wp_rest' );
		$d['u']     = get_current_user_id();
		$d['plus']  = function_exists( 'sw_plus_aktiv' ) && sw_plus_aktiv();
	}
	$d['pv'] = function_exists( 'sw_plus_verkauf' ) && sw_plus_verkauf();
	wp_add_inline_script( 'sehenswert', 'window.swKonto=' . wp_json_encode( $d ) . ';', 'before' );
}, 20 );
