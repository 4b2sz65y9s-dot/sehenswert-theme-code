<?php
/**
 * SEHENSWERT Plus kaufen: Stripe Checkout (Abo), Rückmeldung per Webhook, Plus am Leserkonto.
 *
 * Einstellungen > Plus (Stripe): geheimer Schlüssel (sk_test_… / sk_live_…, wird nie angezeigt).
 * Ein Knopf legt Produkt, beide Preise und den Webhook bei Stripe an und speichert die IDs.
 * Verkauf öffentlich erst mit Häkchen „Verkauf freigeben“; vorher sehen nur Admins die Kaufknöpfe.
 *
 * User-Meta: sw_stripe_kunde, sw_plus_abo, sw_plus_status, sw_plus_bis (Unix), sw_plus_endet (1 = gekündigt zum Laufzeitende), sw_plus_plan.
 * REST: POST plus/kaufen {plan}, POST plus/verwalten, POST stripe (Webhook), POST plus/kuendigen, POST plus/widerrufen.
 */

defined( 'ABSPATH' ) || exit;

const SW_PLUS_PREISE = array(
	'jahr'  => array( 'cent' => 999, 'intervall' => 'year', 'name' => '9,99 € im Jahr' ),
	'monat' => array( 'cent' => 149, 'intervall' => 'month', 'name' => '1,49 € im Monat' ),
);

/** Geheimer Stripe-Schlüssel. */
function sw_stripe_sk() {
	return (string) get_option( 'sw_stripe_sk', '' );
}
/** Testmodus? */
function sw_stripe_test() {
	return 0 === strpos( sw_stripe_sk(), 'sk_test_' ) || 0 === strpos( sw_stripe_sk(), 'rk_test_' );
}
/** Alles eingerichtet (Schlüssel, Preise, Webhook)? */
function sw_stripe_bereit() {
	return sw_stripe_sk() && get_option( 'sw_stripe_preis_jahr' ) && get_option( 'sw_stripe_preis_monat' ) && get_option( 'sw_stripe_wh' );
}
/** Dürfen die Kaufknöpfe gezeigt werden? */
function sw_plus_verkauf() {
	return sw_stripe_bereit() && ( get_option( 'sw_plus_verkauf' ) || current_user_can( 'manage_options' ) );
}
/** Hat das Konto gerade Plus? */
function sw_plus_aktiv( $uid = 0 ) {
	$uid = $uid ? $uid : get_current_user_id();
	if ( ! $uid ) {
		return false;
	}
	$st = get_user_meta( $uid, 'sw_plus_status', true );
	return in_array( $st, array( 'active', 'trialing', 'past_due' ), true ) && (int) get_user_meta( $uid, 'sw_plus_bis', true ) + DAY_IN_SECONDS > time();
}

/** Aufruf der Stripe-API (Formular-Kodierung). */
function sw_stripe( $methode, $pfad, $daten = array() ) {
	$args = array(
		'method'  => $methode,
		'timeout' => 20,
		'headers' => array( 'Authorization' => 'Bearer ' . sw_stripe_sk(), 'Stripe-Version' => '2024-06-20' ),
	);
	if ( $daten ) {
		$args['body'] = http_build_query( $daten, '', '&' );
	}
	$r = wp_remote_request( 'https://api.stripe.com/v1/' . ltrim( $pfad, '/' ), $args );
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	$j = json_decode( wp_remote_retrieve_body( $r ), true );
	if ( wp_remote_retrieve_response_code( $r ) >= 300 ) {
		return new WP_Error( 'sw_stripe', $j['error']['message'] ?? 'Stripe-Fehler', array( 'status' => 502 ) );
	}
	return $j;
}

