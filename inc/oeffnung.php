<?php
/**
 * Öffnungszeiten aus dem Freitext lesen, vorsichtig: lieber „unbekannt“ als falsch.
 * Ergebnis von sw_oeffnung_status(): array( 'k' => offen|spaeter|zu|'' , 'txt' => kurzer Hinweis ).
 */

defined( 'ABSPATH' ) || exit;

/** Gesetzliche Feiertage NRW/Niedersachsen (gemeinsame Tage) als 'md'. */
function sw_feiertage( $jahr ) {
	$a = $jahr % 19;
	$b = intdiv( $jahr, 100 );
	$c = $jahr % 100;
	$d = intdiv( $b, 4 );
	$e = $b % 4;
	$f = intdiv( $b + 8, 25 );
	$g = intdiv( $b - $f + 1, 3 );
	$h = ( 19 * $a + $b - $d - $g + 15 ) % 30;
	$i = intdiv( $c, 4 );
	$k = $c % 4;
	$l = ( 32 + 2 * $e + 2 * $i - $h - $k ) % 7;
	$m = intdiv( $a + 11 * $h + 22 * $l, 451 );
	$mon = intdiv( $h + $l - 7 * $m + 114, 31 );
	$tag = ( ( $h + $l - 7 * $m + 114 ) % 31 ) + 1;
	$os  = new DateTimeImmutable( sprintf( '%04d-%02d-%02d', $jahr, $mon, $tag ) );
	$f   = array( '0101', '0501', '1003', '1225', '1226', '1101' );
	foreach ( array( -2, 1, 39, 50, 60 ) as $off ) {
		$f[] = $os->modify( ( $off >= 0 ? '+' : '' ) . $off . ' days' )->format( 'md' );
	}
	return $f;
}

/** Wochentage aus einem Ausdruck wie „Di–So“, „Do und Fr“, „Sa/So“, „Di, Mi“. */
function sw_oeff_tage( $s ) {
	$n   = array( 'mo' => 1, 'di' => 2, 'mi' => 3, 'do' => 4, 'fr' => 5, 'sa' => 6, 'so' => 7 );
	$out = array();
	if ( ! preg_match_all( '/\b(Mo|Di|Mi|Do|Fr|Sa|So)\b(?:\s*[–-]\s*\b(Mo|Di|Mi|Do|Fr|Sa|So)\b)?/u', $s, $mm, PREG_SET_ORDER ) ) {
		return $out;
	}
	foreach ( $mm as $m ) {
		$von = $n[ strtolower( $m[1] ) ];
		$bis = ! empty( $m[2] ) ? $n[ strtolower( $m[2] ) ] : $von;
		for ( $t = $von; ; $t = $t % 7 + 1 ) {
			$out[ $t ] = true;
			if ( $t === $bis ) {
				break;
			}
		}
	}
	return array_keys( $out );
}

/** Zeitspannen „10–18“, „14.30–18“, „11:00–18:00“ als Minutenpaare. */
function sw_oeff_zeiten( $s ) {
	$out = array();
	if ( preg_match_all( '/(?<![\d.])(\d{1,2})(?:[.:](\d{2}))?\s*[–-]\s*(\d{1,2})(?:[.:](\d{2}))?(?![\d.])/u', $s, $mm, PREG_SET_ORDER ) ) {
		foreach ( $mm as $m ) {
			$a = (int) $m[1] * 60 + (int) ( $m[2] ?? 0 );
			$b = (int) $m[3] * 60 + (int) ( $m[4] ?? 0 );
			if ( $a < $b && $b <= 24 * 60 && (int) $m[1] <= 23 ) {
				$out[] = array( $a, $b );
			}
		}
	}
	return $out;
}

