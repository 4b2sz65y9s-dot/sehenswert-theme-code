<?php
/**
 * Kalender (nach Kalender.dc.html): alle kommenden Termine nach Tagen.
 * Erreichbar unter /kalender/ und /termine/. Tag- und Artfilter im Browser.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$termine = sw_termine( array(), 300 );
$tage    = array();
$typen   = array();
$heute   = sw_heute();
foreach ( $termine as $t ) {
	$beg = (string) get_post_meta( $t->ID, 'beginn', true );
	$d   = sw_dt( $beg );
	if ( ! $d ) {
		continue;
	}
	$tag = $d->format( 'Ymd' );
	if ( $tag < $heute ) {
		$tag = $heute; // läuft über mehrere Tage und hat schon begonnen
	}
	$typ           = sw_termin_typ( $t->ID );
	$typen[ $typ ] = ( $typen[ $typ ] ?? 0 ) + 1;
	$tage[ $tag ][] = array( 't' => $t, 'beg' => $beg, 'typ' => $typ );
}
ksort( $tage );
arsort( $typen );

// Leiste: die nächsten 14 Tage.
$leiste = array();
$start  = new DateTimeImmutable( 'today', wp_timezone() );
for ( $i = 0; $i < 14; $i++ ) {
	$leiste[] = $start->modify( '+' . $i . ' days' );
}

$alle_auss = sw_ausstellungen_aktuell( array(), 0 );
$laufend   = array();
$kommend   = array();
foreach ( $alle_auss as $aid ) {
	$lz = sw_laufzeit( $aid );
	if ( $lz['laeuft'] ) {
		$laufend[] = array( $aid, $lz );
	} else {
		$kommend[] = array( $aid, $lz );
	}
}
usort( $laufend, function ( $a, $b ) {
	return strcmp( $a[1]['bis'] ?: '99999999', $b[1]['bis'] ?: '99999999' );
} );
$laufend = array_slice( $laufend, 0, 6 );
$kommend = array_slice( $kommend, 0, 4 );

$tag_titel = function ( $ymd ) use ( $heute ) {
	$d = sw_dt( $ymd );
	$t = wp_date( 'l, j. F', $d->getTimestamp() ) . ( $d->format( 'Y' ) !== wp_date( 'Y' ) ? ' ' . $d->format( 'Y' ) : '' );
	if ( $ymd === $heute ) {
		$t = 'Heute, ' . $t;
	} elseif ( $ymd === wp_date( 'Ymd', strtotime( '+1 day' ) ) ) {
		$t = 'Morgen, ' . $t;
	}
	return $t;
};
?>
<?php $sw_kp = sw_kopf_an( 'kalender' ); ?>
<div data-sw-kalender>
<?php if ( $sw_kp ) { sw_kopf_kalender( $tage, $heute ); } ?>
<div class="wrap" style="padding-top: <?php echo $sw_kp ? 0 : 80; ?>px; padding-bottom: 152px">
	<?php if ( ! $sw_kp ) : ?>
	<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 32px">
		<div>
			<p class="lbl grau ein" style="margin: 0 0 20px">Münster · Münsterland · Osnabrück</p>
			<h1 class="sw h1m ein2" style="margin: 0; font-size: clamp(64px, 7.4vw, 124px); line-height: .9"><?php echo sw_nob( 'Kalender' ); // phpcs:ignore ?></h1>
			<p class="ein3" style="margin: 26px 0 0; max-width: 560px; font-size: 20px; line-height: 1.5">Eröffnungen, Führungen, Vorträge und Gespräche in Münster, im Münsterland und in Osnabrück.</p>
		</div>
	</div>
	<?php endif; ?>

	<div style="margin-top: <?php echo $sw_kp ? 0 : 64; ?>px">
		<div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 14px">
			<span class="lbl">Die nächsten Tage mit Terminen</span>
			<button type="button" class="lbl pf" data-sw-alle style="border: 0; background: none; cursor: pointer; padding: 0; color: var(--ink)">Alle kommenden Termine</button>
		</div>
		<div class="tagleiste" role="group" aria-label="Tag wählen">
			<?php foreach ( $leiste as $d ) :
				$ymd = $d->format( 'Ymd' );
				$anz = isset( $tage[ $ymd ] ) ? count( $tage[ $ymd ] ) : 0;
				?>
				<button type="button" class="tagk" aria-pressed="false" data-sw-tag="<?php echo esc_attr( $ymd ); ?>"<?php echo $anz ? '' : ' disabled'; ?>>
					<span class="lbl grau"><?php echo esc_html( wp_date( 'D', $d->getTimestamp() ) ); ?></span>
					<span class="num" style="font-size: 30px; line-height: 1; letter-spacing: -0.02em"><?php echo esc_html( $d->format( 'j' ) ); ?></span><span class="lbl grau" style="letter-spacing: .06em"><?php echo esc_html( sw_monate_kurz()[ (int) $d->format( 'n' ) - 1 ] ); ?></span>
					<span style="display: flex; gap: 3px; min-height: 6px"><?php for ( $p = 0; $p < min( 4, $anz ); $p++ ) : ?><span style="width: 6px; height: 6px; border-radius: 50%; background: currentColor"></span><?php endfor; ?></span>
				</button>
			<?php endforeach; ?>
		</div>
		<div role="group" aria-label="Art" style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 22px">
			<button type="button" class="chip" aria-pressed="true" data-sw-typ="">Alle</button>
			<?php foreach ( array_slice( $typen, 0, 8, true ) as $typ => $anz ) : ?>
				<button type="button" class="chip" aria-pressed="false" data-sw-typ="<?php echo esc_attr( $typ ); ?>"><?php echo esc_html( $typ ); ?> <span class="num grau" style="margin-left: 4px"><?php echo (int) $anz; ?></span></button>
			<?php endforeach; ?>
		</div>
	</div>

	<div class="kal-raster" style="display: grid; grid-template-columns: minmax(0, 1fr) 400px; gap: 112px; margin-top: 80px; align-items: start">
		<div>
			<?php foreach ( $tage as $ymd => $liste ) : ?>
				<section class="kal-tag" data-tag="<?php echo esc_attr( $ymd ); ?>" style="margin-bottom: 64px">
					<h2 style="margin: 0 0 18px; font-weight: 400; font-size: 40px; line-height: 1.05; letter-spacing: -0.02em; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: baseline; gap: 12px 16px"><?php echo esc_html( $tag_titel( $ymd ) ); ?><span class="lbl grau num" data-sw-n><?php echo count( $liste ); ?></span></h2>
					<?php foreach ( $liste as $e ) :
						$t   = $e['t'];
						$ort = sw_ort( get_post_meta( $t->ID, 'ort', true ) );
						$aid = (int) get_post_meta( $t->ID, 'ausstellung', true );
						$b   = $aid && 'publish' === get_post_status( $aid ) ? sw_ausst_bild( $aid, $ort ) : ( $ort ? $ort['bild'] : null );
						$z   = sw_uhrzeit( $e['beg'] );
						?>
						<article class="ev" data-typ="<?php echo esc_attr( $e['typ'] ); ?>">
							<span><span class="num" style="display: block; font-size: 24px; letter-spacing: -0.01em"><?php echo esc_html( $z ? str_replace( ' Uhr', '', $z ) : 'ganztägig' ); ?></span><span class="lbl grau" style="display: block; margin-top: 8px"><?php echo esc_html( $ort ? $ort['stadt'] : '' ); ?></span></span>
							<a href="<?php echo esc_url( get_permalink( $t ) ); ?>" class="bild" tabindex="-1" aria-hidden="true"><?php if ( $b ) : ?><img src="<?php echo esc_url( $b['url'] ); ?>" alt="" loading="lazy"><?php else : ?><span class="ersatz" style="padding: 14px"><span class="lbl"><?php echo esc_html( $e['typ'] ); ?></span></span><?php endif; ?></a>
							<a href="<?php echo esc_url( get_permalink( $t ) ); ?>" style="display: block"><span style="display: block; font-size: 30px; line-height: 1.08; letter-spacing: -0.015em"><span class="t"><?php echo esc_html( get_the_title( $t ) ); ?></span></span><span style="display: block; margin-top: 10px; font-size: 16px"><?php echo esc_html( $ort ? $ort['n'] : '' ); ?></span><span class="lbl grau" style="display: block; margin-top: 8px"><?php echo esc_html( $e['typ'] ); ?></span></a>
							<span style="display: flex; gap: 8px"><button type="button" class="merk" aria-label="Termin merken" aria-pressed="false" data-sw-merk-icon="e:<?php echo (int) $t->ID; ?>"><svg width="14" height="14" viewBox="0 0 14 14" aria-hidden="true"><path d="M3 1.5h8v11L7 9.6 3 12.5z" fill="none" stroke="currentColor" stroke-width="1.2"/></svg></button></span>
						</article>
					<?php endforeach; ?>
				</section>
			<?php endforeach; ?>
			<p class="grau" data-sw-leer <?php echo $tage ? 'hidden' : ''; ?> style="margin: 0; padding: 32px 0; border-top: 1px solid var(--linie); font-size: 20px">Für diese Auswahl gibt es gerade keine Termine.</p>
		</div>
		<aside style="position: sticky; top: 24px">
			<p class="lbl grau" style="margin: 0 0 14px">Ausstellungen</p>
			<h2 class="sw" style="margin: 0 0 22px; font-size: 40px; line-height: 1"><?php echo sw_nob( 'Gerade zu sehen' ); // phpcs:ignore ?></h2>
			<?php foreach ( $laufend as $a ) :
				$o = sw_ort( get_post_meta( $a[0], 'ort', true ) );
				?>
				<a href="<?php echo esc_url( get_permalink( $a[0] ) ); ?>" style="display: block; padding: 18px 0; border-top: 1px solid var(--linie)">
					<span style="display: block; font-size: 19px; line-height: 1.18"><span class="t"><?php echo esc_html( get_the_title( $a[0] ) ); ?></span></span><span class="grau" style="display: block; margin-top: 5px; font-size: 15px"><?php echo esc_html( $o ? $o['n'] : '' ); ?></span><span class="lauf-l" style="display: block"><span style="width: <?php echo (int) $a[1]['prozent']; ?>%"></span></span><span class="lbl grau num" style="display: flex; justify-content: space-between; margin-top: 8px"><span><?php echo esc_html( $a[1]['rest'] ); ?></span><span><?php echo esc_html( $a[1]['bis'] ? 'bis ' . sw_datum_kurz( $a[1]['bis'], false ) : '' ); ?></span></span>
				</a>
			<?php endforeach; ?>
			<a href="<?php echo esc_url( home_url( '/ausstellungen/' ) ); ?>" class="lbl pf" style="margin-top: 4px; padding-top: 18px; border-top: 1px solid var(--linie); display: flex">Alle Ausstellungen mit Bildern</a>
			<?php sw_platz( 'kalender' ); ?>
			<?php if ( $kommend ) : ?>
				<p class="lbl grau" style="margin: 36px 0 14px">Demnächst</p>
				<?php foreach ( $kommend as $a ) :
					$o = sw_ort( get_post_meta( $a[0], 'ort', true ) );
					?>
					<a href="<?php echo esc_url( get_permalink( $a[0] ) ); ?>" style="display: grid; grid-template-columns: 70px minmax(0, 1fr); gap: 14px; padding: 14px 0; border-top: 1px solid var(--linie)">
						<span class="lbl num" style="padding-top: 3px"><?php echo esc_html( sw_datum_kurz( $a[1]['von'], false ) ); ?></span><span><span style="display: block; font-size: 17px; line-height: 1.2"><span class="t"><?php echo esc_html( get_the_title( $a[0] ) ); ?></span></span><span class="grau" style="display: block; margin-top: 3px; font-size: 15px"><?php echo esc_html( $o ? $o['n'] : '' ); ?></span></span>
					</a>
				<?php endforeach; ?>
			<?php endif; ?>
		</aside>
	</div>
</div>
</div>
<?php
get_footer();