/** Produkt, Preise (per lookup_key wiederverwendet), Steuersatz 19 % und Webhook bei Stripe anlegen. */
function sw_stripe_einrichten() {
	$prod_id = '';
	foreach ( SW_PLUS_PREISE as $plan => $p ) {
		$da = sw_stripe( 'GET', 'prices?active=true&lookup_keys%5B%5D=plus_' . $plan );
		if ( ! is_wp_error( $da ) && ! empty( $da['data'][0]['id'] ) && (int) $da['data'][0]['unit_amount'] === $p['cent'] ) {
			update_option( 'sw_stripe_preis_' . $plan, $da['data'][0]['id'], false );
			$prod_id = $da['data'][0]['product'];
			continue;
		}
		if ( ! $prod_id ) {
			$prod = sw_stripe( 'POST', 'products', array( 'name' => 'SEHENSWERT Plus', 'description' => 'Zusatzfunktionen für SEHENSWERT, jederzeit kündbar.' ) );
			if ( is_wp_error( $prod ) ) {
				return $prod;
			}
			$prod_id = $prod['id'];
		}
		$pr = sw_stripe( 'POST', 'prices', array(
			'product'             => $prod_id,
			'currency'            => 'eur',
			'unit_amount'         => $p['cent'],
			'recurring'           => array( 'interval' => $p['intervall'] ),
			'tax_behavior'        => 'inclusive',
			'lookup_key'          => 'plus_' . $plan,
			'transfer_lookup_key' => 'true',
			'nickname'            => 'Plus ' . $p['name'],
		) );
		if ( is_wp_error( $pr ) ) {
			return $pr;
		}
		update_option( 'sw_stripe_preis_' . $plan, $pr['id'], false );
	}
	$satz = get_option( 'sw_stripe_steuer' );
	$tr   = $satz ? sw_stripe( 'GET', 'tax_rates/' . rawurlencode( $satz ) ) : null;
	if ( ! $satz || is_wp_error( $tr ) || empty( $tr['active'] ) || (bool) $tr['livemode'] === sw_stripe_test() ) {
		$tr = sw_stripe( 'POST', 'tax_rates', array( 'display_name' => 'USt.', 'description' => 'Umsatzsteuer 19 %', 'percentage' => '19', 'inclusive' => 'true', 'country' => 'DE', 'jurisdiction' => 'DE' ) );
		if ( is_wp_error( $tr ) ) {
			return $tr;
		}
		update_option( 'sw_stripe_steuer', $tr['id'], false );
	}
	$alt = get_option( 'sw_stripe_wh_id' );
	if ( $alt ) {
		sw_stripe( 'DELETE', 'webhook_endpoints/' . $alt );
	}
	$wh = sw_stripe( 'POST', 'webhook_endpoints', array(
		'url'            => rest_url( 'sehenswert/v1/stripe' ),
		'description'    => 'SEHENSWERT Plus',
		'enabled_events' => array( 'checkout.session.completed', 'customer.subscription.created', 'customer.subscription.updated', 'customer.subscription.deleted', 'invoice.paid', 'invoice.payment_failed' ),
	) );
	if ( is_wp_error( $wh ) ) {
		return $wh;
	}
	update_option( 'sw_stripe_wh', $wh['secret'], false );
	update_option( 'sw_stripe_wh_id', $wh['id'], false );
	update_option( 'sw_stripe_produkt', $prod_id, false );
	return true;
}

/** Stripe-Kunde zum Konto (anlegen, wenn nötig). */
function sw_stripe_kunde( $uid ) {
	$k = get_user_meta( $uid, 'sw_stripe_kunde', true );
	if ( $k ) {
		return $k;
	}
	$u = get_userdata( $uid );
	$c = sw_stripe( 'POST', 'customers', array( 'email' => $u->user_email, 'metadata' => array( 'wp_user' => $uid ) ) );
	if ( is_wp_error( $c ) ) {
		return $c;
	}
	update_user_meta( $uid, 'sw_stripe_kunde', $c['id'] );
	return $c['id'];
}

