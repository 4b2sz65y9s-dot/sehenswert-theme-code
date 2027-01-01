<?php
/**
 * Plus: Kunsttagebuch (/tagebuch/). Einträge in User-Meta sw_tagebuch: array( array( 'id' => Ausstellung, 'd' => 'Y-m-d', 'n' => Notiz ), … ).
 * Knopf „Gesehen“ auf Ausstellungsseiten (sehenswert.js, REST sehenswert/v1/tagebuch). Fotos bewusst noch nicht.
 */

defined( 'ABSPATH' ) || exit;

/** Einträge eines Kontos, neueste zuerst. */
function sw_tb_lesen( $uid ) {
	$l = get_user_meta( $uid, 'sw_tagebuch', true );
	$l = is_array( $l ) ? $l : array();
	usort( $l, function ( $a, $b ) {
		return strcmp( $b['d'], $a['d'] );
	} );
	return $l;
}

/** Eintrag setzen, ändern oder löschen. */
function sw_tb_setzen( $uid, $id, $d = null, $n = null, $weg = false ) {
	$id = absint( $id );
	if ( 'k4_ausstellung' !== get_post_type( $id ) ) {
		return new WP_Error( 'sw_tb', 'Unbekannte Ausstellung.', array( 'status' => 400 ) );
	}
	$l   = get_user_meta( $uid, 'sw_tagebuch', true );
	$l   = is_array( $l ) ? $l : array();
	$alt = null;
	foreach ( $l as $i => $e ) {
		if ( (int) $e['id'] === $id ) {
			$alt = $i;
		}
	}
	if ( $weg ) {
		if ( null !== $alt ) {
			array_splice( $l, $alt, 1 );
		}
	} else {
		$heute = wp_date( 'Y-m-d' );
		$d     = ( $d && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) && $d <= $heute && $d >= '2020-01-01' ) ? $d : ( null !== $alt ? $l[ $alt ]['d'] : $heute );
		$n     = null === $n ? ( null !== $alt ? $l[ $alt ]['n'] : '' ) : mb_substr( sanitize_textarea_field( $n ), 0, 2000 );
		$e     = array( 'id' => $id, 'd' => $d, 'n' => $n );
		if ( null !== $alt ) {
			$l[ $alt ] = $e;
		} elseif ( count( $l ) < 2000 ) {
			$l[] = $e;
		}
	}
	update_user_meta( $uid, 'sw_tagebuch', array_values( $l ) );
	return sw_tb_lesen( $uid );
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'sehenswert/v1', '/tagebuch', array(
		array(
			'methods'             => 'GET',
			'permission_callback' => function () {
				return sw_plus_aktiv();
			},
			'callback'            => function () {
				return array( 'ids' => array_map( 'intval', array_column( sw_tb_lesen( get_current_user_id() ), 'id' ) ) );
			},
		),
		array(
			'methods'             => 'POST',
			'permission_callback' => function () {
				return sw_plus_aktiv();
			},
			'callback'            => function ( WP_REST_Request $req ) {
				$r = sw_tb_setzen( get_current_user_id(), $req->get_param( 'id' ), null, null, (bool) $req->get_param( 'weg' ) );
				return is_wp_error( $r ) ? $r : array( 'ids' => array_map( 'intval', array_column( $r, 'id' ) ) );
			},
		),
	) );
} );

// Formulare auf /tagebuch/ (Notiz, Datum, löschen) ohne JavaScript.
add_action( 'template_redirect', function () {
	if ( 'tagebuch' !== get_query_var( 'sw_seite' ) ) {
		return;
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! sw_plus_aktiv() || empty( $_POST['id'] ) ) { // phpcs:ignore
		return;
	}
	check_admin_referer( 'sw_tb' );
	$id = absint( $_POST['id'] );
	sw_tb_setzen( get_current_user_id(), $id, isset( $_POST['d'] ) ? sanitize_text_field( wp_unslash( $_POST['d'] ) ) : null, isset( $_POST['n'] ) ? wp_unslash( $_POST['n'] ) : null, ! empty( $_POST['weg'] ) ); // phpcs:ignore
	wp_safe_redirect( home_url( '/tagebuch/' . ( empty( $_POST['weg'] ) ? '#e' . $id : '' ) ) );
	exit;
} );
