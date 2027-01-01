<?php
/**
 * SEHENSWERT – Theme-Grundlage.
 */

defined( 'ABSPATH' ) || exit;

define( 'SEHENSWERT_VERSION', '0.35.0' );

require_once __DIR__ . '/inc/daten.php';
require_once __DIR__ . '/inc/helfer.php';
require_once __DIR__ . '/inc/karte.php';
require_once __DIR__ . '/inc/suche.php';
require_once __DIR__ . '/inc/kuenstler.php';
require_once __DIR__ . '/inc/kunst.php';
require_once __DIR__ . '/inc/haeuser.php';
require_once __DIR__ . '/inc/einstieg.php';
require_once __DIR__ . '/inc/oeffnung.php';
require_once __DIR__ . '/inc/schema.php';
require_once __DIR__ . '/inc/koepfe.php';
require_once __DIR__ . '/inc/newsletter.php';
require_once __DIR__ . '/inc/plaetze.php';
require_once __DIR__ . '/inc/konto.php';
require_once __DIR__ . '/inc/plus-kauf.php';
require_once __DIR__ . '/inc/wochenende.php';
require_once __DIR__ . '/inc/tagebuch.php';

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	register_nav_menus( array(
		'haupt' => 'Hauptleiste',
		'fuss'  => 'Fußzeile',
	) );
} );