/** Abo-Daten aus Stripe ins Konto schreiben. */
function sw_plus_abo_merken( $sub ) {
	$uid = absint( $sub['metadata']['wp_user'] ?? 0 );
	if ( ! $uid && ! empty( $sub['customer'] ) ) {
		$q   = get_users( array( 'meta_key' => 'sw_stripe_kunde', 'meta_value' => $sub['customer'], 'number' => 1, 'fields' => 'ID' ) ); // phpcs:ignore
		$uid = $q ? (int) $q[0] : 0;
	}
	if ( ! $uid || ! get_userdata( $uid ) ) {
		return;
	}
	$ende = $sub['current_period_end'] ?? ( $sub['items']['data'][0]['current_period_end'] ?? 0 );
	$pid  = $sub['items']['data'][0]['price']['id'] ?? '';
	update_user_meta( $uid, 'sw_plus_abo', $sub['id'] );
	update_user_meta( $uid, 'sw_plus_status', $sub['status'] );
	update_user_meta( $uid, 'sw_plus_bis', (int) $ende );
	update_user_meta( $uid, 'sw_plus_endet', ! empty( $sub['cancel_at_period_end'] ) || 'canceled' === $sub['status'] ? 1 : 0 );
	update_user_meta( $uid, 'sw_plus_plan', get_option( 'sw_stripe_preis_monat' ) === $pid ? 'monat' : 'jahr' );
	if ( ! empty( $sub['customer'] ) ) {
		update_user_meta( $uid, 'sw_stripe_kunde', $sub['customer'] );
	}
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'sehenswert/v1', '/plus/kaufen', array(
		'methods'             => 'POST',
		'permission_callback' => 'is_user_logged_in',
		'callback'            => 'sw_plus_kaufen',
	) );
	register_rest_route( 'sehenswert/v1', '/plus/verwalten', array(
		'methods'             => 'POST',
		'permission_callback' => 'is_user_logged_in',
		'callback'            => function () {
			$k = get_user_meta( get_current_user_id(), 'sw_stripe_kunde', true );
			if ( ! $k || ! sw_stripe_sk() ) {
				return new WP_Error( 'sw_kein', 'Kein Abo gefunden.', array( 'status' => 404 ) );
			}
			$s = sw_stripe( 'POST', 'billing_portal/sessions', array( 'customer' => $k, 'return_url' => home_url( '/konto/' ), 'locale' => 'de' ) );
			return is_wp_error( $s ) ? $s : array( 'url' => $s['url'] );
		},
	) );
	register_rest_route( 'sehenswert/v1', '/stripe', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'sw_stripe_webhook',
	) );
	register_rest_route( 'sehenswert/v1', '/plus/beenden', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'sw_plus_beenden',
	) );
} );

/** Checkout-Sitzung für das Abo. */
function sw_plus_kaufen( WP_REST_Request $req ) {
	if ( ! sw_plus_verkauf() ) {
		return new WP_Error( 'sw_zu', 'Plus ist noch nicht buchbar.', array( 'status' => 403 ) );
	}
	$uid = get_current_user_id();
	if ( sw_plus_aktiv( $uid ) ) {
		return array( 'url' => home_url( '/konto/' ) );
	}
	$plan  = 'monat' === $req->get_param( 'plan' ) ? 'monat' : 'jahr';
	$kunde = sw_stripe_kunde( $uid );
	if ( is_wp_error( $kunde ) ) {
		return $kunde;
	}
	$s = sw_stripe( 'POST', 'checkout/sessions', array(
		'mode'                 => 'subscription',
		'customer'             => $kunde,
		'client_reference_id'  => $uid,
		'line_items'           => array( array_filter( array( 'price' => get_option( 'sw_stripe_preis_' . $plan ), 'quantity' => 1, 'tax_rates' => get_option( 'sw_stripe_steuer' ) ? array( get_option( 'sw_stripe_steuer' ) ) : null ) ) ),
		'subscription_data'    => array( 'metadata' => array( 'wp_user' => $uid ) ),
		'locale'               => 'de',
		'billing_address_collection' => 'auto',
		'custom_text'          => array(
			'submit' => array( 'message' => 'Es gelten die [Bedingungen für SEHENSWERT Plus](' . home_url( '/plus/bedingungen/' ) . ') mit Widerrufsbelehrung. Jederzeit kündbar zum Ende der Laufzeit unter [sehenswert.art/plus/beenden](' . home_url( '/plus/beenden/' ) . ').' ),
		),
		'success_url'          => home_url( '/konto/?plus=danke' ),
		'cancel_url'           => home_url( '/plus/' ),
	) );
	return is_wp_error( $s ) ? $s : array( 'url' => $s['url'] );
}

