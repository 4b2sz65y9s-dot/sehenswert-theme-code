<?php
/**
 * Einstiegsseiten je Stadt (nach Einstieg.dc.html), z. B. /ausstellungen/muenster/ oder /orte/museen-muenster/.
 */

defined( 'ABSPATH' ) || exit;

/** Die sechs Einstiege. */
function sw_einstiege() {
	return array(
		'ausstellungen-muenster'  => array( 'name' => 'Ausstellungen in Münster', 'pfad' => '/ausstellungen/muenster/', 'art' => 'a', 'stadt' => 'Münster', 'intro' => 'Was gerade in Museen, Kunstvereinen, Galerien und Projekträumen in Münster läuft. Sortiert danach, was als Nächstes endet.' ),
		'museen-muenster'         => array( 'name' => 'Museen in Münster', 'pfad' => '/orte/museen-muenster/', 'art' => 'o', 'stadt' => 'Münster', 'typen' => array( 'Museum', 'Kunsthalle' ), 'intro' => 'Die Kunstmuseen und Ausstellungshäuser der Stadt, mit Öffnungszeiten und dem, was dort gerade zu sehen ist.' ),
		'galerien-muenster'       => array( 'name' => 'Galerien in Münster', 'pfad' => '/orte/galerien-muenster/', 'art' => 'o', 'stadt' => 'Münster', 'typen' => array( 'Galerie' ), 'intro' => 'Galerien in Münster. Viele öffnen nur an wenigen Tagen, darum stehen die Zeiten gleich dabei.' ),
		'ausstellungen-osnabrueck' => array( 'name' => 'Ausstellungen in Osnabrück', 'pfad' => '/ausstellungen/osnabrueck/', 'art' => 'a', 'stadt' => 'Osnabrück', 'intro' => 'Laufende Ausstellungen in Osnabrück. Sortiert danach, was als Nächstes endet.' ),
		'museen-osnabrueck'       => array( 'name' => 'Museen in Osnabrück', 'pfad' => '/orte/museen-osnabrueck/', 'art' => 'o', 'stadt' => 'Osnabrück', 'typen' => array( 'Museum', 'Kunsthalle', 'Kunstverein' ), 'intro' => 'Museen, Kunsthalle und Kunstvereine in Osnabrück, mit Öffnungszeiten und aktuellem Programm.' ),
		'museen-muensterland'     => array( 'name' => 'Museen im Münsterland', 'pfad' => '/orte/museen-muensterland/', 'art' => 'o', 'region' => 'Münsterland', 'typen' => array( 'Museum', 'Kunsthalle' ), 'intro' => 'Kunst auf dem Land: Museen und Ausstellungshäuser im Münsterland, mit Öffnungszeiten und dem, was gerade läuft.' ),
	);
}

/** Liegt ein Ort im Gebiet des Einstiegs? */
function sw_einstieg_passt( $s, $ort_id ) {
	$o = sw_ort( $ort_id );
	if ( ! $o ) {
		return false;
	}
	if ( ! empty( $s['stadt'] ) ) {
		$ok = $o['stadt'] === $s['stadt'];
	} else {
		$r  = wp_get_post_terms( $ort_id, 'k4_region', array( 'fields' => 'names' ) );
		$ok = ! is_wp_error( $r ) && in_array( $s['region'], $r, true ) && ! in_array( $o['stadt'], array( 'Münster', 'Osnabrück' ), true );
	}
	return $ok && ( empty( $s['typen'] ) || in_array( $o['typ'], $s['typen'], true ) );
}

add_action( 'init', 'sw_einstieg_regeln' );
/** Adressen der Einstiege. */
function sw_einstieg_regeln() {
	foreach ( sw_einstiege() as $k => $s ) {
		add_rewrite_rule( '^' . trim( $s['pfad'], '/' ) . '/?$', 'index.php?sw_einstieg=' . $k, 'top' );
	}
}
