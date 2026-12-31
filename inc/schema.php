<?php
/**
 * Strukturierte Daten (JSON-LD) für Ausstellungen, Termine und Orte.
 * Ergänzt Yoasts Graph (WebPage, Artikel) um die Inhalte, die Yoast nicht kennt.
 */

defined( 'ABSPATH' ) || exit;

/** Ort als schema.org-Place (Museum, ArtGallery …). */
function sw_schema_ort( $oid, $voll = false ) {
	$o = sw_ort( $oid );
	if ( ! $o ) {
		return null;
	}
	$typ = array(
		'Museum'      => 'Museum',
		'Kunsthalle'  => 'Museum',
		'Galerie'     => 'ArtGallery',
		'Kunstverein' => 'ArtGallery',
		'Projektraum' => 'ArtGallery',
	);
	$p = array(
		'@type' => $typ[ $o['typ'] ] ?? 'Place',
		'@id'   => $o['link'] . '#ort',
		'name'  => html_entity_decode( $o['n'], ENT_QUOTES, 'UTF-8' ),
		'url'   => $o['link'],
	);
	$strasse = trim( (string) get_post_meta( $oid, 'strasse', true ) );
	$plz     = trim( (string) get_post_meta( $oid, 'plz', true ) );
	if ( $strasse || $o['stadt'] ) {
		$p['address'] = array_filter( array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => $strasse,
			'postalCode'      => $plz,
			'addressLocality' => $o['stadt'],
			'addressCountry'  => preg_match( '/^\d{4}\s?[A-Z]{2}$/', $plz ) ? 'NL' : 'DE',
		) );
	}
	if ( $o['lat'] && $o['lng'] ) {
		$p['geo'] = array( '@type' => 'GeoCoordinates', 'latitude' => (float) $o['lat'], 'longitude' => (float) $o['lng'] );
	}
	if ( $voll ) {
		$same = array_values( array_filter( array( $o['web'], $o['insta'] ) ) );
		if ( $same ) {
			$p['sameAs'] = $same;
		}
		if ( $o['bild'] ) {
			$p['image'] = $o['bild']['url'];
		}
		$plan = function_exists( 'sw_oeff_plan' ) ? sw_oeff_plan( $o['zeiten'] ) : null;
		if ( $plan ) {
			$tage = array( 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday' );
			$hm   = function ( $x ) {
				return sprintf( '%02d:%02d', intdiv( $x, 60 ), $x % 60 );
			};
			$spec = array();
			ksort( $plan );
			foreach ( $plan as $d => $zeiten ) {
				foreach ( $zeiten as $z ) {
					$spec[] = array( '@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $tage[ $d ], 'opens' => $hm( $z[0] ), 'closes' => $hm( $z[1] ) );
				}
			}
			$p['openingHoursSpecification'] = $spec;
		}
		$desc = trim( wp_strip_all_tags( get_the_excerpt( $oid ) ) );
		if ( $desc ) {
			$p['description'] = $desc;
		}
	}
	return $p;
}

/** Datum Ymd oder Y-m-d H:i:s als ISO 8601 in Berliner Zeit. */
function sw_schema_datum( $v, $mit_zeit = false ) {
	$v = trim( (string) $v );
	if ( preg_match( '/^(\d{4})(\d{2})(\d{2})$/', $v, $m ) ) {
		return "$m[1]-$m[2]-$m[3]";
	}
	if ( ! $v ) {
		return '';
	}
	try {
		$d = new DateTimeImmutable( $v, wp_timezone() );
	} catch ( Exception $e ) {
		return '';
	}
	return $mit_zeit ? $d->format( 'c' ) : $d->format( 'Y-m-d' );
}

/** Daten für die aktuelle Seite. */
function sw_schema_daten() {
	if ( is_singular( 'k4_ausstellung' ) ) {
		$id  = get_queried_object_id();
		$oid = (int) get_post_meta( $id, 'ort', true );
		$von = sw_schema_datum( get_post_meta( $id, 'beginn', true ) );
		if ( ! $von || ! $oid ) {
			return null; // Google verlangt Beginn und Ort.
		}
		$e = array(
			'@context'            => 'https://schema.org',
			'@type'               => 'ExhibitionEvent',
			'@id'                 => get_permalink( $id ) . '#ausstellung',
			'name'                => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
			'url'                 => get_permalink( $id ),
			'startDate'           => $von,
			'eventStatus'         => 'https://schema.org/EventScheduled',
			'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
			'location'            => sw_schema_ort( $oid ),
			'organizer'           => array( '@id' => get_permalink( $oid ) . '#ort', 'name' => html_entity_decode( get_the_title( $oid ), ENT_QUOTES, 'UTF-8' ), 'url' => get_permalink( $oid ) ),
		);
		$bis = sw_schema_datum( get_post_meta( $id, 'ende', true ) );
		if ( $bis ) {
			$e['endDate'] = $bis;
		}
		$desc = trim( wp_strip_all_tags( get_the_excerpt( $id ) ) );
		if ( $desc ) {
			$e['description'] = wp_trim_words( $desc, 60, ' …' );
		}
		if ( has_post_thumbnail( $id ) && '1' !== (string) get_post_meta( $id, 'bild_ersatz', true ) ) {
			$e['image'] = wp_get_attachment_image_url( get_post_thumbnail_id( $id ), 'large' );
		}
		$namen = preg_replace( '/\([^)]*\)/u', '', (string) get_post_meta( $id, 'kuenstler_namen', true ) );
		$namen = array_filter( array_map( 'trim', preg_split( '/\s*(?:,|;|\n|\bund\b|&)\s*/u', $namen ) ), function ( $n ) {
			return $n && mb_strlen( $n ) <= 60 && ! preg_match( '/\d|u\. ?a\.|weitere|kuratiert/iu', $n );
		} );
		if ( $namen && count( $namen ) <= 12 ) {
			$e['performer'] = array_map( function ( $n ) {
				return array( '@type' => 'Person', 'name' => $n );
			}, array_values( $namen ) );
		}
		$eintritt = strtolower( (string) get_post_meta( $oid, 'eintritt', true ) );
		if ( preg_match( '/^(frei|kostenlos|eintritt frei)\b/u', $eintritt ) ) {
			$e['isAccessibleForFree'] = true;
		}
		return $e;
	}
	if ( is_singular( 'k4_event' ) ) {
		$id  = get_queried_object_id();
		$oid = (int) get_post_meta( $id, 'ort', true );
		$von = sw_schema_datum( get_post_meta( $id, 'beginn', true ), true );
		if ( ! $von || ! $oid ) {
			return null;
		}
		$e = array(
			'@context'            => 'https://schema.org',
			'@type'               => 'Event',
			'@id'                 => get_permalink( $id ) . '#termin',
			'name'                => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
			'url'                 => get_permalink( $id ),
			'startDate'           => $von,
			'eventStatus'         => 'https://schema.org/EventScheduled',
			'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
			'location'            => sw_schema_ort( $oid ),
			'organizer'           => array( '@id' => get_permalink( $oid ) . '#ort', 'name' => html_entity_decode( get_the_title( $oid ), ENT_QUOTES, 'UTF-8' ), 'url' => get_permalink( $oid ) ),
		);
		$bis = sw_schema_datum( get_post_meta( $id, 'ende', true ), true );
		if ( $bis && $bis > $von ) {
			$e['endDate'] = $bis;
		}
		$desc = trim( wp_strip_all_tags( get_the_excerpt( $id ) ) );
		if ( $desc ) {
			$e['description'] = wp_trim_words( $desc, 60, ' …' );
		}
		$aid = (int) get_post_meta( $id, 'ausstellung', true );
		if ( $aid && 'publish' === get_post_status( $aid ) ) {
			$e['superEvent'] = array( '@type' => 'ExhibitionEvent', '@id' => get_permalink( $aid ) . '#ausstellung', 'name' => html_entity_decode( get_the_title( $aid ), ENT_QUOTES, 'UTF-8' ), 'url' => get_permalink( $aid ) );
		}
		return $e;
	}
	if ( is_singular( 'k4_ort' ) ) {
		$p = sw_schema_ort( get_queried_object_id(), true );
		if ( ! $p ) {
			return null;
		}
		$p = array( '@context' => 'https://schema.org' ) + $p;
		$ev = array();
		foreach ( sw_laufende_ids() as $aid ) {
			if ( (int) get_post_meta( $aid, 'ort', true ) === get_queried_object_id() ) {
				$ev[] = array( '@type' => 'ExhibitionEvent', '@id' => get_permalink( $aid ) . '#ausstellung', 'name' => html_entity_decode( get_the_title( $aid ), ENT_QUOTES, 'UTF-8' ), 'url' => get_permalink( $aid ) );
			}
		}
		if ( $ev ) {
			$p['event'] = $ev;
		}
		return $p;
	}
	return null;
}

add_action( 'wp_head', function () {
	$d = sw_schema_daten();
	if ( $d ) {
		echo '<script type="application/ld+json">' . wp_json_encode( $d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n"; // phpcs:ignore
	}
}, 30 );