add_action( 'wp_enqueue_scripts', function () {
	$uri = get_template_directory_uri();
	// Neue Haas Grotesk über Adobe Fonts (Kit uzl4voy).
	wp_enqueue_style( 'sehenswert-adobe-fonts', 'https://use.typekit.net/uzl4voy.css', array(), null );
	wp_enqueue_style( 'sehenswert', $uri . '/assets/css/sehenswert.css', array( 'sehenswert-adobe-fonts' ), SEHENSWERT_VERSION );
	wp_enqueue_style( 'sehenswert-kopf', $uri . '/assets/css/kopf.css', array( 'sehenswert' ), SEHENSWERT_VERSION );
	wp_enqueue_style( 'sehenswert-fuss', $uri . '/assets/css/fuss.css', array( 'sehenswert' ), SEHENSWERT_VERSION );
	if ( is_singular( array( 'k4_ausstellung', 'k4_event', 'k4_ort' ) ) ) {
		wp_enqueue_style( 'sehenswert-einzel', $uri . '/assets/css/einzel.css', array( 'sehenswert' ), SEHENSWERT_VERSION );
	}
	if ( is_singular( 'post' ) ) {
		wp_enqueue_style( 'sehenswert-artikel', $uri . '/assets/css/artikel.css', array( 'sehenswert' ), SEHENSWERT_VERSION );
	}
	if ( get_query_var( 'sw_skulptur' ) ) {
		wp_enqueue_style( 'sehenswert-einzel', $uri . '/assets/css/einzel.css', array( 'sehenswert' ), SEHENSWERT_VERSION );
		wp_enqueue_style( 'sehenswert-skulptur', $uri . '/assets/css/skulptur.css', array( 'sehenswert' ), SEHENSWERT_VERSION );
	}
	if ( get_query_var( 'sw_magazin' ) ) {
		wp_enqueue_style( 'sehenswert-magazin', $uri . '/assets/css/magazin.css', array( 'sehenswert' ), SEHENSWERT_VERSION );
	}
	if ( get_query_var( 'sw_einstieg' ) ) {
		wp_enqueue_style( 'sehenswert-uebersicht', $uri . '/assets/css/uebersicht.css', array( 'sehenswert' ), SEHENSWERT_VERSION );
	}
	if ( get_query_var( 'sw_info' ) || get_query_var( 'sw_seite' ) || get_query_var( 'sw_einstieg' ) ) {
		wp_enqueue_style( 'sehenswert-info', $uri . '/assets/css/info.css', array( 'sehenswert' ), SEHENSWERT_VERSION );
	}
	if ( is_page() && ! is_front_page() ) {
		wp_enqueue_style( 'sehenswert-recht', $uri . '/assets/css/recht.css', array( 'sehenswert' ), SEHENSWERT_VERSION );
	}
	if ( is_front_page() ) {
		wp_enqueue_style( 'sehenswert-start', $uri . '/assets/css/start.css', array( 'sehenswert' ), SEHENSWERT_VERSION );
	}
	if ( is_singular( 'k4_kuenstler' ) ) {
		wp_enqueue_style( 'sehenswert-einzel', $uri . '/assets/css/einzel.css', array( 'sehenswert' ), SEHENSWERT_VERSION );
	}
	if ( is_singular( 'k4_kuenstler' ) || is_post_type_archive( 'k4_kuenstler' ) ) {
		wp_enqueue_style( 'sehenswert-kuenstler', $uri . '/assets/css/kuenstler.css', array( 'sehenswert' ), SEHENSWERT_VERSION );
	}
	if ( is_post_type_archive( array( 'k4_ausstellung', 'k4_event', 'k4_ort', 'k4_kuenstler' ) ) ) {
		wp_enqueue_style( 'sehenswert-koepfe', $uri . '/assets/css/koepfe.css', array( 'sehenswert' ), SEHENSWERT_VERSION );
	}
	if ( is_post_type_archive( array( 'k4_ausstellung', 'k4_event', 'k4_ort' ) ) ) {
		wp_enqueue_style( 'sehenswert-uebersicht', $uri . '/assets/css/uebersicht.css', array( 'sehenswert' ), SEHENSWERT_VERSION );
	}
	wp_enqueue_style( 'sehenswert-suche', $uri . '/assets/css/suche.css', array( 'sehenswert' ), SEHENSWERT_VERSION );
	wp_enqueue_script( 'sehenswert-suche', $uri . '/assets/js/suche.js', array(), SEHENSWERT_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_add_inline_script( 'sehenswert-suche', 'window.swSuche=' . wp_json_encode( array( 'api' => rest_url( 'sehenswert/v1/suche' ), 'home' => home_url( '/' ) ) ) . ';', 'before' );
	wp_enqueue_script( 'sehenswert', $uri . '/assets/js/sehenswert.js', array(), SEHENSWERT_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
} );

// /kalender/ zeigt die Terminübersicht (wie /termine/).
add_action( 'init', function () {
	add_rewrite_rule( '^kalender/?$', 'index.php?post_type=k4_event', 'top' );
	add_rewrite_rule( '^magazin/?$', 'index.php?sw_magazin=1', 'top' );
	add_rewrite_rule( '^skulptur-projekte-2027/?$', 'index.php?sw_skulptur=1', 'top' );
	add_rewrite_rule( '^so-funktionierts/?$', 'index.php?sw_info=1', 'top' );
	add_rewrite_rule( '^(ueber-uns|fuer-haeuser|mediadaten|gemerkt|in-der-naehe|foerdern|plus|konto|wochenende|tagebuch)/?$', 'index.php?sw_seite=$matches[1]', 'top' );
	add_rewrite_rule( '^newsletter/bestaetigt/?$', 'index.php?sw_seite=nl-bestaetigt', 'top' );
	add_rewrite_rule( '^plus/(beenden|bedingungen)/?$', 'index.php?sw_seite=plus-$matches[1]', 'top' );
	if ( '15' !== get_option( 'sw_rewrite_kalender' ) ) {
		flush_rewrite_rules( false );
		update_option( 'sw_rewrite_kalender', '15' );
	}
} );

add_filter( 'query_vars', function ( $v ) {
	$v[] = 'sw_magazin';
	$v[] = 'sw_skulptur';
	$v[] = 'sw_info';
	$v[] = 'sw_seite';
	$v[] = 'sw_einstieg';
	return $v;
} );
add_filter( 'template_include', function ( $t ) {
	if ( get_query_var( 'sw_skulptur' ) ) {
		return get_theme_file_path( 'skulptur.php' );
	}
	if ( get_query_var( 'sw_info' ) ) {
		return get_theme_file_path( 'info.php' );
	}
	if ( isset( sw_einstiege()[ get_query_var( 'sw_einstieg' ) ] ) ) {
		return get_theme_file_path( 'seite-einstieg.php' );
	}
	$seiten = array( 'ueber-uns' => 'seite-ueber-uns.php', 'fuer-haeuser' => 'seite-haeuser.php', 'mediadaten' => 'seite-mediadaten.php', 'gemerkt' => 'seite-gemerkt.php', 'in-der-naehe' => 'seite-naehe.php', 'foerdern' => 'seite-foerdern.php', 'nl-bestaetigt' => 'seite-nl-bestaetigt.php', 'plus' => 'seite-plus.php', 'konto' => 'seite-konto.php', 'plus-beenden' => 'seite-plus-beenden.php', 'plus-bedingungen' => 'seite-plus-bedingungen.php', 'wochenende' => 'seite-wochenende.php', 'tagebuch' => 'seite-tagebuch.php' );
	if ( isset( $seiten[ get_query_var( 'sw_seite' ) ] ) ) {
		return get_theme_file_path( $seiten[ get_query_var( 'sw_seite' ) ] );
	}
	return get_query_var( 'sw_magazin' ) ? get_theme_file_path( 'magazin.php' ) : $t;
} );

// Nobleman-Schrift früh laden (liegt nur auf dem Server unter fonts/).
add_action( 'wp_head', function () {
	printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_template_directory_uri() . '/fonts/nobleman.woff2' ) );
}, 1 );

