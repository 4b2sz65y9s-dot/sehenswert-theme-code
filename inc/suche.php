<?php
/**
 * Schnellsuche: Index aus veröffentlichten Einträgen, abrufbar unter /wp-json/sehenswert/v1/suche.
 * Der Index wird 6 Stunden zwischengespeichert und beim Speichern eines Eintrags verworfen.
 */

defined( 'ABSPATH' ) || exit;

/** Klartext ohne HTML-Entities. */
function sw_klar( $s ) {
	return trim( html_entity_decode( wp_strip_all_tags( (string) $s ), ENT_QUOTES, 'UTF-8' ) );
}

/** Index der Schnellsuche. */
function sw_suchindex() {
	$c = get_transient( 'sw_suchindex' );
	if ( is_array( $c ) ) {
		return $c;
	}
	$heute = sw_heute();
	$L     = array();
	$orte  = array();
	$lauf  = array();

	foreach ( get_posts( array( 'post_type' => 'k4_ort', 'post_status' => 'publish', 'numberposts' => -1 ) ) as $p ) {
		$typ   = wp_get_post_terms( $p->ID, 'k4_ortstyp', array( 'fields' => 'names' ) );
		$orte[ $p->ID ] = array(
			'n'     => sw_klar( get_the_title( $p ) ),
			'stadt' => sw_klar( get_post_meta( $p->ID, 'stadt', true ) ),
			'typ'   => ( ! is_wp_error( $typ ) && $typ ) ? $typ[0] : '',
			'adr'   => sw_klar( get_post_meta( $p->ID, 'strasse', true ) ),
			'bild'  => (string) get_the_post_thumbnail_url( $p->ID, 'thumbnail' ),
			'url'   => get_permalink( $p ),
		);
	}

	foreach ( get_posts( array( 'post_type' => 'k4_ausstellung', 'post_status' => 'publish', 'numberposts' => -1 ) ) as $p ) {
		$lz  = sw_laufzeit( $p->ID );
		if ( $lz['vorbei'] ) {
			continue;
		}
		$oid = (int) get_post_meta( $p->ID, 'ort', true );
		$o   = $orte[ $oid ] ?? null;
		if ( $lz['laeuft'] && $oid ) {
			$lauf[ $oid ] = ( $lauf[ $oid ] ?? 0 ) + 1;
		}
		$bild   = (string) get_the_post_thumbnail_url( $p->ID, 'thumbnail' );
		$ersatz = '1' === (string) get_post_meta( $p->ID, 'bild_ersatz', true ) || ! $bild;
		if ( ! $bild && $o ) {
			$bild = $o['bild'];
		}
		$k   = array();
		foreach ( sw_kuenstler( $p->ID ) as $x ) {
			$k[] = $x['n'];
		}
		$L[] = array(
			'y' => 'a',
			't' => sw_klar( get_the_title( $p ) ),
			'x' => implode( ' ', $k ) . ( $o ? ' ' . $o['n'] . ' ' . $o['stadt'] : '' ),
			'i' => ( $o ? $o['n'] . ( $o['stadt'] ? ', ' . $o['stadt'] : '' ) . ' · ' : '' ) . sw_klar( $lz['zeitraum'] ),
			'b' => $bild,
			'u' => get_permalink( $p ),
			'g' => $lz['laeuft'] ? 3 : 2,
			'l' => $lz['laeuft'] && ! $ersatz ? 1 : 0,
			'e' => $lz['bis'] ? (int) $lz['bis'] : 0,
		);
	}

	if ( function_exists( 'sw_kue_index' ) ) {
		foreach ( get_posts( array( 'post_type' => 'k4_kuenstler', 'post_status' => 'publish', 'numberposts' => -1 ) ) as $p ) {
			$d = sw_kue_daten( $p->ID );
			if ( $d['leer'] ) {
				continue;
			}
			$n_a  = count( $d['aktuell'] ) + count( $d['frueher'] );
			$info = array();
			if ( $n_a ) {
				$info[] = $n_a . ( 1 === $n_a ? ' Ausstellung' : ' Ausstellungen' );
			}
			if ( $d['werke'] ) {
				$info[] = count( $d['werke'] ) . ( 1 === count( $d['werke'] ) ? ' Werk im Stadtraum' : ' Werke im Stadtraum' );
			}
			if ( $d['lekt'] && count( $info ) < 2 ) {
				$info[] = count( $d['lekt'] ) . ( 1 === count( $d['lekt'] ) ? ' Text' : ' Texte' );
			}
			$bild = '';
			foreach ( $d['aktuell'] as $a ) {
				if ( has_post_thumbnail( $a['id'] ) ) {
					$bild = (string) get_the_post_thumbnail_url( $a['id'], 'thumbnail' );
					break;
				}
			}
			if ( ! $bild && $d['werke'] && has_post_thumbnail( $d['werke'][0] ) ) {
				$bild = (string) get_the_post_thumbnail_url( $d['werke'][0], 'thumbnail' );
			}
			$L[] = array(
				'y' => 'k',
				't' => sw_klar( $p->post_title ),
				'x' => '',
				'i' => ( $d['jetzt'] ? 'Gerade zu sehen · ' : '' ) . implode( ' · ', $info ),
				'b' => $bild,
				'u' => get_permalink( $p ),
				'g' => $d['jetzt'] ? 3 : 1,
			);
		}
	}

	foreach ( $orte as $id => $o ) {
		$n   = $lauf[ $id ] ?? 0;
		$L[] = array(
			'y' => 'o',
			't' => $o['n'],
			'x' => $o['typ'] . ' ' . $o['stadt'] . ' ' . $o['adr'],
			'i' => trim( $o['typ'] . ' · ' . $o['stadt'], ' ·' ) . ( $n ? ' · ' . $n . ( 1 === $n ? ' Ausstellung' : ' Ausstellungen' ) : '' ),
			'b' => $o['bild'],
			'u' => $o['url'],
			'g' => $n ? 2 : 1,
		);
	}

	foreach ( get_posts( array( 'post_type' => 'k4_werk', 'post_status' => 'publish', 'numberposts' => -1 ) ) as $p ) {
		$kue = sw_klar( get_post_meta( $p->ID, 'kuenstler_namen', true ) );
		$j   = sw_klar( get_post_meta( $p->ID, 'ausgabe', true ) );
		$weg = 'vorhanden' !== get_post_meta( $p->ID, 'status', true );
		$L[] = array(
			'y' => 'w',
			't' => trim( sw_klar( get_the_title( $p ) ), '„“"' ),
			'x' => $kue . ' ' . sw_klar( get_post_meta( $p->ID, 'standort', true ) ),
			'i' => $kue . ( $j ? ', ' . $j : '' ) . ( $weg ? ' · nicht mehr vor Ort' : ' · auf der Karte zeigen' ),
			'b' => (string) get_the_post_thumbnail_url( $p->ID, 'thumbnail' ),
			'u' => home_url( '/skulptur-projekte-2027/#werk-' . $p->ID ),
			'g' => $weg ? 0 : 1,
		);
	}

	$termine = get_posts( array(
		'post_type'   => 'k4_event',
		'post_status' => 'publish',
		'numberposts' => -1,
		'meta_key'    => 'beginn',
		'orderby'     => 'meta_value',
		'order'       => 'ASC',
		'meta_query'  => array( array( 'key' => 'beginn', 'value' => substr( $heute, 0, 4 ) . '-' . substr( $heute, 4, 2 ) . '-' . substr( $heute, 6, 2 ), 'compare' => '>=' ) ),
	) );
	foreach ( $termine as $p ) {
		$b   = (string) get_post_meta( $p->ID, 'beginn', true );
		$o   = $orte[ (int) get_post_meta( $p->ID, 'ort', true ) ] ?? null;
		$uhr = sw_uhrzeit( $b );
		$L[] = array(
			'y' => 'e',
			't' => sw_klar( get_the_title( $p ) ),
			'x' => sw_termin_typ( $p->ID ) . ' ' . ( $o ? $o['n'] . ' ' . $o['stadt'] : '' ),
			'i' => sw_tag_kurz( $b ) . ( $uhr ? ', ' . $uhr . ' Uhr' : '' ) . ( $o ? ' · ' . $o['n'] : '' ),
			'b' => '',
			'u' => get_permalink( $p ),
			'g' => 1,
		);
	}

	foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1 ) ) as $p ) {
		$cat = get_the_category( $p->ID );
		$L[] = array(
			'y' => 't',
			't' => sw_klar( get_the_title( $p ) ),
			'x' => sw_klar( get_the_excerpt( $p ) ),
			'i' => ( $cat ? $cat[0]->name : 'Text' ) . ' · ' . get_the_date( 'j. F Y', $p ),
			'b' => (string) get_the_post_thumbnail_url( $p->ID, 'thumbnail' ),
			'u' => get_permalink( $p ),
			'g' => 2,
		);
	}

	foreach ( get_posts( array( 'post_type' => 'k4_lektuere', 'post_status' => 'publish', 'numberposts' => -1, 'meta_key' => 'bereich', 'meta_value' => 'skulptur-projekte' ) ) as $p ) {
		$m   = sw_klar( get_post_meta( $p->ID, 'medium', true ) );
		$L[] = array(
			'y' => 't',
			't' => sw_klar( get_the_title( $p ) ),
			'x' => $m . ' ' . sw_klar( get_post_meta( $p->ID, 'autor', true ) ) . ' ' . sw_klar( get_post_meta( $p->ID, 'kuenstler_namen', true ) ),
			'i' => 'Lektüre Skulptur Projekte' . ( $m ? ' · ' . $m : '' ),
			'b' => '',
			'u' => home_url( '/skulptur-projekte-2027/#lektuere' ),
			'g' => 0,
		);
	}

	$out = array(
		'eintraege' => $L,
		'zahlen'    => array(
			'termine' => count( $termine ),
			'orte'    => count( $orte ),
		),
	);
	set_transient( 'sw_suchindex', $out, 6 * HOUR_IN_SECONDS );
	return $out;
}

add_action( 'save_post', 'sw_suchindex_leeren' );
add_action( 'deleted_post', 'sw_suchindex_leeren' );
/** Index verwerfen, wenn sich Inhalte ändern. */
function sw_suchindex_leeren() {
	delete_transient( 'sw_suchindex' );
	delete_transient( 'sw_kue_index' );
}

add_action( 'rest_api_init', 'sw_suche_route' );
/** REST-Route für den Index. */
function sw_suche_route() {
	register_rest_route( 'sehenswert/v1', '/suche', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => 'sw_suche_antwort',
	) );
}

/** Antwort mit Index; Browser darf 10 Minuten zwischenspeichern. */
function sw_suche_antwort() {
	$r = rest_ensure_response( sw_suchindex() );
	$r->header( 'Cache-Control', 'public, max-age=600' );
	return $r;
}
