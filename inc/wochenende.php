<?php
/**
 * Plus: Mein Wochenende (/wochenende/). Aus der Merkliste wird ein Plan für Samstag und Sonntag:
 * feste Termine mit Uhrzeit, dazu Ausstellungen und Orte, die an dem Tag offen sind, in kurzer Wegreihenfolge.
 * Eigene Verschiebungen in User-Meta sw_we_tage (Schlüssel a123 => sa|so|weg). Teilen: Token in sw_we_token, Ansicht /wochenende/?p=TOKEN ohne Anmeldung.
 */

defined( 'ABSPATH' ) || exit;

/** Die beiden Tage: dieses Wochenende (ab heute), sonst das kommende. */
function sw_we_tage() {
	$h = new DateTimeImmutable( 'today', wp_timezone() );
	$n = (int) $h->format( 'N' );
	if ( 7 === $n ) {
		return array( 'so' => $h );
	}
	$sa = 6 === $n ? $h : $h->modify( 'next saturday' );
	return array( 'sa' => $sa, 'so' => $sa->modify( '+1 day' ) );
}

/** Luftlinie in km. */
function sw_we_km( $a, $b ) {
	$r  = M_PI / 180;
	$dl = ( $b[0] - $a[0] ) * $r;
	$do = ( $b[1] - $a[1] ) * $r;
	$h  = sin( $dl / 2 ) ** 2 + cos( $a[0] * $r ) * cos( $b[0] * $r ) * sin( $do / 2 ) ** 2;
	return 12742 * asin( sqrt( $h ) );
}

/** Minuten als „18 Uhr“ / „18.30 Uhr“. */
function sw_we_uhr( $m ) {
	return intdiv( $m, 60 ) . ( $m % 60 ? '.' . sprintf( '%02d', $m % 60 ) : '' ) . ' Uhr';
}

/**
 * Plan für ein Konto.
 * Rückgabe: array( 'tage' => array( 'sa' => array( 'datum' => DTI, 'termine' => [...], 'gang' => [...] ), … ), 'rest' => [...] ).
 */
function sw_we_plan( $uid ) {
	$tage  = sw_we_tage();
	$wahl  = get_user_meta( $uid, 'sw_we_tage', true );
	$wahl  = is_array( $wahl ) ? $wahl : array();
	$plan  = array();
	foreach ( $tage as $k => $d ) {
		$plan[ $k ] = array( 'datum' => $d, 'termine' => array(), 'gang' => array() );
	}
	$rest = array();
	foreach ( sw_merkliste_lesen( $uid ) as $m ) {
		$key = $m['t'] . $m['id'];
		if ( 'publish' !== get_post_status( $m['id'] ) || 't' === $m['t'] ) {
			continue;
		}
		$titel = html_entity_decode( get_the_title( $m['id'] ), ENT_QUOTES, 'UTF-8' );
		if ( 'e' === $m['t'] ) {
			$b = sw_dt( get_post_meta( $m['id'], 'beginn', true ) );
			$o = sw_ort( get_post_meta( $m['id'], 'ort', true ) );
			foreach ( $tage as $k => $d ) {
				if ( $b && $b->format( 'Ymd' ) === $d->format( 'Ymd' ) ) {
					$plan[ $k ]['termine'][] = array( 'key' => $key, 't' => $titel, 'u' => get_permalink( $m['id'] ), 'zeit' => sw_uhrzeit( get_post_meta( $m['id'], 'beginn', true ) ), 'min' => (int) $b->format( 'G' ) * 60 + (int) $b->format( 'i' ), 'ort' => $o );
				}
			}
			continue;
		}
		$aid = 'a' === $m['t'] ? $m['id'] : 0;
		$o   = sw_ort( $aid ? get_post_meta( $aid, 'ort', true ) : $m['id'] );
		if ( ! $o ) {
			continue;
		}
		$item = array( 'key' => $key, 't' => $titel, 'u' => get_permalink( $m['id'] ), 'ort' => $o, 'ausst' => (bool) $aid, 'offen' => array() );
		foreach ( $tage as $k => $d ) {
			if ( $aid ) {
				$von = (string) get_post_meta( $aid, 'beginn', true );
				$bis = (string) get_post_meta( $aid, 'ende', true );
				$ymd = $d->format( 'Ymd' );
				if ( ( $von && $von > $ymd ) || ( $bis && $bis < $ymd ) ) {
					continue;
				}
			}
			$oz = sw_oeff_tag( $o['zeiten'], $d );
			if ( array() === $oz ) {
				continue;
			}
			$item['offen'][ $k ] = $oz; // null = Zeiten unklar.
		}
		if ( ! $item['offen'] ) {
			$rest[] = $item + array( 'grund' => $aid ? 'läuft an diesen Tagen nicht oder das Haus hat zu' : 'hat an diesen Tagen zu' );
			continue;
		}
		$w = $wahl[ $key ] ?? '';
		if ( 'weg' === $w ) {
			$rest[] = $item + array( 'grund' => 'von dir herausgenommen', 'weg' => true );
			continue;
		}
		if ( isset( $item['offen'][ $w ] ) ) {
			$tag = $w;
		} else {
			// Sicher offen vor unklar; bei gleichem Stand der Tag mit weniger Halten.
			$tag = null;
			foreach ( array_keys( $item['offen'] ) as $k ) {
				if ( null === $tag ) {
					$tag = $k;
					continue;
				}
				$a = null !== $item['offen'][ $k ];
				$b = null !== $item['offen'][ $tag ];
				if ( ( $a && ! $b ) || ( $a === $b && count( $plan[ $k ]['gang'] ) + 1 < count( $plan[ $tag ]['gang'] ) ) ) {
					$tag = $k;
				}
			}
		}
		$plan[ $tag ]['gang'][] = $item;
	}
	foreach ( $plan as $k => $p ) {
		usort( $plan[ $k ]['termine'], function ( $x, $y ) {
			return $x['min'] - $y['min'];
		} );
		$plan[ $k ]['gang'] = sw_we_reihe( $p['gang'], $k );
	}
	return array( 'tage' => $plan, 'rest' => $rest );
}

