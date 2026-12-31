<?php
/**
 * Gattung und Epoche für Ausstellungen (Filter auf /ausstellungen/).
 * Zuordnung ist ein Vorschlag der Redaktion; Dirk prüft im Backend (Spalten in der Liste).
 */

defined( 'ABSPATH' ) || exit;

/** Feste Reihenfolge und Namen. */
function sw_kunst_listen() {
	return array(
		'k4_gattung' => array(
			'mal'  => 'Malerei',
			'sku'  => 'Skulptur und Installation',
			'foto' => 'Fotografie',
			'zei'  => 'Zeichnung und Grafik',
			'med'  => 'Video und Medienkunst',
			'des'  => 'Design und Kunsthandwerk',
			'gem'  => 'Gruppen- und Themenschau',
		),
		'k4_epoche'  => array(
			'alt'  => 'Ältere Kunst',
			'klm'  => 'Klassische Moderne',
			'nach' => 'Nachkriegskunst',
			'geg'  => 'Gegenwart',
		),
	);
}

/** Zeitangabe je Epoche. */
function sw_epoche_zeit( $slug ) {
	$z = array( 'alt' => 'bis 1900', 'klm' => 'ca. 1900–1945', 'nach' => 'ca. 1945–1990', 'geg' => 'ab ca. 1990' );
	return $z[ $slug ] ?? '';
}

add_action( 'init', 'sw_kunst_taxonomien', 5 );
/** Taxonomien anlegen (nur im Backend sichtbar, keine eigenen Archivseiten). */
function sw_kunst_taxonomien() {
	foreach ( array( 'k4_gattung' => array( 'Gattung', 'Gattungen' ), 'k4_epoche' => array( 'Epoche', 'Epochen' ) ) as $tax => $n ) {
		register_taxonomy( $tax, 'k4_ausstellung', array(
			'labels'            => array( 'name' => $n[1], 'singular_name' => $n[0], 'menu_name' => $n[1] ),
			'public'            => false,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'hierarchical'      => true,
			'rewrite'           => false,
		) );
	}
}

/** Slugs einer Ausstellung je Taxonomie. */
function sw_kunst_von( $aid, $tax ) {
	$t = wp_get_post_terms( $aid, $tax, array( 'fields' => 'slugs' ) );
	return is_wp_error( $t ) ? array() : $t;
}
