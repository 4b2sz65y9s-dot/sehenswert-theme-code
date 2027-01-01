<?php
/**
 * Art Map: eigene Grundkarte (OSM-Daten via Overture), Punkte aus WordPress.
 * Projektionen wie im Prototyp (daten.py): Münster-Fläche 1000 x 781, Region aus rgparam.
 */

defined( 'ABSPATH' ) || exit;

/** Lage in Prozent auf der Münster- bzw. Regionalkarte. */
function sw_lage( $lat, $lng ) {
	$lat = (float) $lat;
	$lng = (float) $lng;
	$x   = 7411.53374533 * $lng - 56068.54175959;
	$y   = -12010.52092941 * $lat + 624427.13945147;
	$ms  = ( $x >= 0 && $x <= 1000 && $y >= 0 && $y <= 781 ) ? array( round( $x / 10, 2 ), round( $y / 7.81, 2 ) ) : null;
	$k   = 0.6166735189009436;
	$s   = 734.5300398547324;
	$x2  = 500 + ( $lng * $k - 4.758954245466402 ) * $s;
	$y2  = 390.5 - ( $lat - 51.8658181 ) * $s;
	return array( 'ms' => $ms, 'rg' => array( round( $x2 / 10, 2 ), round( $y2 / 7.81, 2 ) ) );
}

/** Daten für die Karte (einmal pro Aufruf). */
function sw_karte_daten() {
	static $d = null;
	if ( null !== $d ) {
		return $d;
	}
	$lauf = array();
	foreach ( sw_laufende_ids() as $aid ) {
		$oid = (int) get_post_meta( $aid, 'ort', true );
		if ( $oid && ! isset( $lauf[ $oid ] ) ) {
			$b = get_post_meta( $aid, 'bild_ersatz', true ) ? null : sw_bild( get_post_thumbnail_id( $aid ), 'medium' );
			$lauf[ $oid ] = array( get_the_title( $aid ), $b ? $b['url'] : '' );
		}
	}
	$orte  = array();
	$heute = new DateTimeImmutable( 'today', wp_timezone() );
	$tage  = array( $heute, $heute->modify( '+1 day' ) );
	foreach ( get_posts( array( 'post_type' => 'k4_ort', 'post_status' => 'publish', 'numberposts' => -1 ) ) as $p ) {
		$lat = get_post_meta( $p->ID, 'lat', true );
		$lng = get_post_meta( $p->ID, 'lng', true );
		if ( ! $lat || ! $lng ) {
			continue;
		}
		$o    = sw_ort( $p->ID );
		$l    = sw_lage( $lat, $lng );
		$bild = isset( $lauf[ $p->ID ] ) && $lauf[ $p->ID ][1] ? $lauf[ $p->ID ][1] : ( $o['bild'] ? $o['bild']['url'] : '' );
		$orte[] = array(
			'id'   => $p->ID,
			'n'    => html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ),
			't'    => $o['typ'],
			'st'   => $o['stadt'],
			'adr'  => $o['adr'],
			'url'  => get_permalink( $p ),
			'ms'   => $l['ms'],
			'rg'   => $l['rg'],
			'a'    => isset( $lauf[ $p->ID ] ) ? html_entity_decode( $lauf[ $p->ID ][0], ENT_QUOTES, 'UTF-8' ) : '',
			'b'    => $bild,
			'la'   => (float) $lat,
			'lo'   => (float) $lng,
			'oz'   => array_combine( array_map( function ( $t ) { return $t->format( 'Ymd' ); }, $tage ), array_map( function ( $t ) use ( $o ) { return sw_oeff_tag( $o['zeiten'], $t ); }, $tage ) ),
		);
	}
	$werke = array();
	foreach ( get_posts( array( 'post_type' => 'k4_werk', 'post_status' => 'publish', 'numberposts' => -1 ) ) as $w ) {
		$lat = get_post_meta( $w->ID, 'lat', true );
		$lng = get_post_meta( $w->ID, 'lng', true );
		if ( ! $lat || ! $lng ) {
			continue;
		}
		$l = sw_lage( $lat, $lng );
		if ( ! $l['ms'] ) {
			continue;
		}
		$werke[] = array(
			'id'  => $w->ID,
			'n'   => html_entity_decode( get_the_title( $w ), ENT_QUOTES, 'UTF-8' ),
			'k'   => (string) get_post_meta( $w->ID, 'kuenstler_namen', true ),
			'j'   => (string) get_post_meta( $w->ID, 'ausgabe', true ),
			'weg' => 'vorhanden' !== get_post_meta( $w->ID, 'status', true ),
			'ort' => (string) get_post_meta( $w->ID, 'standort', true ),
			'ms'  => $l['ms'],
			'la'  => (float) $lat,
			'lo'  => (float) $lng,
		);
	}
	$lbl = array();
	foreach ( array( 'ms', 'rg' ) as $k ) {
		$f         = get_theme_file_path( 'assets/karte/labels_' . $k . '.json' );
		$lbl[ $k ] = file_exists( $f ) ? json_decode( (string) file_get_contents( $f ), true ) : array();
	}
	$d = array(
		'orte'  => $orte,
		'werke' => $werke,
		'lbl'   => $lbl,
		'gk'    => array( 'ms' => get_theme_file_uri( 'assets/karte/ms.svg' ), 'rg' => get_theme_file_uri( 'assets/karte/rg.svg' ) ),
	);
	return $d;
}

