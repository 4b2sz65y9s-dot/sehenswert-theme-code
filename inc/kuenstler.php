<?php
/**
 * Künstlerseiten: Verknüpfungen aus Ausstellungen, Terminen, Werken und Lektüre.
 * Zuordnung über verknüpfte IDs (Feld kuenstler) oder gleichen Namen im Textfeld kuenstler_namen.
 */

defined( 'ABSPATH' ) || exit;

/** Name vergleichbar machen. */
function sw_kue_norm( $n ) {
	$n = html_entity_decode( (string) $n, ENT_QUOTES, 'UTF-8' );
	$n = preg_replace( '/\s*\(.*?\)\s*/u', ' ', $n );
	$n = remove_accents( mb_strtolower( trim( $n ), 'UTF-8' ) );
	return trim( preg_replace( '/\s+/', ' ', $n ) );
}

/** Index: Name → ID und ID → verknüpfte Einträge. Zwischengespeichert. */
function sw_kue_index() {
	$c = get_transient( 'sw_kue_index' );
	if ( is_array( $c ) ) {
		return $c;
	}
	$namen = array();
	$v     = array();
	foreach ( get_posts( array( 'post_type' => 'k4_kuenstler', 'post_status' => 'publish', 'numberposts' => -1 ) ) as $p ) {
		$namen[ sw_kue_norm( $p->post_title ) ] = $p->ID;
		$v[ $p->ID ] = array( 'a' => array(), 'e' => array(), 'w' => array(), 'l' => array() );
	}
	$quellen = array( 'k4_ausstellung' => 'a', 'k4_event' => 'e', 'k4_werk' => 'w', 'k4_lektuere' => 'l' );
	foreach ( $quellen as $typ => $k ) {
		$pids = get_posts( array( 'post_type' => $typ, 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) );
		update_meta_cache( 'post', $pids ); // alle Felder in einer Abfrage statt einzeln
		foreach ( $pids as $pid ) {
			$treffer = array();
			$ids     = get_post_meta( $pid, 'kuenstler', true );
			if ( is_array( $ids ) ) {
				foreach ( $ids as $kid ) {
					$treffer[ (int) $kid ] = true;
				}
			}
			$txt = (string) get_post_meta( $pid, 'kuenstler_namen', true );
			$txt = preg_replace( '/\([^)]*\)/', '', $txt );
			foreach ( preg_split( '/\s*(?:,|;|\bund\b|&)\s*/u', $txt ) as $n ) {
				$n = sw_kue_norm( $n );
				if ( $n && isset( $namen[ $n ] ) ) {
					$treffer[ $namen[ $n ] ] = true;
				}
			}
			foreach ( array_keys( $treffer ) as $kid ) {
				if ( isset( $v[ $kid ] ) ) {
					$v[ $kid ][ $k ][] = $pid;
				}
			}
		}
	}
	$out = array( 'namen' => $namen, 'v' => $v );
	set_transient( 'sw_kue_index', $out, 6 * HOUR_IN_SECONDS );
	return $out;
}

add_action( 'save_post', 'sw_kue_index_leeren' );
add_action( 'deleted_post', 'sw_kue_index_leeren' );
/** Index verwerfen, wenn sich Inhalte ändern. */
function sw_kue_index_leeren() {
	delete_transient( 'sw_kue_index' );
	delete_transient( 'sw_kue_uebersicht' );
}

/** Seite zu einem Namen (oder null). */
function sw_kue_id( $name ) {
	$i = sw_kue_index();
	return $i['namen'][ sw_kue_norm( $name ) ] ?? null;
}

/** Verknüpfungen einer Person, sortiert und mit Laufzeiten. */
function sw_kue_daten( $id ) {
	$i = sw_kue_index();
	$v = $i['v'][ $id ] ?? array( 'a' => array(), 'e' => array(), 'w' => array(), 'l' => array() );
	$aktuell = array();
	$frueher = array();
	foreach ( $v['a'] as $aid ) {
		$lz = sw_laufzeit( $aid );
		if ( $lz['vorbei'] ) {
			$frueher[] = array( 'id' => $aid, 'lz' => $lz );
		} else {
			$aktuell[] = array( 'id' => $aid, 'lz' => $lz );
		}
	}
	usort( $aktuell, 'sw_kue_nach_ende' );
	usort( $frueher, 'sw_kue_nach_ende' );
	$frueher = array_reverse( $frueher );
	$heute   = sw_heute();
	$termine = array();
	foreach ( $v['e'] as $eid ) {
		$b = (string) get_post_meta( $eid, 'beginn', true );
		if ( $b && str_replace( '-', '', substr( $b, 0, 10 ) ) >= $heute ) {
			$termine[ $b . '-' . $eid ] = $eid;
		}
	}
	ksort( $termine );
	return array(
		'aktuell' => $aktuell,
		'frueher' => $frueher,
		'termine' => array_values( $termine ),
		'werke'   => $v['w'],
		'lekt'    => $v['l'],
		'jetzt'   => count( array_filter( $aktuell, 'sw_kue_laeuft' ) ),
		'leer'    => ! $v['a'] && ! $v['e'] && ! $v['w'] && ! $v['l'],
	);
}

/** Sortierhilfe: nach Ende (offen zuletzt). */
function sw_kue_nach_ende( $x, $y ) {
	return ( $x['lz']['bis'] ? $x['lz']['bis'] : '99999999' ) <=> ( $y['lz']['bis'] ? $y['lz']['bis'] : '99999999' );
}

/** Filterhilfe: läuft gerade. */
function sw_kue_laeuft( $x ) {
	return ! empty( $x['lz']['laeuft'] );
}

/** Personen, die mit $id gemeinsam ausgestellt haben. */
function sw_kue_nachbarn( $id, $max = 12 ) {
	$i   = sw_kue_index();
	$mei = $i['v'][ $id ]['a'] ?? array();
	if ( ! $mei ) {
		return array();
	}
	$zahl = array();
	foreach ( $i['v'] as $kid => $x ) {
		if ( $kid === $id ) {
			continue;
		}
		$n = count( array_intersect( $mei, $x['a'] ) );
		if ( $n ) {
			$zahl[ $kid ] = $n;
		}
	}
	arsort( $zahl );
	return array_slice( array_keys( $zahl ), 0, $max );
}

// Leere Künstlerseiten nicht in Suchmaschinen.
add_filter( 'wp_robots', 'sw_kue_robots' );
/** noindex für Personen ohne Verknüpfung. */
function sw_kue_robots( $r ) {
	if ( is_singular( 'k4_kuenstler' ) && sw_kue_daten( get_queried_object_id() )['leer'] && '' === trim( (string) get_post_field( 'post_content', get_queried_object_id() ) ) ) {
		$r['noindex'] = true;
	}
	return $r;
}

/** Werk steht noch. */
function sw_kue_werk_da( $wid ) {
	return 'vorhanden' === get_post_meta( $wid, 'status', true );
}

/** Lektüre: neueste zuerst. */
function sw_kue_lekt_sort( $x, $y ) {
	return strcmp( (string) $y['datum'], (string) $x['datum'] );
}

/** A–Z nach Nachnamen. */
function sw_kue_alpha( $x, $y ) {
	return strcmp( $x['sort'], $y['sort'] );
}

/** Band: bald endende zuerst. */
function sw_kue_band_sort( $x, $y ) {
	return ( $x['ende'] ? $x['ende'] : '99999999' ) <=> ( $y['ende'] ? $y['ende'] : '99999999' );
}
