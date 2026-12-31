<?php
/**
 * „In der Nähe“: Häuser nach Entfernung, vom Standort (nur im Browser) oder von einer gewählten Stadt aus.
 * Öffnungsstatus aus dem Freitext der Öffnungszeiten (inc/oeffnung.php), vorsichtig gelesen.
 */

defined( 'ABSPATH' ) || exit;

$ms    = array( 51.9625, 7.6256 ); // Prinzipalmarkt.
$jetzt = new DateTimeImmutable( 'now', wp_timezone() );
$lauf  = array();
foreach ( sw_laufende_ids() as $aid ) {
	$oid = (int) get_post_meta( $aid, 'ort', true );
	if ( $oid ) {
		$lz             = sw_laufzeit( $aid );
		$lauf[ $oid ][] = array( 't' => html_entity_decode( get_the_title( $aid ), ENT_QUOTES, 'UTF-8' ), 'u' => get_permalink( $aid ), 'r' => $lz['rest'] );
	}
}
$orte   = array();
$staedte = array();
foreach ( get_posts( array( 'post_type' => 'k4_ort', 'post_status' => 'publish', 'numberposts' => -1 ) ) as $p ) {
	$lat = (float) get_post_meta( $p->ID, 'lat', true );
	$lng = (float) get_post_meta( $p->ID, 'lng', true );
	if ( ! $lat || ! $lng ) {
		continue;
	}
	$o  = sw_ort( $p->ID );
	$st = sw_oeffnung_status( $o['zeiten'], $jetzt );
	$dx = ( $lng - $ms[1] ) * 111.32 * cos( deg2rad( ( $lat + $ms[0] ) / 2 ) );
	$dy = ( $lat - $ms[0] ) * 110.57;
	$orte[] = array(
		'id' => $p->ID,
		'n'  => $o['n'],
		't'  => $o['typ'],
		'st' => $o['stadt'],
		'u'  => $o['link'],
		'la' => $lat,
		'lo' => $lng,
		'k'  => $st['k'],
		's'  => $st['txt'],
		'z'  => $o['zeiten'],
		'a'  => array_slice( $lauf[ $p->ID ] ?? array(), 0, 2 ),
		'na' => count( $lauf[ $p->ID ] ?? array() ),
		'd'  => sqrt( $dx * $dx + $dy * $dy ),
	);
	if ( $o['stadt'] ) {
		$staedte[ $o['stadt'] ][] = array( $lat, $lng );
	}
}
usort( $orte, function ( $a, $b ) {
	return $a['d'] <=> $b['d'];
} );
// Städte mit mindestens drei Häusern als Ausgangspunkt (Mitte der Häuser), Münster fest.
$wahl = array( 'Münster' => $ms );
uasort( $staedte, function ( $a, $b ) {
	return count( $b ) <=> count( $a );
} );
foreach ( $staedte as $name => $pk ) {
	if ( 'Münster' === $name || count( $pk ) < 3 || count( $wahl ) >= 9 ) {
		continue;
	}
	$wahl[ $name ] = array( array_sum( array_column( $pk, 0 ) ) / count( $pk ), array_sum( array_column( $pk, 1 ) ) / count( $pk ) );
}
$n_offen = count( array_filter( $orte, function ( $o ) {
	return 'offen' === $o['k'];
} ) );
$km = function ( $d ) {
	return $d < 10 ? number_format_i18n( $d, 1 ) . ' km' : number_format_i18n( round( $d ) ) . ' km';
};

wp_enqueue_script( 'sehenswert-naehe', get_theme_file_uri( 'assets/js/naehe.js' ), array(), SEHENSWERT_VERSION, true );
get_header();
?>
<header class="wrap" style="padding-top: 88px; padding-bottom: 48px">
	<div class="in-kopf">
		<div>
			<p class="lbl grau" style="margin: 0 0 22px"><a class="grau" href="<?php echo esc_url( home_url( '/orte/' ) ); ?>">Orte</a> / In der Nähe</p>
			<h1 class="sw ein" style="margin: 0; font-size: clamp(48px, 6.4vw, 108px); line-height: .94"><?php echo sw_nob( 'In der Nähe' ); // phpcs:ignore ?></h1>
			<p class="ein2" style="margin: 30px 0 0; font-size: 21px; line-height: 1.5; max-width: 680px">Museen, Kunstvereine und Galerien nach Entfernung, mit dem, was dort gerade läuft. Von deinem Standort aus oder von einer Stadt, die du wählst.</p>
		</div>
		<div class="ein3" style="display: flex; flex-direction: column; gap: 10px; align-items: flex-start">
			<span class="num" style="font-size: 96px; line-height: .85; letter-spacing: -0.05em"><?php echo (int) $n_offen; ?></span>
			<span class="lbl"><?php echo 1 === $n_offen ? 'Haus jetzt geöffnet' : 'Häuser jetzt geöffnet'; ?></span>
			<span class="grau" style="font-size: 15px; margin-top: 8px">Stand <?php echo esc_html( wp_date( 'j. F Y, G.i' ) ); ?> Uhr</span>
		</div>
	</div>
</header>