/**
 * Gibt eine Art Map aus.
 * $args: hoehe (px), skulpturen (bool, an), hervor (Ort-ID), filter (bool: hört auf Ereignis sw-karte-nur).
 */
function sw_karte( $args = array() ) {
	$args = wp_parse_args( $args, array( 'hoehe' => 680, 'skulpturen' => false, 'hervor' => 0, 'filter' => false, 'id' => 'karte', 'nur' => array() ) );
	wp_enqueue_style( 'sehenswert-karte', get_theme_file_uri( 'assets/css/karte.css' ), array( 'sehenswert' ), SEHENSWERT_VERSION );
	wp_enqueue_script( 'sehenswert-karte', get_theme_file_uri( 'assets/js/karte.js' ), array(), SEHENSWERT_VERSION, true );
	$opt = array( 'skulpturen' => (bool) $args['skulpturen'], 'hervor' => (int) $args['hervor'], 'filter' => (bool) $args['filter'], 'nur' => array_map( 'intval', (array) $args['nur'] ) );
	?>
	<div class="k4-karte" id="<?php echo esc_attr( $args['id'] ); ?>" style="height: <?php echo (int) $args['hoehe']; ?>px" data-sw-karte='<?php echo esc_attr( wp_json_encode( $opt ) ); ?>'>
		<div class="k4-kl">
			<span class="sw k4-titel"><?php echo sw_nob( 'Art Map' ); // phpcs:ignore ?></span>
			<div class="k4-chips">
				<button type="button" class="chip" aria-pressed="true" data-k-sicht="ms">Münster</button>
				<button type="button" class="chip" aria-pressed="false" data-k-sicht="rg">Region</button>
				<button type="button" class="chip" aria-pressed="false" data-k-skulp><span class="k4-raute"></span>Skulpturen</button>
				<button type="button" class="chip" aria-pressed="false" data-k-uw hidden><span class="k4-ich-l"></span>Unterwegs</button>
			</div>
			<span class="lbl k4-leg"><span><i class="k4-l-gelb"></i>Ausstellung läuft</span><span><i class="k4-l-ort"></i>Ort</span><span data-k-leg-s hidden><i class="k4-l-sk"></i>Skulptur</span></span>
		</div>
		<div class="k4-fl" data-k-fl>
			<div class="k4-rahmen"><div class="k4-box" data-k-box>
				<img class="k4-gk" data-k-gk alt="" aria-hidden="true" decoding="async">
				<div data-k-lbl></div>
				<div data-k-pkt></div>
				<div class="k4-vor" data-k-vor hidden></div>
				<span class="k4-mass" data-k-mass><span></span><i></i></span>
			</div></div>
		</div>
		<span class="k4-osm">Kartendaten © OpenStreetMap-Mitwirkende, Overture Maps</span>
		<div class="k4-zoom"><button type="button" aria-label="Hineinzoomen" data-k-rein>+</button><button type="button" aria-label="Herauszoomen" data-k-raus>−</button></div>
		<div class="k4-pan" data-k-pan hidden></div>
		<div class="k4-pan k4-uw" data-k-uwp hidden></div>
		<script type="application/json" data-k-daten><?php echo wp_json_encode( sw_karte_daten(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ); ?></script>
	</div>
	<?php
}
