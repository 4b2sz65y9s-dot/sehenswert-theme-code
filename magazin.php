<?php
/**
 * Magazin (nach Magazin.dc.html), erreichbar unter /magazin/.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$posten = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1 ) );
$texte  = array_map( 'sw_text', $posten );
$rub    = array();
$orte   = array();
foreach ( $texte as $t ) {
	$rub[ $t['rubrik'] ] = ( $rub[ $t['rubrik'] ] ?? 0 ) + 1;
	if ( $t['ort'] ) {
		$orte[ $t['ort']['id'] ] = true;
	}
}
arsort( $rub );
$stimmen_n = count( get_posts( array( 'post_type' => 'k4_lektuere', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => 'bereich', 'meta_value' => 'presseschau' ) ) );

// Aufmacher: hervorgehobener Text, sonst der neueste.
$auf = null;
foreach ( $texte as $i => $t ) {
	if ( get_post_meta( $t['id'], 'k4_feature', true ) || is_sticky( $t['id'] ) ) {
		$auf = $t;
		unset( $texte[ $i ] );
		break;
	}
}
if ( ! $auf && $texte ) {
	$auf = array_shift( $texte );
}
$texte = array_values( $texte );
$alle  = $auf ? array_merge( array( $auf ), $texte ) : array();
?>
<div data-sw-magazin class="neg">
<section class="wrap mg-kopf" style="display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 48px; align-items: end; padding-top: 72px; padding-bottom: 56px">
	<div>
		<p class="lbl grau ein" style="margin: 0 0 22px">Kritik, Empfehlungen und Rundgänge zur Kunst in Münster, im Münsterland und in Osnabrück</p>
		<h1 class="sw mg-h1 ein2" style="margin: 0; font-weight: 400; font-size: clamp(72px, 9vw, 152px); line-height: .9"><?php echo sw_nob( 'Magazin' ); // phpcs:ignore ?></h1>
		<p class="ein3" style="margin: 32px 0 0; max-width: 620px; font-size: 20px; line-height: 1.5">Kritiken, Empfehlungen, Rundgänge und der Kritikenspiegel. Texte zu Ausstellungen in Münster, im Münsterland und dort, wo sich der Ausflug lohnt.</p>
	</div>
	<?php if ( $alle ) : ?>
	<dl class="ein3 num" style="display: grid; grid-template-columns: repeat(3, auto); gap: 8px 40px; margin: 0; text-align: right">
		<dt class="lbl grau" style="grid-row: 1">Texte</dt><dd style="margin: 0; grid-row: 2; font-size: 44px; line-height: 1; letter-spacing: -0.03em"><?php echo count( $alle ); ?></dd>
		<dt class="lbl grau" style="grid-row: 1">Häuser</dt><dd style="margin: 0; grid-row: 2; font-size: 44px; line-height: 1; letter-spacing: -0.03em"><?php echo count( $orte ); ?></dd>
		<dt class="lbl grau" style="grid-row: 1">Stimmen gelesen</dt><dd style="margin: 0; grid-row: 2; font-size: 44px; line-height: 1; letter-spacing: -0.03em"><?php echo (int) $stimmen_n; ?></dd>
	</dl>
	<?php endif; ?>
</section>

<?php if ( ! $alle ) : ?>
<section class="wrap" style="padding-bottom: 152px">
	<p style="margin: 0; padding: 48px 0; border-top: 1px solid var(--ink); font-size: 22px; line-height: 1.45; max-width: 760px">Die ersten Texte erscheinen in Kürze. Bis dahin: <a href="<?php echo esc_url( home_url( '/ausstellungen/' ) ); ?>" class="ps-link">alle laufenden Ausstellungen</a> und der <a href="<?php echo esc_url( home_url( '/kalender/' ) ); ?>" class="ps-link">Kalender</a>.</p>
</section>
<?php else : ?>
<section class="wrap" style="padding-bottom: 128px">
	<a href="<?php echo esc_url( $auf['url'] ); ?>" class="mg-auf" style="padding-top: 40px">
		<span><span class="bild" style="aspect-ratio: 16 / 11"><?php if ( $auf['bild'] ) : ?><img src="<?php echo esc_url( $auf['bild']['url'] ); ?>" alt="" style="object-position: 50% 30%"><?php else : echo sw_ersatz( $auf['titel'], $auf['rubrik'] ); endif; // phpcs:ignore ?></span><span class="grau" style="display: block; margin-top: 12px; font-size: 14px"><?php echo esc_html( $auf['bild']['nachweis'] ?? '' ); ?></span></span>
		<span style="display: flex; flex-direction: column; gap: 20px; padding-bottom: 36px">
			<span class="lbl" style="display: flex; gap: 14px; align-items: center"><span style="background: var(--gelb); padding: 5px 9px"><?php echo esc_html( $auf['rubrik'] ); ?></span><span class="grau num"><?php echo esc_html( $auf['datum'] ); ?></span></span>
			<span style="font-size: clamp(40px, 4vw, 68px); line-height: .98; letter-spacing: -0.03em"><span class="t"><?php echo esc_html( $auf['titel'] ); ?></span></span>
			<span class="lbl grau"><?php echo esc_html( $auf['wo'] ); ?></span>
			<span style="font-size: 19px; line-height: 1.5; max-width: 480px"><?php echo esc_html( $auf['teaser'] ); ?></span>
			<span style="display: flex; align-items: center; gap: 22px; margin-top: 10px"><span class="kn voll">Weiterlesen</span><span class="lbl grau"><?php echo esc_html( $auf['lesezeit'] ); ?> Lesezeit</span></span>
		</span>
	</a>
</section>

<?php if ( $texte ) : ?>
<section class="wrap" style="padding-bottom: 136px">
	<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 24px; margin-bottom: 44px">
		<h2 class="sw" style="margin: 0; font-weight: 400; font-size: 52px; line-height: 1"><?php echo sw_nob( 'Weitere Texte' ); // phpcs:ignore ?></h2>
		<div role="group" aria-label="Rubrik" style="display: flex; flex-wrap: wrap; gap: 8px">
			<button type="button" class="chip" aria-pressed="true" data-sw-rub="">Alle</button>
			<?php foreach ( $rub as $r => $n ) : ?><button type="button" class="chip" aria-pressed="false" data-sw-rub="<?php echo esc_attr( $r ); ?>"><?php echo esc_html( $r ); ?> <span class="num" style="opacity: .55"><?php echo (int) $n; ?></span></button><?php endforeach; ?>
		</div>
	</div>
	<div class="mg-raster">
		<?php foreach ( $texte as $b ) : ?>
			<a href="<?php echo esc_url( $b['url'] ); ?>" data-rub="<?php echo esc_attr( $b['rubrik'] ); ?>" style="display: flex; flex-direction: column; gap: 14px">
				<span class="bild" style="aspect-ratio: 4 / 5"><?php if ( $b['bild'] ) : ?><img src="<?php echo esc_url( $b['bild']['url'] ); ?>" alt="" loading="lazy"><?php else : echo sw_ersatz( $b['titel'], $b['rubrik'] ); endif; // phpcs:ignore ?></span>
				<span class="grau" style="font-size: 14px; margin-top: -4px"><?php echo esc_html( $b['bild']['nachweis'] ?? '' ); ?></span>
				<span class="lbl grau" style="margin-top: 2px"><?php echo esc_html( $b['rubrik'] ); ?> · <span class="num"><?php echo esc_html( $b['datum'] ); ?></span></span>
				<span style="font-size: 28px; line-height: 1.08; letter-spacing: -0.015em"><span class="t"><?php echo esc_html( $b['titel'] ); ?></span></span>
				<span class="grau" style="font-size: 15px; line-height: 1.5; max-width: 560px"><?php echo esc_html( $b['teaser'] ); ?></span>
				<span class="lbl grau"><?php echo esc_html( $b['wo'] ); ?></span>
			</a>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>

<?php
$spiegel = array_values( array_filter( $alle, function ( $t ) {
	return 'Kritikenspiegel' === $t['rubrik'];
} ) );
if ( $spiegel ) :
	?>
<section style="background: var(--papier); border-top: 1px solid var(--linie); border-bottom: 1px solid var(--linie); margin-bottom: 128px">
<div class="wrap mg-ks" style="padding-top: 120px; padding-bottom: 120px">
	<div>
		<p class="lbl grau" style="margin: 0 0 18px">Reihe</p>
		<h2 class="sw" style="margin: 0; font-weight: 400; font-size: clamp(48px, 5vw, 84px); line-height: .95"><?php echo sw_nob( 'Kritikenspiegel' ); // phpcs:ignore ?></h2>
		<p style="margin: 28px 0 0; max-width: 470px; font-size: 19px; line-height: 1.5">Wir lesen, was andere über eine Ausstellung schreiben, vergleichen die Stimmen und sagen, was dabei fehlt. Jede Kritik verlinkt, in eigenen Worten zusammengefasst.</p>
	</div>
	<div>
		<?php foreach ( $spiegel as $k ) :
			$st = sw_stimmen( $k['aid'] );
			$v  = array( -2 => 0, -1 => 0, 0 => 0, 1 => 0, 2 => 0 );
			foreach ( $st as $x ) {
				++$v[ max( -2, min( 2, (int) get_post_meta( $x->ID, 'haltung', true ) ) ) ];
			}
			$max = max( 1, max( $v ) );
			?>
		<a href="<?php echo esc_url( $k['url'] ); ?>" class="mg-ks-z" style="display: grid; grid-template-columns: 180px minmax(0, 1fr) auto; gap: 28px; align-items: center; padding: 26px 0; border-top: 1px solid var(--ink)">
			<span class="bild" style="aspect-ratio: 4 / 3"><?php if ( $k['bild'] ) : ?><img src="<?php echo esc_url( $k['bild']['url'] ); ?>" alt="" loading="lazy"><?php else : ?><span class="ersatz" style="background: #fff"><span class="lbl">Kritikenspiegel</span><span class="sw" style="align-self: flex-end"><?php echo sw_nob( mb_strtoupper( mb_substr( $k['titel'], 0, 1 ) ) ); // phpcs:ignore ?></span></span><?php endif; ?></span>
			<span><span style="display: block; font-size: 28px; line-height: 1.08; letter-spacing: -0.015em"><span class="t"><?php echo esc_html( $k['titel'] ); ?></span></span><span class="lbl grau" style="display: block; margin-top: 12px"><?php echo esc_html( $k['wo'] ); ?></span></span>
			<span style="text-align: right"><span class="balken" aria-label="<?php echo esc_attr( sprintf( 'Verriss %d, kritisch %d, gemischt %d, positiv %d, begeistert %d', $v[-2], $v[-1], $v[0], $v[1], $v[2] ) ); ?>"><?php foreach ( $v as $h => $n ) : ?><span style="height: <?php echo (int) max( 2, round( $n / $max * 44 ) ); ?>px;<?php echo $h >= 1 ? ' background: var(--gelb); box-shadow: inset 0 0 0 1px var(--ink)' : ( 0 === $h ? ' background: #cfcdc6' : '' ); ?>"></span><?php endforeach; ?></span><span class="lbl grau num" style="display: block; margin-top: 10px"><?php echo count( $st ); ?> Stimmen</span></span>
		</a>
		<?php endforeach; ?>
		<p class="grau" style="margin: 0; padding-top: 18px; border-top: 1px solid var(--linie); font-size: 15px">Balken: Haltung der gelesenen Texte, von Verriss (links) bis begeistert (rechts).</p>
	</div>
</div>
</section>
<?php endif; ?>

<section class="wrap" style="padding-bottom: 144px">
	<div style="display: flex; justify-content: space-between; align-items: baseline; gap: 24px; margin-bottom: 24px"><h2 class="sw" style="margin: 0; font-weight: 400; font-size: 52px; line-height: 1"><?php echo sw_nob( 'Alle Texte' ); // phpcs:ignore ?></h2><span class="lbl grau num"><?php echo count( $alle ); ?> Texte · neueste zuerst</span></div>
	<?php
	$monat = '';
	foreach ( $alle as $z ) :
		if ( $z['monat'] !== $monat ) :
			$monat = $z['monat'];
			?><p class="lbl" style="margin: 36px 0 0; padding-bottom: 12px; border-bottom: 1px solid var(--ink)"><?php echo esc_html( $monat ); ?></p><?php
		endif;
		?>
		<a href="<?php echo esc_url( $z['url'] ); ?>" class="mg-zeile">
			<span class="lbl grau num"><?php echo esc_html( $z['kurz'] ); ?></span>
			<span class="lbl mg-rb"><?php echo esc_html( $z['rubrik'] ); ?></span>
			<span style="font-size: 21px; line-height: 1.25"><span class="t"><?php echo esc_html( $z['titel'] ); ?></span></span>
			<span class="grau mg-ort" style="font-size: 15px"><?php echo esc_html( $z['wo'] ); ?></span>
			<span class="lbl grau num mg-lz" style="text-align: right"><?php echo esc_html( $z['lesezeit'] ); ?></span>
		</a>
	<?php endforeach; ?>
</section>
<?php endif; ?>
</div>
<?php
get_footer();
