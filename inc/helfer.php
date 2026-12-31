<?php
/**
 * Helfer für Einzelseiten: Datum, Laufzeit, Bilder, Orte, Nobleman-Satz.
 */

defined( 'ABSPATH' ) || exit;

/** Kurze Monatsnamen wie im Prototyp. */
function sw_monate_kurz() {
	return array( 'Jan.', 'Feb.', 'März', 'Apr.', 'Mai', 'Juni', 'Juli', 'Aug.', 'Sept.', 'Okt.', 'Nov.', 'Dez.' );
}

/** Ymd oder Y-m-d … → DateTimeImmutable (Mittag, Zeitzone der Website) oder null. */
function sw_dt( $wert ) {
	$wert = trim( (string) $wert );
	if ( '' === $wert ) {
		return null;
	}
	if ( preg_match( '/^(\d{4})(\d{2})(\d{2})$/', $wert, $m ) ) {
		$wert = $m[1] . '-' . $m[2] . '-' . $m[3];
	}
	try {
		return new DateTimeImmutable( $wert, wp_timezone() );
	} catch ( Exception $e ) {
		return null;
	}
}

/** „6. Feb. 2027“ */
function sw_datum_kurz( $wert, $mit_jahr = true ) {
	$d = sw_dt( $wert );
	if ( ! $d ) {
		return '';
	}
	$m = sw_monate_kurz();
	return $d->format( 'j' ) . '. ' . $m[ (int) $d->format( 'n' ) - 1 ] . ( $mit_jahr ? ' ' . $d->format( 'Y' ) : '' );
}

/** „Sa 6.2.“ oder „Heute“ */
function sw_tag_kurz( $wert ) {
	$d = sw_dt( $wert );
	if ( ! $d ) {
		return '';
	}
	if ( $d->format( 'Ymd' ) === sw_heute() ) {
		return 'Heute';
	}
	return wp_date( 'D', $d->getTimestamp() ) . ' ' . $d->format( 'j.n.' );
}

/** Uhrzeit aus „Y-m-d H:i:s“, leer bei 00:00. */
function sw_uhrzeit( $wert ) {
	$d = sw_dt( $wert );
	if ( ! $d || '00:00' === $d->format( 'H:i' ) ) {
		return '';
	}
	return $d->format( 'G:i' ) . ' Uhr';
}

/** Tage zwischen zwei Ymd-Werten. */
function sw_tage( $von, $bis ) {
	$a = sw_dt( $von );
	$b = sw_dt( $bis );
	if ( ! $a || ! $b ) {
		return 0;
	}
	return (int) $a->setTime( 12, 0 )->diff( $b->setTime( 12, 0 ) )->format( '%r%a' );
}

/** Laufzeit einer Ausstellung: von/bis (Ymd), Status, Texte. */
function sw_laufzeit( $id ) {
	$von   = (string) get_post_meta( $id, 'beginn', true );
	$bis   = (string) get_post_meta( $id, 'ende', true );
	$heute = sw_heute();
	$kommt = $von && $von > $heute;
	$vorbei = $bis && $bis < $heute;
	$laeuft = ! $kommt && ! $vorbei;

	if ( ! $von && ! $bis ) {
		$zeitraum = 'Ohne feste Laufzeit';
	} else {
		$zeitraum = ( $von ? sw_datum_kurz( $von ) : '' ) . ' – ' . ( $bis ? sw_datum_kurz( $bis ) : 'offen' );
	}

	if ( $kommt ) {
		$n    = sw_tage( $heute, $von );
		$rest = 'Beginnt in ' . $n . ( 1 === $n ? ' Tag' : ' Tagen' );
	} elseif ( $vorbei ) {
		$rest = 'Beendet';
	} elseif ( ! $bis ) {
		$rest = 'Ohne Enddatum';
	} else {
		$n    = sw_tage( $heute, $bis );
		$rest = 0 === $n ? 'Letzter Tag' : 'Noch ' . $n . ( 1 === $n ? ' Tag' : ' Tage' );
	}

	$prozent = 100;
	if ( $kommt ) {
		$prozent = 0;
	} elseif ( $laeuft && $von && $bis ) {
		$g       = max( 1, sw_tage( $von, $bis ) );
		$prozent = max( 2, min( 100, (int) round( sw_tage( $von, $heute ) / $g * 100 ) ) );
	}

	$dauer = '1' === (string) get_post_meta( $id, 'dauerausstellung', true ) && ! $von && ! $bis;
	if ( $dauer ) {
		$zeitraum = 'Dauerausstellung';
		$rest     = 'Dauerausstellung';
	}

	return compact( 'von', 'bis', 'kommt', 'vorbei', 'laeuft', 'zeitraum', 'rest', 'prozent', 'dauer' );
}