/** Wochenplan aus dem Text, oder null wenn unsicher. */
function sw_oeff_plan( $txt ) {
	$t = trim( (string) $txt );
	if ( '' === $t || preg_match( '/während|ausstellungstag|nur mit|anfrage|keine allgemeinen|siehe|^wie |abweichend|stand unbekannt|märz|april|okt|nov\.|feb|winterpause|kernzeit|büro/iu', $t ) ) {
		return null;
	}
	$t    = preg_replace( '/\([^)]*\)/u', ' ', $t );
	$t    = str_replace( array( 'Sa+So', 'Uhr', '.00' ), array( 'Sa/So', ' ', '' ), $t );
	$plan = array();
	$offen = array();
	foreach ( preg_split( '/;/u', $t ) as $seg ) {
		if ( preg_match( '/geschl|betriebsferien|pause|außenanlagen|schaufenster|führung/iu', $seg ) && ! preg_match( '/\d{1,2}\s*[–-]\s*\d{1,2}/u', preg_replace( '/\d{1,2}\.\d{1,2}\.(\d{2,4})?/u', '', $seg ) ) ) {
			continue;
		}
		foreach ( preg_split( '/,/u', $seg ) as $kl ) {
			if ( preg_match( '/monat|jede|geschl|\d\.\s*(?:sonntag|samstag|freitag|donnerstag|so|sa|fr|do)\b/iu', $kl ) ) {
				$offen = array();
				continue;
			}
			$kl    = preg_replace( '/\d{1,2}\.\d{1,2}\.(\d{2,4})?/u', ' ', $kl );
			$tage  = sw_oeff_tage( $kl );
			$zeit  = sw_oeff_zeiten( $kl );
			if ( $tage && ! $zeit ) {
				$offen = array_merge( $offen, $tage );
				continue;
			}
			if ( ! $zeit ) {
				continue;
			}
			$tage  = array_merge( $offen, $tage );
			$offen = array();
			if ( ! $tage ) {
				continue;
			}
			foreach ( $tage as $d ) {
				if ( isset( $plan[ $d ] ) ) {
					return null; // Zwei Angaben für denselben Tag: lieber nichts sagen.
				}
				$plan[ $d ] = $zeit;
			}
		}
	}
	return $plan ? $plan : null;
}

