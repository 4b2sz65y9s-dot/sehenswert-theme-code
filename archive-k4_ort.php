<?php
/**
 * Orte (nach Orte.dc.html): alle Orte von A bis Z mit Filtern.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$posten = get_posts( array( 'post_type' => 'k4_ort', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );

// Orte mit laufender Ausstellung.
$laufend = array();
foreach ( sw_laufende_ids() as $aid ) {
	$laufend[ (int) get_post_meta( $aid, 'ort', true ) ] = true;
}

$orte     = array();
$typen    = array();
$regionen = array();
foreach ( $posten as $p ) {
	$o   = sw_ort( $p->ID );
	$reg = wp_get_post_terms( $p->ID, 'k4_region', array( 'fields' => 'names' ) );
	$reg = ( ! is_wp_error( $reg ) && $reg ) ? $reg[0] : '';
	if ( 'Überregional' === $reg ) {
		$reg = 'Großstädte';
	}
	if ( $reg ) {
		$regionen[ $reg ] = true;
	}
	if ( $o['typ'] ) {
		$typen[ $o['typ'] ] = ( $typen[ $o['typ'] ] ?? 0 ) + 1;
	}
	$name = html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' );
	$b    = strtoupper( substr( remove_accents( $name ), 0, 1 ) );
	if ( ! preg_match( '/[A-Z]/', $b ) ) {
		$b = '#';
	}
	$orte[ $b ][] = array(
		'id'   => $p->ID,
		'name' => $name,
		'o'    => $o,
		'reg'  => $reg,
		'lauf' => isset( $laufend[ $p->ID ] ),
	);
}
ksort( $orte );
arsort( $typen );
$reg_reihe = array_values( array_intersect( array( 'Münster', 'Münsterland', 'Osnabrück', 'Großstädte' ), array_keys( $regionen ) ) );
$gesamt    = count( $posten );
?>
<div data-sw-orte>
<?php $sw_kp = sw_kopf_an( 'orte' ); if ( $sw_kp ) { sw_kopf_orte( $gesamt ); } ?>
<section class="wrap kopf-o" style="display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 520px); gap: 64px; align-items: end; padding-top: <?php echo $sw_kp ? 48 : 80; ?>px; padding-bottom: 56px">
	<div>
		<?php if ( ! $sw_kp ) : ?>
		<p class="lbl grau ein" style="margin: 0 0 20px">Münster · Münsterland · Osnabrück · <span class="num"><?php echo (int) $gesamt; ?></span> Orte</p>
		<h1 class="sw h1m ein2" style="margin: 0; font-size: clamp(64px, 7.4vw, 124px); line-height: .9"><?php echo sw_nob( 'Orte' ); // phpcs:ignore ?></h1>
		<?php endif; ?>
		<p class="ein3" style="margin: <?php echo $sw_kp ? 0 : 26; ?>px 0 0; max-width: 560px; font-size: 20px; line-height: 1.5">Museen, Galerien, Projekträume und Kunstvereine in Münster, im Münsterland und in Osnabrück.</p>
	</div>
	<div class="ein3">
		<label><span class="lbl grau" style="display: block; margin-bottom: 6px">Ort suchen</span><input class="feld" type="search" data-sw-q placeholder="Name, Stadt oder Art, zum Beispiel Galerie"></label>
	</div>
</section>
<div class="wrap" style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 16px; padding-bottom: 28px">
	<div role="group" aria-label="Art des Ortes" style="display: flex; flex-wrap: wrap; gap: 8px">
		<button type="button" class="chip" aria-pressed="true" data-sw-typ="">Alle</button>
		<?php foreach ( array_slice( $typen, 0, 7, true ) as $t => $n ) : ?>
			<button type="button" class="chip" aria-pressed="false" data-sw-typ="<?php echo esc_attr( $t ); ?>"><?php echo esc_html( $t ); ?></button>
		<?php endforeach; ?>
	</div>
	<span style="display: flex; flex-wrap: wrap; gap: 8px">
		<?php foreach ( $reg_reihe as $r ) : ?>
			<button type="button" class="chip" aria-pressed="false" data-sw-region="<?php echo esc_attr( $r ); ?>"><?php echo esc_html( $r ); ?></button>
		<?php endforeach; ?>
		<button type="button" class="chip" aria-pressed="false" data-sw-lauf><span class="punkt"></span>Ausstellung läuft</button>
	</span>
</div>
<div class="wrap lbl grau" style="padding-bottom: 14px; display: flex; justify-content: space-between; gap: 16px"><span aria-live="polite">Karte und Liste zeigen <span class="num" style="color: var(--ink)" data-sw-anz><?php echo (int) $gesamt; ?></span> von <span class="num"><?php echo (int) $gesamt; ?></span> Orten<span data-sw-reset hidden> · <button type="button" style="all: unset; cursor: pointer; color: var(--ink); text-decoration: underline; text-underline-offset: 3px">Filter zurücksetzen</button></span></span><a href="#liste" style="color: var(--ink)">Zur Liste ↓</a></div>

<?php if ( ! $sw_kp ) : ?>
<section id="karte" style="border-top: 1px solid var(--ink); border-bottom: 1px solid var(--ink)">
	<?php sw_karte( array( 'hoehe' => 760, 'filter' => true, 'id' => 'art-map' ) ); ?>
</section>
<?php endif; ?>

<section id="liste" class="wrap" style="padding-top: <?php echo $sw_kp ? 56 : 128; ?>px; padding-bottom: 152px">
	<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: baseline; gap: 12px 16px; margin-bottom: 36px">
		<h2 class="sw" style="margin: 0; font-size: 68px; line-height: 1"><?php echo sw_nob( 'Von A bis Z' ); // phpcs:ignore ?></h2>
	</div>
	<?php foreach ( $orte as $b => $liste ) : ?>
		<div class="gruppe">
			<span class="sw" style="font-size: 72px; line-height: .8"><?php echo sw_nob( $b ); // phpcs:ignore ?></span>
			<div class="orte3">
				<?php foreach ( $liste as $e ) :
					$o    = $e['o'];
					$such = strtolower( remove_accents( $e['name'] . ' ' . $o['stadt'] . ' ' . $o['typ'] ) );
					?>
					<a href="<?php echo esc_url( get_permalink( $e['id'] ) ); ?>" class="ortz" data-id="<?php echo (int) $e['id']; ?>" data-typ="<?php echo esc_attr( $o['typ'] ); ?>" data-region="<?php echo esc_attr( $e['reg'] ); ?>" data-lauf="<?php echo $e['lauf'] ? '1' : '0'; ?>" data-such="<?php echo esc_attr( $such ); ?>">
						<span style="font-size: 21px; line-height: 1.2"><span class="t"><?php echo esc_html( $e['name'] ); ?></span><span class="grau" style="display: block; font-size: 15px; margin-top: 3px"><?php echo esc_html( $o['stadt'] ); ?></span></span>
						<span class="lbl grau" style="flex: none; display: inline-flex; align-items: center; gap: 8px; text-align: right"><?php echo esc_html( $o['typ'] ); ?><span class="punkt" style="visibility: <?php echo $e['lauf'] ? 'visible' : 'hidden'; ?>"></span></span>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endforeach; ?>
	<p class="grau" data-sw-leer hidden style="margin: 0; padding: 32px 0; border-top: 1px solid var(--ink); font-size: 20px">Kein Ort passt zu dieser Auswahl.</p>
	<p class="grau" style="margin: 24px 0 0; font-size: 14px">Gelber Punkt: Hier läuft gerade eine Ausstellung.</p>
</section>
</div>
<?php
get_footer();