/** Bild eines Anhangs mit Nachweis. */
function sw_bild( $att_id, $groesse = 'large' ) {
	$att_id = (int) $att_id;
	if ( ! $att_id ) {
		return null;
	}
	$url = wp_get_attachment_image_url( $att_id, $groesse );
	if ( ! $url ) {
		return null;
	}
	$nachweis = trim( (string) get_post_meta( $att_id, 'k4_bildnachweis', true ) );
	if ( '' === $nachweis ) {
		$nachweis = trim( wp_strip_all_tags( (string) wp_get_attachment_caption( $att_id ) ) );
	}
	$lizenz = trim( (string) get_post_meta( $att_id, 'k4_lizenz', true ) );
	if ( $lizenz && false === stripos( $nachweis, $lizenz ) ) {
		$nachweis .= ( $nachweis ? ' · ' : '' ) . $lizenz;
	}
	return array(
		'id'       => $att_id,
		'url'      => $url,
		'nachweis' => $nachweis,
	);
}

/** Ist ein Bild hochkant? */
function sw_bild_hoch( $att_id ) {
	$m = wp_get_attachment_metadata( (int) $att_id );
	return ! empty( $m['width'] ) && ! empty( $m['height'] ) && $m['height'] > $m['width'];
}

/**
 * Bild für Anrisse außerhalb des Artikels. Meta k4_bild_nur_artikel=1:
 * Bild nur im Artikel selbst (Bildzitat), außerhalb typografischer Ersatz.
 */
function sw_teaser_bild( $post_id, $groesse = 'large' ) {
	if ( '1' === (string) get_post_meta( (int) $post_id, 'k4_bild_nur_artikel', true ) ) {
		return null;
	}
	return sw_bild( get_post_thumbnail_id( (int) $post_id ), $groesse );
}

/** Kein Vorschaubild für soziale Netze, wenn das Bild nur im Artikel stehen darf. */
function sw_og_bild_filter( $url ) {
	if ( is_singular( 'post' ) && '1' === (string) get_post_meta( get_queried_object_id(), 'k4_bild_nur_artikel', true ) ) {
		return '';
	}
	return $url;
}
add_filter( 'wpseo_opengraph_image', 'sw_og_bild_filter' );
add_filter( 'wpseo_twitter_image', 'sw_og_bild_filter' );

/** Video im Artikel (Meta k4_video_url, MP4, stumm, Schleife). */
function sw_artikel_video( $post_id ) {
	$u = trim( (string) get_post_meta( (int) $post_id, 'k4_video_url', true ) );
	return $u ? esc_url_raw( $u ) : '';
}

/** Daten eines Ortes. */
function sw_ort( $id ) {
	$id = (int) $id;
	if ( ! $id || 'k4_ort' !== get_post_type( $id ) ) {
		return null;
	}
	$strasse = trim( (string) get_post_meta( $id, 'strasse', true ) );
	$plz     = trim( (string) get_post_meta( $id, 'plz', true ) );
	$stadt   = trim( (string) get_post_meta( $id, 'stadt', true ) );
	$adr     = trim( $strasse . ( $strasse && ( $plz || $stadt ) ? ', ' : '' ) . trim( $plz . ' ' . $stadt ) );
	$typ     = wp_get_post_terms( $id, 'k4_ortstyp', array( 'fields' => 'names' ) );
	$insta   = (string) get_post_meta( $id, 'instagram', true );
	if ( ! $insta ) {
		$insta = (string) get_post_meta( $id, 'insta', true );
	}
	return array(
		'id'       => $id,
		'n'        => get_the_title( $id ),
		'link'     => get_permalink( $id ),
		'stadt'    => $stadt,
		'adr'      => $adr,
		'zeiten'   => trim( (string) get_post_meta( $id, 'oeffnungszeiten', true ) ),
		'eintritt' => trim( (string) get_post_meta( $id, 'eintritt', true ) ),
		'web'      => esc_url_raw( (string) get_post_meta( $id, 'website', true ) ),
		'insta'    => esc_url_raw( $insta ),
		'lat'      => (string) get_post_meta( $id, 'lat', true ),
		'lng'      => (string) get_post_meta( $id, 'lng', true ),
		'typ'      => ( ! is_wp_error( $typ ) && $typ ) ? $typ[0] : '',
		'bild'     => sw_bild( get_post_thumbnail_id( $id ) ),
	);
}

