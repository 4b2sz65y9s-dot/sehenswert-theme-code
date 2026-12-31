<?php
/**
 * Schwerpunkt Skulptur Projekte (nach Skulptur.dc.html), erreichbar unter /skulptur-projekte-2027/.
 * Sommerseite und Partner-Anzeige folgen.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$tage = sw_tage_bis_skulptur();
$lekt = get_posts( array( 'post_type' => 'k4_lektuere', 'post_status' => 'publish', 'numberposts' => -1, 'meta_key' => 'bereich', 'meta_value' => 'skulptur-projekte' ) );
$jahre = array( '1977', '1987', '1997', '2007', '2017', '2027' );
$j_n   = array_fill_keys( $jahre, 0 );
$sorten = array();
$namen  = array();
$liste  = array();
foreach ( $lekt as $l ) {
	$aus = (string) get_post_meta( $l->ID, 'ausgabe', true );
	$js  = array_values( array_intersect( $jahre, preg_split( '/\D+/', $aus ) ) );
	if ( false !== strpos( $aus, '–' ) || 'übergreifend' === $aus ) {
		$js = array( 'ueber' );
	}
	foreach ( $js as $j ) {
		if ( isset( $j_n[ $j ] ) ) {
			$j_n[ $j ]++;
		}
	}
	$sorte = (string) get_post_meta( $l->ID, 'textsorte', true );
	if ( $sorte ) {
		$sorten[ $sorte ] = ( $sorten[ $sorte ] ?? 0 ) + 1;
	}
	$kn = array_filter( array_map( 'trim', explode( ',', (string) get_post_meta( $l->ID, 'kuenstler_namen', true ) ) ) );
	foreach ( $kn as $k ) {
		$namen[ $k ] = ( $namen[ $k ] ?? 0 ) + 1;
	}
	$datum = (string) get_post_meta( $l->ID, 'datum', true );
	$liste[] = array(
		'l'      => $l,
		'jahre'  => $js,
		'anzeige' => $datum ? substr( $datum, 0, 4 ) : ( 'ueber' === ( $js[0] ?? '' ) ? '1977–' : ( $js[0] ?? '' ) ),
		'sort'   => $datum ? $datum : ( $js && 'ueber' !== $js[0] ? $js[0] : '0' ),
		'sorte'  => $sorte,
		'spr'    => (string) get_post_meta( $l->ID, 'sprache', true ),
		'kn'     => array_slice( $kn, 0, 6 ),
	);
}
usort( $liste, function ( $a, $b ) {
	return strcmp( $b['sort'], $a['sort'] );
} );
arsort( $sorten );
arsort( $namen );
$namen = array_slice( $namen, 0, 12, true );

$termine = array_values( array_filter( sw_termine( array(), 300 ), function ( $t ) {
	return false !== stripos( get_the_title( $t ), 'Skulptur Projekte' );
} ) );

$werke = get_posts( array( 'post_type' => 'k4_werk', 'post_status' => 'publish', 'numberposts' => -1, 'meta_key' => 'status', 'meta_value' => 'vorhanden', 'orderby' => 'title', 'order' => 'ASC' ) );
$w_gr  = array();
foreach ( $werke as $w ) {
	$w_gr[ (string) get_post_meta( $w->ID, 'ausgabe', true ) ][] = $w;
}
krsort( $w_gr );
$spr_name = array( 'de' => 'Deutsch', 'en' => 'Englisch' );
?>
<div data-sw-skulptur>
<section style="background: var(--gelb)">
	<div class="wrap sp-held" style="display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 64px; align-items: end; padding-top: 96px; padding-bottom: 104px">
		<div>
			<p class="lbl ein" style="margin: 0 0 24px">Skulptur Projekte Münster 2027 · Schwerpunkt</p>
			<h1 class="h1m ein2" style="margin: 0; font-weight: 400; font-size: clamp(64px, 8vw, 148px); line-height: .88; letter-spacing: -0.045em">Skulptur<br>Projekte</h1>
			<p class="ein3" style="margin: 36px 0 0; max-width: 620px; font-size: 22px; line-height: 1.45">Alle zehn Jahre wird Münster zur Ausstellung. 1977 begann es mit wenigen Arbeiten im Stadtraum, 2027 kommt die sechste Ausgabe. Wir sammeln, was dazu geschrieben wurde, und begleiten die Vorbereitung.</p>
			<p class="lbl num ein3" style="margin: 28px 0 0">13. Juni – 3. Oktober 2027</p>
		</div>
		<div class="ein3" style="text-align: right">
			<span class="num" style="display: block; font-size: clamp(120px, 15vw, 260px); line-height: .78; letter-spacing: -0.06em"><?php echo (int) $tage; ?></span>
			<span class="lbl" style="display: block; margin-top: 20px">Tage bis zur Eröffnung</span>
		</div>
	</div>
</section>

<section class="wrap" style="padding-top: 64px">
	<p class="lbl grau" style="margin: 0">Auf einen Blick</p>
	<dl class="fakt" style="--fk: 4; margin-top: 18px">
		<div><dt>Wann</dt><dd>13. Juni bis 3. Oktober 2027, Eröffnung am 12. Juni</dd></div>
		<div><dt>Wo</dt><dd>Im Stadtraum von Münster, verteilt über die ganze Stadt</dd></div>
		<div><dt>Wer</dt><dd>Kuratiert vom Kollektiv WHW (Ivet Ćurlin, Nataša Ilić, Sabina Sabolović) mit Vincent Schier und Eva Wilson</dd></div>
		<div><dt>Was</dt><dd>Rund 30 Projekte, 18 sind bekannt gegeben. Die vollständige Liste folgt am 17. März 2027.</dd></div>
	</dl>
	<p class="fakt-q"><span>Quelle: <a href="https://www.stadt-muenster.de" target="_blank" rel="noopener">stadt-muenster.de</a>, Meldung vom 3. November 2026</span><span>Alle zehn Jahre seit 1977, 2027 die sechste Ausgabe</span></p>
</section>

<section class="wrap" style="padding-top: 112px">
	<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 24px; margin-bottom: 28px">
		<div><p class="lbl grau" style="margin: 0 0 14px">Archiv</p><h2 style="margin: 0; font-weight: 400; font-size: 64px; line-height: 1; letter-spacing: -0.03em">Fünfzig Jahre, sechs Ausgaben</h2></div>
		<p class="grau" style="margin: 0; max-width: 380px; font-size: 15px; line-height: 1.5">Wähle eine Ausgabe, um die Lektüre darunter einzugrenzen.</p>
	</div>
	<div class="jahre" role="group" aria-label="Ausgabe">
		<button type="button" class="jahr" aria-pressed="true" data-sw-jahr=""><span class="num" style="font-size: clamp(28px, 3vw, 52px); line-height: 1; letter-spacing: -0.03em">Alle</span><span class="lbl grau num"><?php echo count( $liste ); ?></span></button>
		<?php foreach ( array_reverse( $jahre ) as $j ) : ?>
			<button type="button" class="jahr" aria-pressed="false" data-sw-jahr="<?php echo esc_attr( $j ); ?>"><span class="num" style="font-size: clamp(28px, 3vw, 52px); line-height: 1; letter-spacing: -0.03em"><?php echo esc_html( $j ); ?></span><span class="lbl grau num"><?php echo (int) $j_n[ $j ]; ?></span></button>
		<?php endforeach; ?>
	</div>
</section>

<section class="wrap sp-zwei" id="lektuere" style="scroll-margin-top: 24px; display: grid; grid-template-columns: minmax(0, 1fr) 380px; gap: 112px; align-items: start; padding-top: 72px; padding-bottom: 128px">
	<div>
		<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: baseline; gap: 16px; margin-bottom: 22px"><h2 class="sw" style="margin: 0; font-size: 56px; line-height: 1"><?php echo sw_nob( 'Lektüre' ); // phpcs:ignore ?></h2><span class="lbl grau num"><span data-sw-anz><?php echo count( $liste ); ?></span> Texte</span></div>
		<div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 18px">
			<button type="button" class="chip" aria-pressed="true" data-sw-sorte="">Alle</button>
			<?php foreach ( array_slice( $sorten, 0, 5, true ) as $s => $n ) : ?><button type="button" class="chip" aria-pressed="false" data-sw-sorte="<?php echo esc_attr( $s ); ?>"><?php echo esc_html( $s ); ?></button><?php endforeach; ?>
			<span style="width: 1px; background: var(--linie); margin: 0 6px"></span>
			<button type="button" class="chip" aria-pressed="false" data-sw-spr="de">Deutsch</button><button type="button" class="chip" aria-pressed="false" data-sw-spr="en">Englisch</button>
		</div>
		<?php foreach ( $liste as $i => $e ) :
			$l  = $e['l'];
			$z  = (string) get_post_meta( $l->ID, 'zitat', true );
			$au = (string) get_post_meta( $l->ID, 'autor', true );
			?>
			<article class="lek" data-jahre="<?php echo esc_attr( implode( ' ', $e['jahre'] ) ); ?>" data-sorte="<?php echo esc_attr( $e['sorte'] ); ?>" data-spr="<?php echo esc_attr( $e['spr'] ); ?>"<?php echo $i >= 12 ? ' data-mehr hidden' : ''; ?>>
				<div><span class="num" style="display: block; font-size: 26px; letter-spacing: -0.02em"><?php echo esc_html( $e['anzeige'] ); ?></span><span class="lbl grau" style="display: block; margin-top: 8px"><?php echo esc_html( $e['sorte'] ); ?></span><span class="lbl grau" style="display: block; margin-top: 4px"><?php echo esc_html( $spr_name[ $e['spr'] ] ?? '' ); ?></span></div>
				<div>
					<a class="t-l" href="<?php echo esc_url( get_post_meta( $l->ID, 'url', true ) ); ?>" target="_blank" rel="noopener" style="display: block; font-size: 26px; line-height: 1.14; letter-spacing: -0.015em"><span class="t"><?php echo esc_html( get_the_title( $l ) ); ?></span> <span class="grau" style="font-size: 18px">↗</span></a>
					<p class="grau" style="margin: 10px 0 0; font-size: 15px"><?php echo esc_html( get_post_meta( $l->ID, 'medium', true ) . ( $au ? ' · ' . $au : '' ) ); ?></p>
					<p style="margin: 14px 0 0; font-size: 17px; line-height: 1.55; max-width: 680px"><?php echo esc_html( wp_strip_all_tags( $l->post_content ) ); ?></p>
					<?php if ( $z ) : ?><p class="haeng sw" style="margin: 18px 0 0; font-size: 23px; line-height: 1.3; max-width: 680px; padding-left: 18px; border-left: 2px solid var(--gelb)"><?php echo sw_nob( $z ); // phpcs:ignore ?></p><?php endif; ?>
				</div>
				<div style="padding-top: 6px"><?php foreach ( $e['kn'] as $k ) : ?><span class="tag"><?php echo esc_html( $k ); ?></span><?php endforeach; ?><?php if ( get_post_meta( $l->ID, 'paywall', true ) ) : ?><span class="lbl grau" style="display: block; margin-top: 8px">Bezahlschranke</span><?php endif; ?></div>
			</article>
		<?php endforeach; ?>
		<div style="padding: 40px 0 0" data-sw-mehr-box><button type="button" class="kn" data-sw-mehr>Alle Texte zeigen</button></div>
		<p class="grau" data-sw-leer hidden style="margin: 0; padding: 28px 0; border-top: 1px solid var(--linie); font-size: 18px">Für diese Auswahl gibt es noch keine Texte.</p>
		<p class="grau" style="margin: 24px 0 0; font-size: 14px; line-height: 1.5">Zusammenfassungen in eigenen Worten, Links führen zu den Originalen.</p>
	</div>
	<aside style="position: sticky; top: 24px">
		<?php if ( $termine ) : ?>
			<p class="lbl grau" style="margin: 0 0 14px">Kalender</p>
			<h2 class="sw" style="margin: 0 0 22px; font-size: 40px; line-height: 1"><?php echo sw_nob( 'Termine 2027' ); // phpcs:ignore ?></h2>
			<?php foreach ( $termine as $t ) :
				$o = sw_ort( get_post_meta( $t->ID, 'ort', true ) );
				?>
				<a href="<?php echo esc_url( get_permalink( $t ) ); ?>" style="display: block; padding: 18px 0; border-top: 1px solid var(--linie)"><span class="lbl num" style="display: block"><?php echo esc_html( sw_tag_kurz( get_post_meta( $t->ID, 'beginn', true ) ) ); ?></span><span style="display: block; margin-top: 6px; font-size: 19px; line-height: 1.2"><span class="t"><?php echo esc_html( get_the_title( $t ) ); ?></span></span><span class="grau" style="display: block; margin-top: 4px; font-size: 15px"><?php echo esc_html( $o ? $o['n'] : '' ); ?></span></a>
			<?php endforeach; ?>
		<?php endif; ?>
		<div style="margin-top: 40px; padding: 26px; background: var(--papier)">
			<p class="lbl" style="margin: 0 0 12px">Am häufigsten erwähnt</p>
			<?php foreach ( $namen as $n => $c ) : ?><span class="tag" style="background: #fff"><?php echo esc_html( $n ); ?> <span class="grau num"><?php echo (int) $c; ?></span></span><?php endforeach; ?>
		</div>
	</aside>
</section>

<section style="border-top: 1px solid var(--ink); border-bottom: 1px solid var(--ink); margin-bottom: 112px">
	<?php sw_karte( array( 'hoehe' => 760, 'skulpturen' => true ) ); ?>
</section>

<?php if ( $w_gr ) : ?>
<section class="wrap" id="stadtraum" style="scroll-margin-top: 24px; padding-bottom: 144px">
	<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 24px; margin-bottom: 28px">
		<div><p class="lbl grau" style="margin: 0 0 14px">Stadtraum</p><h2 style="margin: 0; font-weight: 400; font-size: 64px; line-height: 1; letter-spacing: -0.03em">Im Stadtraum geblieben</h2></div>
		<p class="grau" style="margin: 0; max-width: 420px; font-size: 15px; line-height: 1.5"><span class="num"><?php echo count( $werke ); ?></span> Arbeiten aus fünfzig Jahren stehen noch. Raute auf der Karte: steht noch, gestrichelt: stand einmal dort. Die Standorte für 2027 tragen wir ein, sobald sie öffentlich sind.</p>
	</div>
	<?php foreach ( $w_gr as $aus => $ws ) : ?>
		<div class="gruppe">
			<span class="num" style="font-size: 52px; line-height: .9; letter-spacing: -0.03em"><?php echo esc_html( $aus ); ?></span>
			<div class="orte3">
				<?php foreach ( $ws as $w ) :
					$lat = get_post_meta( $w->ID, 'lat', true );
					$lng = get_post_meta( $w->ID, 'lng', true );
					$url = $lat && $lng ? 'https://www.openstreetmap.org/?mlat=' . rawurlencode( $lat ) . '&mlon=' . rawurlencode( $lng ) . '#map=18/' . rawurlencode( $lat ) . '/' . rawurlencode( $lng ) : '';
					?>
					<a <?php echo $url ? 'href="' . esc_url( $url ) . '" target="_blank" rel="noopener"' : ''; ?> class="ortz">
						<span style="font-size: 20px; line-height: 1.2"><span class="t"><?php echo esc_html( get_the_title( $w ) ); ?></span><span class="grau" style="display: block; font-size: 15px; margin-top: 3px"><?php echo esc_html( get_post_meta( $w->ID, 'kuenstler_namen', true ) ); ?></span><span class="grau" style="display: block; font-size: 14px; margin-top: 3px"><?php echo esc_html( get_post_meta( $w->ID, 'standort', true ) ); ?></span></span>
						<?php if ( $url ) : ?><span class="lbl grau" style="flex: none">Karte ↗</span><?php endif; ?>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endforeach; ?>
</section>
<?php endif; ?>
</div>
<?php
get_footer();
