<?php
/**
 * Einstiegsseite je Stadt und Art (siehe inc/einstieg.php).
 */

defined( 'ABSPATH' ) || exit;

$alle = sw_einstiege();
$key  = get_query_var( 'sw_einstieg' );
$s    = $alle[ $key ];
$ids  = array();
if ( 'a' === $s['art'] ) {
	$liste = array();
	foreach ( sw_laufende_ids() as $a ) {
		$oid = (int) get_post_meta( $a, 'ort', true );
		if ( $oid && sw_einstieg_passt( $s, $oid ) ) {
			$liste[] = $a;
			$ids[]   = $oid;
		}
	}
	usort( $liste, function ( $x, $y ) {
		return strcmp( (string) get_post_meta( $x, 'ende', true ) ?: '99999999', (string) get_post_meta( $y, 'ende', true ) ?: '99999999' );
	} );
	$zahl_txt = 1 === count( $liste ) ? 'Ausstellung läuft gerade' : 'Ausstellungen laufen gerade';
} else {
	$liste = array();
	foreach ( get_posts( array( 'post_type' => 'k4_ort', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids' ) ) as $o ) {
		if ( sw_einstieg_passt( $s, $o ) ) {
			$liste[] = $o;
		}
	}
	$ids      = $liste;
	$zahl_txt = in_array( 'Galerie', $s['typen'], true ) ? 'Galerien' : 'Häuser';
}
$ids = array_values( array_unique( $ids ) );

get_header();
?>
<header class="wrap" style="padding-top: 88px; padding-bottom: 64px">
	<div class="in-kopf">
		<div>
			<p class="lbl grau" style="margin: 0 0 22px"><a class="grau" href="<?php echo esc_url( home_url( 'a' === $s['art'] ? '/ausstellungen/' : '/orte/' ) ); ?>"><?php echo 'a' === $s['art'] ? 'Ausstellungen' : 'Orte'; ?></a> / <?php echo esc_html( $s['stadt'] ?? $s['region'] ); ?></p>
			<h1 class="sw ein" style="margin: 0; font-size: clamp(48px, 6.4vw, 108px); line-height: .94"><?php echo sw_nob( $s['name'] ); // phpcs:ignore ?></h1>
			<p class="ein2" style="margin: 30px 0 0; font-size: 21px; line-height: 1.5; max-width: 680px"><?php echo esc_html( $s['intro'] ); ?></p>
		</div>
		<div class="ein3" style="display: flex; flex-direction: column; gap: 10px; align-items: flex-start">
			<span class="num" style="font-size: 96px; line-height: .85; letter-spacing: -0.05em"><?php echo (int) count( $liste ); ?></span>
			<span class="lbl"><?php echo esc_html( $zahl_txt ); ?></span>
			<span class="grau" style="font-size: 15px; margin-top: 8px">Stand <?php echo esc_html( wp_date( 'j. F Y' ) ); ?></span>
		</div>
	</div>
</header>

<section class="wrap" style="padding-bottom: 96px">
<?php if ( ! $liste ) : ?>
	<p class="grau" style="margin: 0; padding: 32px 0; border-top: 1px solid var(--ink); font-size: 20px"><?php echo 'a' === $s['art'] ? 'Gerade ist hier keine Ausstellung eingetragen.' : 'Hier ist noch kein Haus eingetragen.'; ?></p>
<?php elseif ( 'a' === $s['art'] ) : ?>
	<div class="as-raster">
	<?php foreach ( $liste as $a ) :
		$ort = sw_ort( get_post_meta( $a, 'ort', true ) );
		$lz  = sw_laufzeit( $a );
		$b   = sw_ausst_bild( $a, $ort );
		?>
		<a href="<?php echo esc_url( get_permalink( $a ) ); ?>" class="as-karte">
			<span class="bild"><?php if ( $b ) : ?><img src="<?php echo esc_url( $b['url'] ); ?>" alt="" loading="lazy"><?php else : ?><span class="ersatz"><span class="lbl"><?php echo esc_html( $ort['stadt'] ); ?></span><span class="sw" style="align-self: flex-end"><?php echo sw_nob( mb_strtoupper( mb_substr( $ort['n'], 0, 1 ) ) ); // phpcs:ignore ?></span></span><?php endif; ?></span>
			<?php if ( $b && $b['nachweis'] ) : ?><span class="grau" style="font-size: 13px; line-height: 1.35"><?php echo esc_html( $b['nachweis'] ); ?></span><?php endif; ?>
			<span class="lbl grau" style="display: flex; justify-content: space-between; gap: 12px"><span><?php echo esc_html( $ort['n'] ); ?></span><span class="as-rest"><?php echo esc_html( $lz['rest'] ); ?></span></span>
			<span style="font-size: 26px; line-height: 1.1; letter-spacing: -0.015em"><span class="t"><?php echo esc_html( get_the_title( $a ) ); ?></span></span>
			<span class="lbl grau num"><?php echo esc_html( $lz['zeitraum'] ); ?></span>
		</a>
	<?php endforeach; ?>
	</div>
<?php else : ?>
	<div style="border-top: 1px solid var(--ink)">
	<?php foreach ( $liste as $oid ) :
		$o  = sw_ort( $oid );
		$lf = array_values( array_filter( sw_ausstellungen_aktuell( array( $oid ), 0 ), function ( $a ) {
			return sw_laufzeit( $a )['laeuft'];
		} ) );
		?>
		<div class="es-zeile">
			<a href="<?php echo esc_url( $o['link'] ); ?>" style="font-size: 23px; line-height: 1.15; letter-spacing: -0.01em"><span class="t"><?php echo esc_html( $o['n'] ); ?></span><span class="lbl grau" style="display: block; margin-top: 8px"><?php echo esc_html( $o['typ'] . ' · ' . $o['stadt'] ); ?></span></a>
			<span style="font-size: 15px; line-height: 1.45"><?php echo $lf ? esc_html( 'Jetzt: ' . implode( ' · ', array_map( 'get_the_title', array_slice( $lf, 0, 2 ) ) ) ) : '<span class="grau">Gerade keine Ausstellung eingetragen</span>'; // phpcs:ignore ?></span>
			<span class="grau" style="font-size: 15px; line-height: 1.45"><?php echo esc_html( $o['zeiten'] ? $o['zeiten'] : 'Öffnungszeiten beim Haus erfragen' ); ?></span>
		</div>
	<?php endforeach; ?>
	</div>
<?php endif; ?>
</section>

<?php if ( $ids ) : ?>
<section style="border-top: 1px solid var(--ink); border-bottom: 1px solid var(--ink)"><?php sw_karte( array( 'hoehe' => 680, 'nur' => $ids ) ); ?></section>
<?php endif; ?>

<section class="wrap" style="padding-top: 96px; padding-bottom: 128px">
	<p class="lbl grau" style="margin: 0 0 18px">Weitere Übersichten</p>
	<nav class="es-weiter" aria-label="Weitere Übersichten">
		<?php foreach ( $alle as $k => $w ) : if ( $k === $key ) { continue; } ?>
		<a href="<?php echo esc_url( home_url( $w['pfad'] ) ); ?>"><span><?php echo esc_html( $w['name'] ); ?></span><span aria-hidden="true">→</span></a>
		<?php endforeach; ?>
	</nav>
</section>
<?php
get_footer();