/** Bild einer Ausstellung; Ersatzbild (Haus) wird als solches gekennzeichnet. */
function sw_ausst_bild( $id, $ort = null ) {
	$b      = sw_bild( get_post_thumbnail_id( $id ) );
	$ersatz = '1' === (string) get_post_meta( $id, 'bild_ersatz', true );
	if ( ! $b && $ort && $ort['bild'] ) {
		$b      = $ort['bild'];
		$ersatz = true;
	}
	if ( $b && $ersatz ) {
		$b['nachweis'] = 'Bild zeigt das Haus' . ( $b['nachweis'] ? ' · ' . $b['nachweis'] : '' );
	}
	return $b;
}

/** Künstler*innen: verknüpfte Einträge, sonst Namen aus dem Textfeld. */
function sw_kuenstler( $id ) {
	$ids = get_post_meta( $id, 'kuenstler', true );
	$out = array();
	if ( is_array( $ids ) ) {
		foreach ( $ids as $k ) {
			$k = (int) $k;
			if ( $k && 'publish' === get_post_status( $k ) ) {
				$out[] = array( 'n' => get_the_title( $k ), 'link' => get_permalink( $k ) );
			}
		}
	}
	if ( ! $out ) {
		$namen = (string) get_post_meta( $id, 'kuenstler_namen', true );
		foreach ( array_filter( array_map( 'trim', explode( ',', $namen ) ) ) as $n ) {
			$kid   = function_exists( 'sw_kue_id' ) ? sw_kue_id( $n ) : null;
			$out[] = array( 'n' => preg_replace( '/\s*\(.*\)\s*$/', '', $n ), 'link' => $kid ? get_permalink( $kid ) : '' );
		}
	}
	return $out;
}

/** Künstlerliste als HTML (Links, Kommas, „u. a.“ ab $max). */
function sw_kuenstler_html( $liste, $max = 0 ) {
	$teile = array();
	foreach ( $liste as $i => $k ) {
		if ( $max && $i >= $max ) {
			break;
		}
		$teile[] = $k['link'] ? '<a href="' . esc_url( $k['link'] ) . '" class="ps-link">' . esc_html( $k['n'] ) . '</a>' : esc_html( $k['n'] );
	}
	return implode( ', ', $teile ) . ( $max && count( $liste ) > $max ? ' u. a.' : '' );
}

/** Domain einer URL ohne www. */
function sw_domain( $url ) {
	$h = wp_parse_url( (string) $url, PHP_URL_HOST );
	return $h ? preg_replace( '/^www\./', '', $h ) : '';
}

/** Typ eines Termins aus seiner Taxonomie, sonst „Termin“. */
function sw_termin_typ( $id ) {
	foreach ( get_object_taxonomies( 'k4_event' ) as $tax ) {
		$t = wp_get_post_terms( $id, $tax, array( 'fields' => 'names' ) );
		if ( ! is_wp_error( $t ) && $t ) {
			return $t[0];
		}
	}
	return 'Termin';
}

/** Kommende Termine (veröffentlicht), optional gefiltert. */
function sw_termine( $meta = array(), $anzahl = 6, $ohne = 0 ) {
	$mq = array(
		'relation' => 'AND',
		'beginn'   => array( 'key' => 'beginn', 'compare' => 'EXISTS' ),
		array(
			'relation' => 'OR',
			array( 'key' => 'beginn', 'value' => wp_date( 'Y-m-d 00:00:00' ), 'compare' => '>=', 'type' => 'DATETIME' ),
			array( 'key' => 'ende', 'value' => wp_date( 'Y-m-d 00:00:00' ), 'compare' => '>=', 'type' => 'DATETIME' ),
		),
	);
	foreach ( $meta as $k => $v ) {
		$mq[] = array( 'key' => $k, 'value' => $v, 'compare' => is_array( $v ) ? 'IN' : '=' );
	}
	return get_posts( array(
		'post_type'      => 'k4_event',
		'post_status'    => 'publish',
		'posts_per_page' => $anzahl,
		'post__not_in'   => $ohne ? array( $ohne ) : array(),
		'no_found_rows'  => true,
		'meta_query'     => $mq,
		'orderby'        => array( 'beginn' => 'ASC' ),
	) );
}