/** Ist heute laut Text ein Schließtag oder eine Sonderzeit? true = zu, null = unklar, false = nichts gesagt. */
function sw_oeff_heute_sonder( $txt, DateTimeImmutable $jetzt ) {
	$d   = (int) $jetzt->format( 'j' );
	$m   = (int) $jetzt->format( 'n' );
	$ymd = $jetzt->format( 'Ymd' );
	foreach ( preg_split( '/;/u', (string) $txt ) as $seg ) {
		// Spannen „24.12.2026–01.01.2027“ oder „24.–26.12.“.
		if ( preg_match_all( '/(\d{1,2})\.(?:(\d{1,2})\.(\d{4})?)?\s*[–-]\s*(\d{1,2})\.(\d{1,2})\.(\d{4})?/u', $seg, $mm, PREG_SET_ORDER ) ) {
			foreach ( $mm as $x ) {
				$y2 = ! empty( $x[6] ) ? (int) $x[6] : (int) $jetzt->format( 'Y' );
				$m1 = $x[2] ? (int) $x[2] : (int) $x[5];
				$y1 = $x[3] ? (int) $x[3] : ( $m1 > (int) $x[5] ? $y2 - 1 : $y2 );
				$a  = sprintf( '%04d%02d%02d', $y1, $m1, (int) $x[1] );
				$b  = sprintf( '%04d%02d%02d', $y2, (int) $x[5], (int) $x[4] );
				if ( $ymd >= $a && $ymd <= $b ) {
					return preg_match( '/geschl|ferien|pause|zu /iu', $seg ) ? true : null;
				}
			}
		}
		// „bis 08.01.2027 geschlossen“.
		if ( preg_match( '/bis\s+(\d{1,2})\.(\d{1,2})\.(\d{4})?/u', $seg, $x ) && preg_match( '/geschl|pause/iu', $seg ) ) {
			$y = $x[3] ? (int) $x[3] : (int) $jetzt->format( 'Y' );
			if ( $ymd <= sprintf( '%04d%02d%02d', $y, (int) $x[2], (int) $x[1] ) ) {
				return true;
			}
		}
		// Einzelne Tage: „31.12.“, „24., 25., 31.12.“, „24./25./31.12.2026“, „1.1.“.
		if ( preg_match_all( '/(?<![\d.])(\d{1,2})\.(\d{1,2})\.(?:\d{4})?(?!\d)/u', $seg, $mm, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
			foreach ( $mm as $x ) {
				if ( (int) $x[2][0] !== $m ) {
					continue;
				}
				$tage   = array( (int) $x[1][0] );
				$vorher = substr( $seg, 0, $x[0][1] );
				while ( preg_match( '/(?<![\d.])(\d{1,2})\.\s*(?:,|\/|und)?\s*$/u', $vorher, $y, PREG_OFFSET_CAPTURE ) ) {
					$tage[] = (int) $y[1][0];
					$vorher = substr( $vorher, 0, $y[0][1] );
				}
				if ( in_array( $d, $tage, true ) ) {
					return preg_match( '/geschl|zu an/iu', $seg ) ? true : null;
				}
			}
		}
	}
	return false;
}

/** Status für jetzt. */
function sw_oeffnung_status( $txt, $jetzt = null ) {
	$jetzt = $jetzt ? $jetzt : new DateTimeImmutable( 'now', wp_timezone() );
	$leer  = array( 'k' => '', 'txt' => '' );
	$plan  = sw_oeff_plan( $txt );
	if ( ! $plan ) {
		return $leer;
	}
	$sonder = sw_oeff_heute_sonder( $txt, $jetzt );
	if ( true === $sonder ) {
		return array( 'k' => 'zu', 'txt' => 'Heute geschlossen' );
	}
	if ( null === $sonder || in_array( $jetzt->format( 'md' ), sw_feiertage( (int) $jetzt->format( 'Y' ) ), true ) ) {
		return $leer;
	}
	$tag  = (int) $jetzt->format( 'N' );
	$min  = (int) $jetzt->format( 'G' ) * 60 + (int) $jetzt->format( 'i' );
	$uhr  = function ( $x ) {
		return intdiv( $x, 60 ) . ( $x % 60 ? '.' . sprintf( '%02d', $x % 60 ) : '' ) . ' Uhr';
	};
	if ( empty( $plan[ $tag ] ) ) {
		return array( 'k' => 'zu', 'txt' => 'Heute geschlossen' );
	}
	foreach ( $plan[ $tag ] as $z ) {
		if ( $min >= $z[0] && $min < $z[1] ) {
			return array( 'k' => 'offen', 'txt' => 'Jetzt geöffnet, bis ' . $uhr( $z[1] ) );
		}
		if ( $min < $z[0] ) {
			return array( 'k' => 'spaeter', 'txt' => 'Öffnet heute um ' . $uhr( $z[0] ) );
		}
	}
	return array( 'k' => 'zu', 'txt' => 'Heute nicht mehr geöffnet' );
}

/**
 * Öffnungszeiten eines Tages als Minuten-Spannen: array( array( von, bis ), … ), array() = geschlossen, null = unklar.
 * Für den Unterwegs-Modus der Art Map (Browser prüft selbst, ob gerade offen ist).
 */
function sw_oeff_tag( $txt, DateTimeImmutable $tag ) {
	$plan = sw_oeff_plan( $txt );
	if ( ! $plan ) {
		return null;
	}
	$sonder = sw_oeff_heute_sonder( $txt, $tag );
	if ( true === $sonder ) {
		return array();
	}
	if ( null === $sonder || in_array( $tag->format( 'md' ), sw_feiertage( (int) $tag->format( 'Y' ) ), true ) ) {
		return null;
	}
	return empty( $plan[ (int) $tag->format( 'N' ) ] ) ? array() : array_values( $plan[ (int) $tag->format( 'N' ) ] );
}
