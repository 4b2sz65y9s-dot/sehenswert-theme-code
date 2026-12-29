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

/** IDs der Ausstellungen, die heute laufen (nur veröffentlicht). */
function sw_laufende_ids() {
	static $ids = null;
	if ( null !== $ids ) {
		return $ids;
	}
	$heute = sw_heute();
	$ids   = get_posts( array(
		'post_type'      => 'k4_ausstellung',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'meta_query'     => array(
			'relation' => 'AND',
			array( 'key' => 'beginn', 'value' => $heute, 'compare' => '<=', 'type' => 'NUMERIC' ),
			array( 'key' => 'ende', 'value' => $heute, 'compare' => '>=', 'type' => 'NUMERIC' ),
		),
	) );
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

/** Ist dieser Pfad die aktuelle Seite (oder ein Unterpfad)? */
function sw_ist_aktiv( $pfad ) {
	$jetzt = wp_parse_url( home_url( add_query_arg( array() ) ), PHP_URL_PATH ) ?: '/';
	$req   = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : $jetzt;
	return '/' !== $pfad && 0 === strpos( (string) $req, $pfad );
}