/** Laufende und kommende Ausstellungen (veröffentlicht), optional an Orten. */
function sw_ausstellungen_aktuell( $orte = array(), $anzahl = 3, $ohne = 0 ) {
	$mq = array(
		'relation' => 'AND',
		array(
			'relation' => 'OR',
			array( 'key' => 'ende', 'value' => sw_heute(), 'compare' => '>=', 'type' => 'NUMERIC' ),
			array( 'key' => 'ende', 'compare' => 'NOT EXISTS' ),
			array( 'key' => 'ende', 'value' => '' ),
		),
	);
	if ( $orte ) {
		$mq[] = array( 'key' => 'ort', 'value' => array_map( 'strval', (array) $orte ), 'compare' => 'IN' );
	}
	$ids = get_posts( array(
		'post_type'      => 'k4_ausstellung',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'post__not_in'   => $ohne ? array( $ohne ) : array(),
		'no_found_rows'  => true,
		'meta_query'     => $mq,
	) );
	usort( $ids, function ( $a, $b ) {
		return strcmp( (string) get_post_meta( $a, 'beginn', true ), (string) get_post_meta( $b, 'beginn', true ) );
	} );
	return $anzahl > 0 ? array_slice( $ids, 0, $anzahl ) : $ids;
}

/** IDs aller Orte einer Stadt. */
function sw_orte_in( $stadt ) {
	if ( ! $stadt ) {
		return array();
	}
	return get_posts( array(
		'post_type'      => 'k4_ort',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'meta_query'     => array( array( 'key' => 'stadt', 'value' => $stadt ) ),
	) );
}

/**
 * Nobleman: jeder Großbuchstabe bekommt sein Stylistic Set (Dirk 27.12., S aus ss02 seit 29.12.).
 * Gibt escaptes HTML zurück.
 */
function sw_nob( $text ) {
	static $set = array( 'C' => 1, 'I' => 1, 'L' => 1, 'X' => 1, 'Y' => 1, 'S' => 2, 'A' => 2, 'B' => 2, 'D' => 2, 'E' => 2, 'F' => 2, 'G' => 2, 'M' => 2, 'N' => 2, 'O' => 2, 'T' => 2, 'U' => 2, 'V' => 3, 'W' => 3, 'K' => 4, 'P' => 4, 'Q' => 4, 'R' => 4, 'Z' => 4, 'H' => 5 );
	$out = '';
	foreach ( preg_split( '//u', (string) $text, -1, PREG_SPLIT_NO_EMPTY ) as $ch ) {
		$out .= isset( $set[ $ch ] ) ? '<span class="k4n' . $set[ $ch ] . '">' . $ch . '</span>' : esc_html( $ch );
	}
	return $out;
}

