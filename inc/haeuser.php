<?php
/**
 * Programm-Baustein für Häuser: JSON je Ort unter /wp-json/sehenswert/v1/haus/<ID>.
 * Wird von assets/js/baustein.js auf fremden Websites geladen (ohne Cookies).
 */

defined( 'ABSPATH' ) || exit;

/** Laufende Ausstellungen und nächste Termine eines Orts. */
function sw_haus_daten( $id ) {
	$id = (int) $id;
	if ( 'k4_ort' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
		return null;
	}
	$c = get_transient( 'sw_haus_' . $id );
	if ( is_array( $c ) ) {
		return $c;
	}
	$ausst = array();
	foreach ( sw_ausstellungen_aktuell( array( $id ), 4 ) as $a ) {
		$l       = sw_laufzeit( $a );
		$ausst[] = array(
			'titel' => html_entity_decode( get_the_title( $a ), ENT_QUOTES, 'UTF-8' ),
			'zeit'  => $l['laeuft'] ? $l['rest'] : $l['zeitraum'],
			'url'   => get_permalink( $a ),
		);
	}
	$termine = array();
	foreach ( sw_termine( array( 'ort' => (string) $id ), 3 ) as $t ) {
		$b         = (string) get_post_meta( $t->ID, 'beginn', true );
		$u         = sw_uhrzeit( $b );
		$termine[] = array(
			'titel' => html_entity_decode( get_the_title( $t ), ENT_QUOTES, 'UTF-8' ),
			'wann'  => sw_tag_kurz( $b ) . ( $u ? ' · ' . $u : '' ),
			'url'   => get_permalink( $t ),
		);
	}
	$d = array(
		'ort'     => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
		'url'     => get_permalink( $id ),
		'ausst'   => $ausst,
		'termine' => $termine,
		'home'    => home_url( '/ausstellungen/' ),
	);
	set_transient( 'sw_haus_' . $id, $d, HOUR_IN_SECONDS );
	return $d;
}

add_action( 'rest_api_init', 'sw_haus_route' );
/** Öffentliche Route, nur lesend. */
function sw_haus_route() {
	register_rest_route( 'sehenswert/v1', '/haus/(?P<id>\d+)', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => 'sw_haus_antwort',
	) );
}

/** Antwort mit offener Herkunft, damit fremde Seiten lesen dürfen. */
function sw_haus_antwort( $req ) {
	$d = sw_haus_daten( $req['id'] );
	if ( ! $d ) {
		return new WP_Error( 'sw_kein_ort', 'Ort nicht gefunden', array( 'status' => 404 ) );
	}
	$r = new WP_REST_Response( $d );
	$r->header( 'Access-Control-Allow-Origin', '*' );
	$r->header( 'Cache-Control', 'public, max-age=900' );
	return $r;
}