/** Reihenfolge: beginnt beim Haus, das am frühesten schließt, dann immer das nächstgelegene. */
function sw_we_reihe( $gang, $tag ) {
	if ( count( $gang ) < 2 ) {
		return $gang;
	}
	$zu = function ( $i ) use ( $tag ) {
		$oz = $i['offen'][ $tag ];
		return $oz ? max( array_column( $oz, 1 ) ) : 24 * 60;
	};
	usort( $gang, function ( $x, $y ) use ( $zu ) {
		return $zu( $x ) - $zu( $y );
	} );
	$aus  = array( array_shift( $gang ) );
	while ( $gang ) {
		$l    = end( $aus );
		$best = 0;
		$bd   = INF;
		foreach ( $gang as $i => $g ) {
			$d = ( $l['ort']['lat'] && $g['ort']['lat'] ) ? sw_we_km( array( (float) $l['ort']['lat'], (float) $l['ort']['lng'] ), array( (float) $g['ort']['lat'], (float) $g['ort']['lng'] ) ) : 999;
			if ( $d < $bd ) {
				$bd   = $d;
				$best = $i;
			}
		}
		$aus[] = $gang[ $best ];
		array_splice( $gang, $best, 1 );
	}
	return $aus;
}

/** Weg zwischen zwei Halten als Text. */
function sw_we_weg( $a, $b ) {
	if ( ! $a['lat'] || ! $b['lat'] ) {
		return '';
	}
	$d = sw_we_km( array( (float) $a['lat'], (float) $a['lng'] ), array( (float) $b['lat'], (float) $b['lng'] ) ) * 1.3; // Umweg gegenüber Luftlinie.
	if ( $d < 0.15 ) {
		return 'gleich nebenan';
	}
	if ( $d < 2.5 ) {
		return 'etwa ' . max( 2, (int) round( $d / 4.8 * 60 ) ) . ' Min. zu Fuß';
	}
	if ( $d < 8 ) {
		return 'etwa ' . max( 5, (int) round( $d / 15 * 60 ) ) . ' Min. mit dem Rad';
	}
	return 'etwa ' . number_format_i18n( $d, 0 ) . ' km, mit Bahn oder Auto';
}

/** Konto zu einem Teilen-Link. */
function sw_we_token_konto( $token ) {
	if ( ! preg_match( '/^[a-f0-9]{24}$/', (string) $token ) ) {
		return 0;
	}
	$q = get_users( array( 'meta_key' => 'sw_we_token', 'meta_value' => $token, 'number' => 1, 'fields' => 'ID' ) ); // phpcs:ignore
	return $q && sw_plus_aktiv( (int) $q[0] ) ? (int) $q[0] : 0;
}

// Formulare auf /wochenende/: Tag wechseln, herausnehmen, Link anlegen/zurückziehen (ohne JavaScript).
add_action( 'template_redirect', function () {
	if ( 'wochenende' !== get_query_var( 'sw_seite' ) ) {
		return;
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! is_user_logged_in() || ! sw_plus_aktiv() ) { // phpcs:ignore
		return;
	}
	check_admin_referer( 'sw_we' );
	$uid = get_current_user_id();
	if ( isset( $_POST['key'], $_POST['tag'] ) ) {
		$key  = sanitize_key( wp_unslash( $_POST['key'] ) );
		$tag  = sanitize_key( wp_unslash( $_POST['tag'] ) );
		$wahl = get_user_meta( $uid, 'sw_we_tage', true );
		$wahl = is_array( $wahl ) ? $wahl : array();
		if ( in_array( $tag, array( 'sa', 'so', 'weg' ), true ) ) {
			$wahl[ $key ] = $tag;
		} else {
			unset( $wahl[ $key ] );
		}
		update_user_meta( $uid, 'sw_we_tage', array_slice( $wahl, -300, null, true ) );
	}
	if ( isset( $_POST['teilen'] ) ) {
		if ( 'neu' === $_POST['teilen'] ) {
			update_user_meta( $uid, 'sw_we_token', bin2hex( random_bytes( 12 ) ) );
		} else {
			delete_user_meta( $uid, 'sw_we_token' );
		}
	}
	wp_safe_redirect( home_url( '/wochenende/' ) );
	exit;
} );