/** Kalenderdatei (.ics) als data-URL und Google-Link für einen Eintrag. */
function sw_kalender( $uid, $titel, $start, $ende, $ganztags, $ort, $text, $url, $erinnern_tage = 0 ) {
	$esc = function ( $s ) {
		return str_replace( array( '\\', ';', ',', "\n" ), array( '\\\\', '\\;', '\\,', '\\n' ), (string) $s );
	};
	$fmt = $ganztags ? 'Ymd' : 'Ymd\THis';
	$z   = array( 'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//SEHENSWERT//DE', 'BEGIN:VEVENT', 'UID:' . $uid . '@sehenswert.art', 'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ) );
	$z[] = $ganztags ? 'DTSTART;VALUE=DATE:' . $start->format( $fmt ) : 'DTSTART;TZID=Europe/Berlin:' . $start->format( $fmt );
	$z[] = $ganztags ? 'DTEND;VALUE=DATE:' . $ende->format( $fmt ) : 'DTEND;TZID=Europe/Berlin:' . $ende->format( $fmt );
	$z[] = 'SUMMARY:' . $esc( $titel );
	$z[] = 'LOCATION:' . $esc( $ort );
	$z[] = 'DESCRIPTION:' . $esc( $text . "\n" . $url );
	$z[] = 'URL:' . $url;
	if ( $erinnern_tage ) {
		$z = array_merge( $z, array( 'BEGIN:VALARM', 'ACTION:DISPLAY', 'DESCRIPTION:' . $esc( $titel ), 'TRIGGER:-P' . (int) $erinnern_tage . 'D', 'END:VALARM' ) );
	}
	$z   = array_merge( $z, array( 'END:VEVENT', 'END:VCALENDAR' ) );
	$ics = 'data:text/calendar;charset=utf-8,' . rawurlencode( implode( "\r\n", $z ) );
	$g   = 'https://calendar.google.com/calendar/render?action=TEMPLATE&text=' . rawurlencode( $titel ) . '&dates=' . $start->format( $fmt ) . '/' . $ende->format( $fmt ) . '&location=' . rawurlencode( $ort ) . '&details=' . rawurlencode( $text . "\n" . $url ) . ( $ganztags ? '' : '&ctz=Europe/Berlin' );
	return array( 'ics' => $ics, 'google' => $g, 'datei' => sanitize_title( $titel ) . '.ics' );
}

/** Link zu OpenStreetMap (Route/Karte) für einen Ort. */
function sw_osm_link( $ort ) {
	if ( ! $ort || ! $ort['lat'] || ! $ort['lng'] ) {
		return '';
	}
	return 'https://www.openstreetmap.org/?mlat=' . rawurlencode( $ort['lat'] ) . '&mlon=' . rawurlencode( $ort['lng'] ) . '#map=17/' . rawurlencode( $ort['lat'] ) . '/' . rawurlencode( $ort['lng'] );
}

/** Magazin-Text: Rubrik, Datum, Bild, Teaser, Ort der Ausstellung, Lesezeit. */
function sw_text( $p ) {
	$p    = get_post( $p );
	$kat  = get_the_category( $p->ID );
	$aus  = maybe_unserialize( get_post_meta( $p->ID, 'bezug_ausstellungen', true ) );
	$aid  = is_array( $aus ) && $aus ? (int) $aus[0] : 0;
	$ort  = $aid ? sw_ort( get_post_meta( $aid, 'ort', true ) ) : null;
	if ( ! $ort ) {
		$orte = maybe_unserialize( get_post_meta( $p->ID, 'bezug_orte', true ) );
		$ort  = is_array( $orte ) && $orte ? sw_ort( (int) $orte[0] ) : null;
	}
	$inhalt = (string) $p->post_content;
	$pos    = strpos( $inhalt, '<figure class="k4-bildstrecke"' );
	$text   = false !== $pos ? substr( $inhalt, 0, $pos ) : $inhalt;
	$worte  = str_word_count( wp_strip_all_tags( $text ) );
	$autor  = get_the_author_meta( 'display_name', $p->post_author );
	if ( ! $autor || 'mag_k4_nolte' === get_the_author_meta( 'user_login', $p->post_author ) ) {
		$autor = 'Redaktion';
	}
	return array(
		'id'      => $p->ID,
		'titel'   => get_the_title( $p ),
		'url'     => get_permalink( $p ),
		'rubrik'  => $kat ? $kat[0]->name : 'Magazin',
		'datum'   => wp_date( 'j. F Y', get_post_timestamp( $p ) ),
		'kurz'    => wp_date( 'j.n.Y', get_post_timestamp( $p ) ),
		'monat'   => wp_date( 'F Y', get_post_timestamp( $p ) ),
		'teaser'  => $p->post_excerpt ? $p->post_excerpt : wp_trim_words( wp_strip_all_tags( $text ), 30, ' …' ),
		'bild'    => sw_teaser_bild( $p->ID ),
		'bild_artikel' => sw_bild( get_post_thumbnail_id( $p ) ),
		'ort'     => $ort,
		'wo'      => $ort ? $ort['n'] . ' · ' . $ort['stadt'] : '',
		'aid'     => $aid,
		'lesezeit' => max( 1, (int) round( $worte / 220 ) ) . ' Min.',
		'autor'   => $autor,
		'text'    => $text,
		'rest'    => false !== $pos ? substr( $inhalt, $pos ) : '',
	);
}

/** Kritiken aus der Lektüre zu einem Text (veröffentlicht, mit Haltung). */
function sw_stimmen( $aid ) {
	if ( ! $aid ) {
		return array();
	}
	$l = get_posts( array( 'post_type' => 'k4_lektuere', 'post_status' => 'publish', 'numberposts' => -1, 'meta_query' => array( array( 'key' => 'bereich', 'value' => 'presseschau' ), array( 'key' => 'bezug_ausstellungen', 'value' => '"' . (int) $aid . '"', 'compare' => 'LIKE' ) ) ) );
	return array_values( array_filter( $l, function ( $x ) {
		return '' !== (string) get_post_meta( $x->ID, 'haltung', true );
	} ) );
}

/** Gesetzte Fläche statt Foto (Text ohne freigegebenes Bild). */
function sw_ersatz( $titel, $lbl = '' ) {
	return '<span class="ersatz"><span class="lbl">' . esc_html( $lbl ) . '</span><span class="sw" style="align-self: flex-end">' . sw_nob( mb_strtoupper( mb_substr( wp_strip_all_tags( $titel ), 0, 1 ) ) ) . '</span></span>';
}
