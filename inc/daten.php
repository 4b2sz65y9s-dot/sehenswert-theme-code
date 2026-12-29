<?php
/**
 * Datenhelfer: Abfragen auf Orte, Ausstellungen, Termine.
 * Datumsfelder (ACF) liegen als Ymd vor.
 */

defined( 'ABSPATH' ) || exit;

/** Heutiges Datum als Ymd (Zeitzone der Website). */
function sw_heute() {
	return wp_date( 'Ymd' );
}

/** IDs der Ausstellungen, die heute laufen (nur veröffentlicht, auch ohne Enddatum). */
function sw_laufende_ids() {
	static $ids = null;
	if ( null === $ids ) {
		$ids = array_values( array_filter( sw_ausstellungen_aktuell( array(), 0 ), function ( $a ) {
			return sw_laufzeit( $a )['laeuft'];
		} ) );
	}
	return $ids;
}

/** Tage bis zur Eröffnung der Skulptur Projekte 2027. */
function sw_tage_bis_skulptur() {
	$ziel = new DateTimeImmutable( '2027-06-13', wp_timezone() );
	$heute = new DateTimeImmutable( 'today', wp_timezone() );
	return max( 0, (int) $heute->diff( $ziel )->format( '%r%a' ) );
}

/** Hauptleiste: Name => Pfad. */
function sw_navigation() {
	return array(
		'Ausstellungen'     => '/ausstellungen/',
		'Kalender'          => '/kalender/',
		'Orte'              => '/orte/',
		'Magazin'           => '/magazin/',
		'Skulptur Projekte' => '/skulptur-projekte-2027/',
	);
}

function sw_ist_aktiv( $pfad ) {
	$req = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '/';
	return '/' !== $pfad && 0 === strpos( (string) $req, $pfad );
}
