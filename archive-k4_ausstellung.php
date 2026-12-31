<?php
/**
 * Übersicht Ausstellungen (nach Ausstellungen.dc.html).
 * Alle laufenden und kommenden Ausstellungen; Filter, Suche und Sortierung im Browser.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$heute  = sw_heute();
$in14   = wp_date( 'Ymd', strtotime( '+14 days' ) );
$ids    = sw_ausstellungen_aktuell( array(), 0 );
$karten = array();
$n      = array( 'laufend' => 0, 'bald' => 0, 'kommt' => 0 );
$regionen = array();

foreach ( $ids as $aid ) {
	$lz  = sw_laufzeit( $aid );
	$ort = sw_ort( get_post_meta( $aid, 'ort', true ) );
	$reg = wp_get_post_terms( $aid, 'k4_region', array( 'fields' => 'names' ) );
	if ( ( is_wp_error( $reg ) || ! $reg ) && $ort ) {
		$reg = wp_get_post_terms( $ort['id'], 'k4_region', array( 'fields' => 'names' ) );
	}
	$reg = ( ! is_wp_error( $reg ) && $reg ) ? $reg[0] : '';
	if ( 'Überregional' === $reg ) {
		$reg = 'Großstädte';
	}
	if ( $reg ) {
		$regionen[ $reg ] = true;
	}
	$bald = $lz['laeuft'] && $lz['bis'] && $lz['bis'] <= $in14;
	$zeit = $lz['kommt'] ? 'kommt' : 'laufend';
	$n[ $zeit ]++;
	if ( $bald ) {
		$n['bald']++;
	}
	$kue = sw_kuenstler( $aid );
	$gat = sw_kunst_von( $aid, 'k4_gattung' );
	$epo = sw_kunst_von( $aid, 'k4_epoche' );
	$karten[] = array(
		'gat'    => $gat,
		'epo'    => $epo,
		'id'     => $aid,
		'titel'  => get_the_title( $aid ),
		'link'   => get_permalink( $aid ),
		'lz'     => $lz,
		'ort'    => $ort,
		'bild'   => sw_ausst_bild( $aid, $ort ),
		'kue'    => wp_strip_all_tags( sw_kuenstler_html( $kue, 4 ) ),
		'region' => $reg,
		'zeit'   => $zeit,
		'bald'   => $bald,
		'such'   => mb_strtolower( get_the_title( $aid ) . ' ' . implode( ' ', wp_list_pluck( $kue, 'n' ) ) . ' ' . ( $ort ? $ort['n'] . ' ' . $ort['stadt'] : '' ) ),
	);
}
// Standard: was zuerst endet, steht vorn (laufende vor kommenden).
usort( $karten, function ( $a, $b ) {
	if ( $a['zeit'] !== $b['zeit'] ) {
		return 'laufend' === $a['zeit'] ? -1 : 1;
	}
	return 'laufend' === $a['zeit'] ? strcmp( $a['lz']['bis'] ?: '99999999', $b['lz']['bis'] ?: '99999999' ) : strcmp( $a['lz']['von'], $b['lz']['von'] );
} );
$kunst = sw_kunst_listen();
$kn    = array( 'k4_gattung' => array(), 'k4_epoche' => array() );
foreach ( $karten as $k ) {
	foreach ( $k['gat'] as $g ) {
		$kn['k4_gattung'][ $g ] = ( $kn['k4_gattung'][ $g ] ?? 0 ) + 1;
	}
	foreach ( $k['epo'] as $e ) {
		$kn['k4_epoche'][ $e ] = ( $kn['k4_epoche'][ $e ] ?? 0 ) + 1;
	}
}
$reg_reihe = array_values( array_intersect( array( 'Münster', 'Münsterland', 'Osnabrück', 'Großstädte' ), array_keys( $regionen ) ) );
foreach ( array_keys( $regionen ) as $r ) {
	if ( ! in_array( $r, $reg_reihe, true ) ) {
		$reg_reihe[] = $r;
	}
}
?>
<div data-sw-ausst>
	<?php $sw_kp = sw_kopf_an( 'ausstellungen' ) && sw_kopf_ausstellungen( $karten, $n ); ?>
	<section class="wrap as-kopf" style="display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 520px); gap: 64px; align-items: end; padding-top: <?php echo $sw_kp ? 40 : 80; ?>px; padding-bottom: 56px">
		<div>
			<?php if ( ! $sw_kp ) : ?>
			<p class="lbl grau ein" style="margin: 0 0 20px">Kunst in Münster, Münsterland und Osnabrück · <span class="num"><?php echo (int) $n['laufend']; ?></span> laufen gerade · <span class="num"><?php echo (int) $n['bald']; ?></span> enden in den nächsten zwei Wochen · <span class="num"><?php echo (int) $n['kommt']; ?></span> kommen noch</p>
			<h1 class="sw h1m ein2" style="margin: 0; font-size: clamp(64px, 7.4vw, 124px); line-height: .9"><?php echo sw_nob( 'Ausstellungen' ); // phpcs:ignore ?></h1>
			<?php endif; ?>
			<p class="ein3" style="margin: <?php echo $sw_kp ? 0 : 26; ?>px 0 0; max-width: 600px; font-size: 20px; line-height: 1.5">Was gerade in Münster, im Münsterland und in Osnabrück zu sehen ist, dazu die großen Schauen, für die sich eine Bahnfahrt lohnt.</p>
		</div>
		<div class="ein3">
			<label><span class="lbl grau" style="display: block; margin-bottom: 6px">Ausstellung suchen</span><input class="feld" type="search" data-sw-q placeholder="Titel, Künstlerin, Haus oder Stadt"></label>
		</div>
	</section>

	<div class="wrap" style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 16px; padding-bottom: 28px">
		<div role="group" aria-label="Zeitraum" style="display: flex; flex-wrap: wrap; gap: 8px">
			<button type="button" class="chip" aria-pressed="true" data-sw-zeit="alle">Alle <span class="num grau" style="margin-left: 4px"><?php echo count( $karten ); ?></span></button>
			<button type="button" class="chip" aria-pressed="false" data-sw-zeit="laufend">Jetzt <span class="num grau" style="margin-left: 4px"><?php echo (int) $n['laufend']; ?></span></button>
			<button type="button" class="chip" aria-pressed="false" data-sw-zeit="bald">Endet bald <span class="num grau" style="margin-left: 4px"><?php echo (int) $n['bald']; ?></span></button>
			<button type="button" class="chip" aria-pressed="false" data-sw-zeit="kommt">Demnächst <span class="num grau" style="margin-left: 4px"><?php echo (int) $n['kommt']; ?></span></button>
		</div>
		<div role="group" aria-label="Region" style="display: flex; flex-wrap: wrap; gap: 8px">
			<button type="button" class="chip" aria-pressed="true" data-sw-region="">Überall</button>
			<?php foreach ( $reg_reihe as $r ) : ?>
				<button type="button" class="chip" aria-pressed="false" data-sw-region="<?php echo esc_attr( $r ); ?>" data-slug="<?php echo esc_attr( sanitize_title( $r ) ); ?>"><?php echo esc_html( $r ); ?></button>
			<?php endforeach; ?>
		</div>
	</div>

	<?php if ( $kn['k4_gattung'] || $kn['k4_epoche'] ) : ?>
	<div class="wrap as-art" style="display: grid; grid-template-columns: 110px minmax(0, 1fr); gap: 10px 16px; align-items: baseline; padding-bottom: 28px">
		<span class="lbl grau">Gattung</span>
		<div role="group" aria-label="Gattung" style="display: flex; flex-wrap: wrap; gap: 8px">
			<?php foreach ( $kunst['k4_gattung'] as $slug => $name ) : if ( empty( $kn['k4_gattung'][ $slug ] ) ) { continue; } ?>
			<button type="button" class="chip" aria-pressed="false" data-sw-gat="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $name ); ?> <span class="num grau" style="margin-left: 4px"><?php echo (int) $kn['k4_gattung'][ $slug ]; ?></span></button>
			<?php endforeach; ?>
		</div>
		<span class="lbl grau">Epoche</span>
		<div role="group" aria-label="Epoche" style="display: flex; flex-wrap: wrap; gap: 8px">
			<?php foreach ( $kunst['k4_epoche'] as $slug => $name ) : if ( empty( $kn['k4_epoche'][ $slug ] ) ) { continue; } ?>
			<button type="button" class="chip" aria-pressed="false" data-sw-epo="<?php echo esc_attr( $slug ); ?>" title="<?php echo esc_attr( sw_epoche_zeit( $slug ) ); ?>"><?php echo esc_html( $name ); ?> <span class="num grau" style="margin-left: 4px"><?php echo (int) $kn['k4_epoche'][ $slug ]; ?></span></button>
			<?php endforeach; ?>
		</div>
	</div>
	<?php endif; ?>

	<div class="wrap lbl grau" style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 16px; padding-bottom: 14px; border-bottom: 1px solid var(--ink); margin-bottom: 56px">
		<span aria-live="polite"><span class="num" style="color: var(--ink)" data-sw-anzahl><?php echo count( $karten ); ?></span> Ausstellungen <button type="button" data-sw-reset hidden style="all: unset; cursor: pointer; color: var(--ink); text-decoration: underline; text-underline-offset: 3px">· Filter zurücksetzen</button></span>
		<span class="as-sort" role="group" aria-label="Sortierung">Sortieren:
			<button type="button" aria-pressed="true" data-sw-sort="ende">Endet zuerst</button>
			<button type="button" aria-pressed="false" data-sw-sort="beginn">Neu eröffnet</button>
			<button type="button" aria-pressed="false" data-sw-sort="titel">A–Z</button>
		</span>
	</div>

	<section class="wrap" style="padding-bottom: 136px">
		<div class="as-raster" data-sw-raster>
			<?php foreach ( $karten as $i => $k ) :
				$lz = $k['lz'];
				?>
				<a href="<?php echo esc_url( $k['link'] ); ?>" class="as-karte" data-zeit="<?php echo esc_attr( $k['zeit'] ); ?>" data-bald="<?php echo $k['bald'] ? '1' : ''; ?>" data-region="<?php echo esc_attr( $k['region'] ); ?>" data-gat="<?php echo esc_attr( implode( ' ', $k['gat'] ) ); ?>" data-epo="<?php echo esc_attr( implode( ' ', $k['epo'] ) ); ?>" data-such="<?php echo esc_attr( $k['such'] ); ?>" data-ende="<?php echo esc_attr( $lz['bis'] ?: '99999999' ); ?>" data-beginn="<?php echo esc_attr( $lz['von'] ); ?>" data-titel="<?php echo esc_attr( mb_strtolower( $k['titel'] ) ); ?>" data-reihe="<?php echo (int) $i; ?>">
					<span class="bild"><?php if ( $k['bild'] ) : ?><img src="<?php echo esc_url( $k['bild']['url'] ); ?>" alt="" loading="lazy"><?php else : ?><span class="ersatz"><span class="lbl"><?php echo esc_html( $k['ort'] ? $k['ort']['stadt'] : '' ); ?></span><span class="sw" style="align-self: flex-end"><?php echo sw_nob( mb_strtoupper( mb_substr( $k['ort'] && $k['ort']['stadt'] ? $k['ort']['stadt'] : $k['titel'], 0, 1 ) ) ); // phpcs:ignore ?></span></span><?php endif; ?></span>
					<?php if ( $k['bild'] && $k['bild']['nachweis'] ) : ?><span class="grau" style="font-size: 13px; line-height: 1.35"><?php echo esc_html( $k['bild']['nachweis'] ); ?></span><?php endif; ?>
					<span class="lbl grau" style="display: flex; justify-content: space-between; align-items: center; gap: 12px"><span><?php echo esc_html( ( $k['ort'] ? $k['ort']['stadt'] : '' ) . ( $k['gat'] && isset( $kunst['k4_gattung'][ $k['gat'][0] ] ) ? ' · ' . $kunst['k4_gattung'][ $k['gat'][0] ] : '' ) ); ?></span><span class="as-rest<?php echo $k['bald'] ? ' bald' : ''; ?>"><?php echo esc_html( $lz['rest'] ); ?></span></span>
					<span style="font-size: 26px; line-height: 1.1; letter-spacing: -0.015em"><span class="t"><?php echo esc_html( $k['titel'] ); ?></span></span>
					<?php if ( $k['kue'] ) : ?><span class="grau" style="font-size: 15px; line-height: 1.4"><?php echo esc_html( $k['kue'] ); ?></span><?php endif; ?>
					<span style="font-size: 15px"><?php echo esc_html( $k['ort'] ? $k['ort']['n'] : '' ); ?></span>
					<span class="as-linie" style="margin-top: 4px"><span style="width: <?php echo (int) $lz['prozent']; ?>%"></span></span>
					<span class="lbl grau num"><?php echo esc_html( $lz['zeitraum'] ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
		<p class="grau" data-sw-leer hidden style="margin: 0; padding: 32px 0; border-top: 1px solid var(--ink); font-size: 20px">Keine Ausstellung passt zu dieser Auswahl.</p>
		<p class="grau" style="margin: 56px 0 0; font-size: 14px">Gelb markiert: endet in den nächsten zwei Wochen.</p>
	</section>
</div>
<?php
get_footer();