<section class="wrap nh-steuer" data-sw-naehe='<?php echo esc_attr( wp_json_encode( array( 'start' => $ms, 'staedte' => $wahl ) ) ); ?>'>
	<div class="nh-reihe">
		<span class="lbl grau nh-l">Von</span>
		<div class="nh-chips">
			<button type="button" class="chip" data-nh-geo aria-pressed="false"><span class="nh-geo" aria-hidden="true"></span>Mein Standort</button>
			<?php foreach ( $wahl as $name => $pk ) : ?>
			<button type="button" class="chip" data-nh-stadt="<?php echo esc_attr( $name ); ?>" aria-pressed="<?php echo 'Münster' === $name ? 'true' : 'false'; ?>"><?php echo esc_html( $name ); ?></button>
			<?php endforeach; ?>
		</div>
	</div>
	<div class="nh-reihe">
		<span class="lbl grau nh-l">Umkreis</span>
		<div class="nh-chips">
			<?php foreach ( array( 5, 15, 30, 60, 0 ) as $r ) : ?>
			<button type="button" class="chip" data-nh-r="<?php echo (int) $r; ?>" aria-pressed="<?php echo 15 === $r ? 'true' : 'false'; ?>"><?php echo $r ? (int) $r . ' km' : 'Alle'; ?></button>
			<?php endforeach; ?>
			<span class="nh-trenn" aria-hidden="true"></span>
			<button type="button" class="chip" data-nh-offen aria-pressed="false"><i class="k4-dot offen" aria-hidden="true"></i>Jetzt geöffnet</button>
			<button type="button" class="chip" data-nh-lauf aria-pressed="false">Mit Ausstellung</button>
		</div>
	</div>
	<p class="nh-status" data-nh-status aria-live="polite"><?php echo esc_html( count( array_filter( $orte, function ( $o ) { return $o['d'] <= 15; } ) ) . ' Orte bis 15 km um Münster' ); ?></p>
	<p class="grau nh-hinweis" data-nh-hinweis hidden></p>
</section>

<section class="wrap" style="padding-bottom: 72px">
	<div class="nh-liste" data-nh-liste>
	<?php foreach ( $orte as $o ) : ?>
		<div class="nh-zeile" data-id="<?php echo (int) $o['id']; ?>" data-la="<?php echo esc_attr( $o['la'] ); ?>" data-lo="<?php echo esc_attr( $o['lo'] ); ?>" data-k="<?php echo esc_attr( $o['k'] ); ?>" data-na="<?php echo (int) $o['na']; ?>"<?php echo $o['d'] > 15 ? ' hidden' : ''; ?>>
			<span class="num nh-km" data-nh-km><?php echo esc_html( $km( $o['d'] ) ); ?></span>
			<a href="<?php echo esc_url( $o['u'] ); ?>" class="nh-name"><span class="t"><?php echo esc_html( $o['n'] ); ?></span><span class="lbl grau"><?php echo esc_html( trim( $o['t'] . ' · ' . $o['st'], ' ·' ) ); ?></span></a>
			<span class="nh-jetzt">
				<?php if ( $o['s'] ) : ?><span class="lbl nh-st nh-<?php echo esc_attr( $o['k'] ); ?>"><?php if ( 'offen' === $o['k'] ) : ?><i class="k4-dot offen" aria-hidden="true"></i><?php endif; ?><?php echo esc_html( $o['s'] ); ?></span><?php endif; ?>
				<?php foreach ( $o['a'] as $a ) : ?><a href="<?php echo esc_url( $a['u'] ); ?>" class="nh-a"><span class="t"><?php echo esc_html( $a['t'] ); ?></span><?php if ( $a['r'] ) : ?> <span class="grau"><?php echo esc_html( $a['r'] ); ?></span><?php endif; ?></a><?php endforeach; ?>
				<?php if ( $o['na'] > 2 ) : ?><a href="<?php echo esc_url( $o['u'] ); ?>" class="grau" style="font-size: 15px">und <?php echo (int) ( $o['na'] - 2 ); ?> weitere</a><?php endif; ?>
				<?php if ( ! $o['a'] ) : ?><span class="grau" style="font-size: 15px">Gerade keine Ausstellung eingetragen</span><?php endif; ?>
			</span>
			<span class="grau nh-zeit"><?php echo esc_html( $o['z'] ? $o['z'] : 'Öffnungszeiten beim Haus erfragen' ); ?></span>
		</div>
	<?php endforeach; ?>
	</div>
	<p class="grau" data-nh-leer hidden style="margin: 0; padding: 32px 0; border-top: 1px solid var(--ink); font-size: 20px">In diesem Umkreis ist nichts eingetragen. <button type="button" class="ps-link" data-nh-weiter style="background: none; border: 0; padding: 0; font: inherit; cursor: pointer; text-decoration: underline">Umkreis vergrößern</button></p>
	<p class="grau" style="margin: 28px 0 0; font-size: 15px; line-height: 1.5; max-width: 760px">„Jetzt geöffnet“ lesen wir aus den Öffnungszeiten der Häuser. Feiertage und Sonderzeiten können abweichen, im Zweifel lieber beim Haus nachsehen. Wenn du „Mein Standort“ wählst, bleibt dein Standort in diesem Browser und wird nicht an uns übertragen.</p>
</section>

<section style="border-top: 1px solid var(--ink); border-bottom: 1px solid var(--ink)"><?php sw_karte( array( 'hoehe' => 680, 'filter' => true, 'id' => 'art-map', 'nur' => array_map( function ( $o ) { return $o['id']; }, array_filter( $orte, function ( $o ) { return $o['d'] <= 15; } ) ) ) ); ?></section>

<div style="height: 128px"></div>
<?php
get_footer();