/** Webhook: Signatur prüfen, Abo ins Konto übernehmen. */
function sw_stripe_webhook( WP_REST_Request $req ) {
	$roh = $req->get_body();
	$sig = (string) $req->get_header( 'stripe_signature' );
	$geh = (string) get_option( 'sw_stripe_wh' );
	$t   = '';
	$v1  = array();
	foreach ( explode( ',', $sig ) as $teil ) {
		$kv = explode( '=', trim( $teil ), 2 );
		if ( 2 === count( $kv ) ) {
			if ( 't' === $kv[0] ) {
				$t = $kv[1];
			} elseif ( 'v1' === $kv[0] ) {
				$v1[] = $kv[1];
			}
		}
	}
	$soll = hash_hmac( 'sha256', $t . '.' . $roh, $geh );
	$ok   = $geh && $t && abs( time() - (int) $t ) < 600;
	if ( $ok ) {
		$ok = false;
		foreach ( $v1 as $v ) {
			$ok = $ok || hash_equals( $soll, $v );
		}
	}
	if ( ! $ok ) {
		return new WP_Error( 'sw_sig', 'Signatur ungültig', array( 'status' => 400 ) );
	}
	$e   = json_decode( $roh, true );
	$obj = $e['data']['object'] ?? array();
	switch ( $e['type'] ?? '' ) {
		case 'checkout.session.completed':
			$uid = absint( $obj['client_reference_id'] ?? 0 );
			if ( $uid && ! empty( $obj['customer'] ) ) {
				update_user_meta( $uid, 'sw_stripe_kunde', $obj['customer'] );
			}
			if ( ! empty( $obj['subscription'] ) ) {
				$sub = sw_stripe( 'GET', 'subscriptions/' . rawurlencode( $obj['subscription'] ) );
				if ( ! is_wp_error( $sub ) ) {
					sw_plus_abo_merken( $sub );
				}
			}
			break;
		case 'customer.subscription.created':
		case 'customer.subscription.updated':
		case 'customer.subscription.deleted':
		case 'invoice.paid':
		case 'invoice.payment_failed':
			$sid = 'invoice' === ( $obj['object'] ?? '' ) ? ( $obj['subscription'] ?? ( $obj['parent']['subscription_details']['subscription'] ?? '' ) ) : ( $obj['id'] ?? '' );
			if ( $sid ) {
				$sub = sw_stripe( 'GET', 'subscriptions/' . rawurlencode( $sid ) );
				if ( ! is_wp_error( $sub ) ) {
					sw_plus_abo_merken( $sub );
				}
			}
			break;
	}
	return array( 'ok' => true );
}

/** Mail an die Redaktion (Hinweis auf Handarbeit). */
function sw_plus_mail_redaktion( $betreff, $text ) {
	return function_exists( 'sw_konto_mail' ) ? sw_konto_mail( 'redaktion@sehenswert.art', $betreff, nl2br( esc_html( $text ) ), $text ) : false;
}

/**
 * Kündigen oder widerrufen ohne Anmeldung (§ 312k und § 356a BGB).
 * art = kuendigen (ordentlich, zum Laufzeitende) | ausserordentlich | widerruf (sofort, Erstattung durch die Redaktion).
 */