// Keine Emoji-Skripte von WordPress.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

// Seitentitel für die Seiten ohne eigenen WordPress-Eintrag.
add_filter( 'document_title_parts', 'sw_titel_virtuell' );
add_filter( 'wpseo_title', 'sw_titel_virtuell_yoast' );
/** Titel je virtueller Seite. */
function sw_titel_virtuell_name() {
	$e = sw_einstiege();
	if ( isset( $e[ get_query_var( 'sw_einstieg' ) ] ) ) {
		return $e[ get_query_var( 'sw_einstieg' ) ]['name'];
	}
	$seiten = array( 'ueber-uns' => 'Über uns', 'fuer-haeuser' => 'Für Häuser', 'mediadaten' => 'Mediadaten', 'gemerkt' => 'Gemerkt', 'in-der-naehe' => 'In der Nähe', 'foerdern' => 'Förderer werden', 'nl-bestaetigt' => 'Anmeldung bestätigt', 'plus' => 'SEHENSWERT Plus', 'konto' => 'Konto', 'plus-beenden' => 'Plus kündigen oder widerrufen', 'plus-bedingungen' => 'Bedingungen für SEHENSWERT Plus', 'wochenende' => 'Mein Wochenende', 'tagebuch' => 'Kunsttagebuch' );
	if ( isset( $seiten[ get_query_var( 'sw_seite' ) ] ) ) {
		return $seiten[ get_query_var( 'sw_seite' ) ];
	}
	if ( get_query_var( 'sw_info' ) ) {
		return 'So funktioniert SEHENSWERT';
	}
	if ( get_query_var( 'sw_magazin' ) ) {
		return 'Magazin';
	}
	if ( get_query_var( 'sw_skulptur' ) ) {
		return 'Skulptur Projekte Münster 2027';
	}
	return '';
}
/** Für WordPress. */
function sw_titel_virtuell( $teile ) {
	$n = sw_titel_virtuell_name();
	if ( $n ) {
		$teile['title'] = $n;
	}
	return $teile;
}
/** Für Yoast. */
function sw_titel_virtuell_yoast( $t ) {
	$n = sw_titel_virtuell_name();
	return $n ? $n . ' – SEHENSWERT' : $t;
}