function sw_plus_beenden( WP_REST_Request $req ) {
	$mail = sanitize_email( (string) $req->get_param( 'email' ) );
	$name = sanitize_text_field( (string) $req->get_param( 'name' ) );
	$art  = in_array( $req->get_param( 'art' ), array( 'kuendigen', 'ausserordentlich', 'widerruf' ), true ) ? $req->get_param( 'art' ) : 'kuendigen';
	$grund = sanitize_textarea_field( (string) $req->get_param( 'grund' ) );
	if ( ! is_email( $mail ) || '' === $name ) {
		return new WP_Error( 'sw_feld', 'Bitte Name und E-Mail-Adresse angeben.', array( 'status' => 400 ) );
	}
	if ( '' !== (string) $req->get_param( 'website' ) ) {
		return array( 'ok' => true );
	}
	$ip = 'sw_pb_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) . wp_salt( 'nonce' ) ); // phpcs:ignore
	if ( (int) get_transient( $ip ) >= 10 ) {
		return new WP_Error( 'sw_oft', 'Zu viele Versuche. Bitte schreib uns an redaktion@sehenswert.art.', array( 'status' => 429 ) );
	}
	set_transient( $ip, (int) get_transient( $ip ) + 1, HOUR_IN_SECONDS );
	$mk = 'sw_pbm_' . md5( strtolower( $mail ) );
	if ( (int) get_transient( $mk ) >= 3 ) {
		return new WP_Error( 'sw_oft', 'Für diese Adresse ist schon eine Erklärung eingegangen. Bitte schau in dein Postfach oder schreib uns an redaktion@sehenswert.art.', array( 'status' => 429 ) );
	}
	set_transient( $mk, (int) get_transient( $mk ) + 1, HOUR_IN_SECONDS );
	$zeit = wp_date( 'j. F Y, H:i' ) . ' Uhr';
	$u    = get_user_by( 'email', $mail );
	$sub  = $u ? get_user_meta( $u->ID, 'sw_plus_abo', true ) : '';
	$bis  = '';
	$auto = false;
	if ( $sub && sw_stripe_sk() ) {
		if ( 'kuendigen' === $art ) {
			$r = sw_stripe( 'POST', 'subscriptions/' . rawurlencode( $sub ), array( 'cancel_at_period_end' => 'true' ) );
		} else {
			$r = sw_stripe( 'DELETE', 'subscriptions/' . rawurlencode( $sub ) );
		}
		if ( ! is_wp_error( $r ) ) {
			sw_plus_abo_merken( $r );
			$auto = true;
			$bis  = 'kuendigen' === $art ? wp_date( 'j. F Y', (int) get_user_meta( $u->ID, 'sw_plus_bis', true ) ) : '';
		}
	}
	$titel = array( 'kuendigen' => 'Kündigung', 'ausserordentlich' => 'Außerordentliche Kündigung', 'widerruf' => 'Widerruf' )[ $art ];
	if ( 'widerruf' === $art ) {
		$folge = 'Dein Plus-Abo ist beendet. Den bezahlten Betrag erstatten wir dir innerhalb von 14 Tagen auf dem Weg, auf dem du bezahlt hast.';
	} elseif ( 'ausserordentlich' === $art ) {
		$folge = 'Dein Plus-Abo ist mit sofortiger Wirkung beendet. Wir prüfen den genannten Grund und melden uns, falls etwas offen ist.';
	} else {
		$folge = $bis ? 'Dein Plus-Abo endet zum ' . $bis . '. Bis dahin kannst du Plus weiter nutzen. Es wird nichts mehr abgebucht.' : 'Dein Plus-Abo endet zum Ende der bezahlten Laufzeit. Es wird danach nichts mehr abgebucht.';
	}
	if ( ! $auto ) {
		$folge = 'Wir haben deine Erklärung erhalten und bearbeiten sie. Unter dieser Adresse haben wir kein aktives Abo gefunden. Falls du mit einer anderen Adresse bezahlt hast, antworte bitte kurz auf diese Mail.';
	}
	$text = "Hallo {$name},\n\nhiermit bestätigen wir den Eingang deiner Erklärung.\n\nArt: {$titel}\nVertrag: SEHENSWERT Plus\nE-Mail-Adresse: {$mail}\nEingegangen am: {$zeit}\n" . ( $grund ? "Grund: {$grund}\n" : '' ) . "\n{$folge}\n\nSEHENSWERT\nnolte/hammer GmbH & Co. KG · Krüselblick 4 · 48341 Altenberge\nredaktion@sehenswert.art";
	$html = '<div style="font-family:Helvetica,Arial,sans-serif;max-width:560px;margin:0 auto;padding:32px 24px;color:#0b0b0b;font-size:16px;line-height:1.5">' . nl2br( esc_html( $text ) ) . '</div>';
	if ( function_exists( 'sw_konto_mail' ) ) {
		sw_konto_mail( $u ? $u->user_email : $mail, 'Bestätigung: ' . $titel . ' SEHENSWERT Plus', $html, $text );
	}
	sw_plus_mail_redaktion( 'Plus: ' . $titel . ' von ' . $mail, $text . "\n\nAutomatisch in Stripe umgesetzt: " . ( $auto ? 'ja' : 'nein, bitte von Hand prüfen' ) . ( 'widerruf' === $art ? "\nBitte die Zahlung in Stripe erstatten." : '' ) );
	return array( 'ok' => true, 'titel' => $titel, 'zeit' => $zeit, 'folge' => $folge );
}

// Einstellungen > Plus (Stripe).
add_action( 'admin_menu', function () {
	add_options_page( 'Plus (Stripe)', 'Plus (Stripe)', 'manage_options', 'sw-plus-stripe', 'sw_plus_einstellungen' );
} );
/** Einstellungsseite. */
function sw_plus_einstellungen() {
	$meldung = '';
	if ( isset( $_POST['sw_plus_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sw_plus_nonce'] ) ), 'sw_plus' ) ) {
		if ( ! empty( $_POST['sw_stripe_sk'] ) ) {
			$k = trim( sanitize_text_field( wp_unslash( $_POST['sw_stripe_sk'] ) ) );
			$t = wp_remote_get( 'https://api.stripe.com/v1/account', array( 'timeout' => 12, 'headers' => array( 'Authorization' => 'Bearer ' . $k ) ) );
			if ( ! is_wp_error( $t ) && 200 === wp_remote_retrieve_response_code( $t ) ) {
				$war_test = sw_stripe_test();
				update_option( 'sw_stripe_sk', $k, false );
				if ( sw_stripe_test() !== $war_test || ! get_option( 'sw_stripe_preis_jahr' ) ) {
					delete_option( 'sw_stripe_preis_jahr' );
					delete_option( 'sw_stripe_preis_monat' );
					delete_option( 'sw_stripe_steuer' );
					delete_option( 'sw_stripe_wh' );
					delete_option( 'sw_stripe_wh_id' );
				}
				$meldung = 'Schlüssel geprüft und gespeichert (' . ( sw_stripe_test() ? 'Testmodus' : 'Live-Modus' ) . ').';
			} else {
				$meldung = 'Stripe hat den Schlüssel nicht angenommen. Bitte den geheimen Schlüssel (sk_…) kopieren.';
			}
		}
		if ( ! empty( $_POST['sw_plus_einrichten'] ) && sw_stripe_sk() ) {
			$r       = sw_stripe_einrichten();
			$meldung = is_wp_error( $r ) ? 'Fehler bei Stripe: ' . $r->get_error_message() : 'Produkt, Preise und Rückmeldung sind bei Stripe angelegt.';
		}
		if ( isset( $_POST['sw_plus_verkauf_setzen'] ) ) {
			update_option( 'sw_plus_verkauf', empty( $_POST['sw_plus_verkauf'] ) ? 0 : 1 );
			$meldung = get_option( 'sw_plus_verkauf' ) ? 'Verkauf ist freigegeben.' : 'Verkauf ist gesperrt, nur Admins sehen die Kaufknöpfe.';
			if ( function_exists( 'wp_cache_clear_cache' ) ) {
				wp_cache_clear_cache();
			}
		}
	}
	?>
	<div class="wrap">
		<h1>SEHENSWERT Plus: Bezahlen mit Stripe</h1>
		<?php if ( $meldung ) : ?><div class="notice notice-info"><p><?php echo esc_html( $meldung ); ?></p></div><?php endif; ?>
		<p>Status: <?php echo sw_stripe_sk() ? ( sw_stripe_test() ? '<strong>Testmodus</strong>' : '<strong>Live-Modus</strong>' ) : 'kein Schlüssel'; ?> · Preise: <?php echo get_option( 'sw_stripe_preis_jahr' ) ? 'angelegt' : 'fehlen'; ?> · Rückmeldung (Webhook): <?php echo get_option( 'sw_stripe_wh' ) ? 'angelegt' : 'fehlt'; ?> · Verkauf: <?php echo get_option( 'sw_plus_verkauf' ) ? 'freigegeben' : 'gesperrt'; ?></p>
		<form method="post">
			<?php wp_nonce_field( 'sw_plus', 'sw_plus_nonce' ); ?>
			<h2>1. Geheimer Schlüssel</h2>
			<p>Stripe: Entwickler &gt; API-Schlüssel &gt; Geheimer Schlüssel. Erst den Testschlüssel (sk_test_…), später den Live-Schlüssel (sk_live_…). Wird nach dem Speichern nicht mehr angezeigt.</p>
			<p><input type="password" name="sw_stripe_sk" class="regular-text" autocomplete="off" placeholder="<?php echo sw_stripe_sk() ? 'gespeichert, wird nicht angezeigt' : 'sk_test_…'; ?>"> <button class="button button-primary">Prüfen und speichern</button></p>
			<h2>2. Bei Stripe einrichten</h2>
			<p>Übernimmt Produkt und Preise, wenn sie bei Stripe schon angelegt sind (Kennung plus_jahr und plus_monat), sonst legt es sie an: 9,99 € im Jahr und 1,49 € im Monat inkl. 19 % USt. Legt außerdem den Steuersatz und die Rückmeldung an diese Website an. Nach jedem Wechsel zwischen Test- und Live-Schlüssel einmal ausführen.</p>
			<p><button class="button" name="sw_plus_einrichten" value="1" <?php disabled( ! sw_stripe_sk() ); ?>>Bei Stripe einrichten</button></p>
			<h2>3. Verkauf freigeben</h2>
			<p><label><input type="checkbox" name="sw_plus_verkauf" value="1" <?php checked( get_option( 'sw_plus_verkauf' ) ); ?>> Kaufknöpfe für alle zeigen (vorher nur für Admins)</label> <input type="hidden" name="sw_plus_verkauf_setzen" value="1"></p>
			<p><button class="button">Speichern</button></p>
		</form>
	</div>
	<?php
}
