<?php
/**
 * Einzelseite Ort (nach Ort.dc.html).
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$id      = get_the_ID();
	$ort     = sw_ort( $id );
	$text    = trim( get_the_content() );
	$ausst   = sw_ausstellungen_aktuell( array( $id ), 0 );
	$laufend = array_values( array_filter( $ausst, function ( $a ) {
		return sw_laufzeit( $a )['laeuft'];
	} ) );
	$termine = sw_termine( array( 'ort' => (string) $id ), 8 );
	$jetzt   = $laufend ? count( $laufend ) . ( 1 === count( $laufend ) ? ' Ausstellung' : ' Ausstellungen' ) : 'Gerade keine Ausstellung eingetragen';
	?>
	<header class="wrap ort-o" style="display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 48px; align-items: end; padding-top: 72px; padding-bottom: 64px">
		<div>
			<p class="lbl ein" style="margin: 0; display: flex; gap: 14px; flex-wrap: wrap"><a href="<?php echo esc_url( home_url( '/orte/' ) ); ?>" class="grau">Orte</a><span class="grau">/</span><span><?php echo esc_html( $ort['typ'] ? $ort['typ'] : 'Ort' ); ?></span><span class="grau"><?php echo esc_html( $ort['stadt'] ); ?></span></p>
			<h1 class="h1m ein2" style="margin: 26px 0 0; font-weight: 400; letter-spacing: -0.025em; font-size: clamp(56px, 6.6vw, 112px); line-height: .92"><?php the_title(); ?></h1>
			<?php if ( $text ) : ?><div class="ein3 ort-text"><?php echo wp_kses_post( wpautop( $text ) ); ?></div><?php endif; ?>
		</div>
		<div class="ein3" style="display: flex; flex-direction: column; align-items: flex-end; gap: 14px">
			<?php if ( $laufend ) : ?><span class="kn gelb" style="cursor: default"><span class="punkt"></span>Ausstellung läuft</span><?php endif; ?>
			<span style="display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end">
				<?php if ( $ort['web'] ) : ?><a href="<?php echo esc_url( $ort['web'] ); ?>" target="_blank" rel="noopener" class="kn">Website ↗</a><?php endif; ?>
				<?php if ( $ort['insta'] ) : ?><a href="<?php echo esc_url( $ort['insta'] ); ?>" target="_blank" rel="noopener" class="kn">Instagram ↗</a><?php endif; ?>
				<button type="button" class="kn" aria-pressed="false" data-sw-merk="o:<?php echo (int) $id; ?>">Merken</button>
			</span>
		</div>
	</header>

	<div class="wrap" style="padding-top: 0; padding-bottom: 48px">
		<dl class="fakt" style="--fk: 5">
			<div><dt>Was</dt><dd><?php echo esc_html( $ort['typ'] ? $ort['typ'] : 'Ort für Kunst' ); ?></dd></div>
			<div><dt>Wo</dt><dd><?php echo esc_html( $ort['adr'] ? $ort['adr'] : '–' ); ?></dd></div>
			<div><dt>Öffnungszeiten</dt><dd><?php echo esc_html( $ort['zeiten'] ? $ort['zeiten'] : 'Beim Haus erfragen' ); ?></dd></div>
			<div><dt>Eintritt</dt><dd><?php echo esc_html( $ort['eintritt'] ? $ort['eintritt'] : 'Beim Haus erfragen' ); ?></dd></div>
			<div><dt>Jetzt zu sehen</dt><dd><?php echo esc_html( $jetzt ); ?></dd></div>
		</dl>
		<p class="fakt-q"><?php if ( $ort['web'] ) : ?><span>Quelle: <a href="<?php echo esc_url( $ort['web'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( sw_domain( $ort['web'] ) ); ?></a></span><?php endif; ?><span>Stand <?php echo esc_html( sw_datum_kurz( get_the_modified_date( 'Ymd' ) ) ); ?></span></p>
	</div>

	<?php if ( $ort['bild'] ) : ?>
		<figure class="wrap" style="margin: 0 auto; padding-bottom: 56px">
			<div class="bild" style="aspect-ratio: 21 / 9; background: var(--papier)"><img src="<?php echo esc_url( $ort['bild']['url'] ); ?>" alt="<?php echo esc_attr( $ort['n'] ); ?>"></div>
			<figcaption class="grau" style="display: flex; justify-content: space-between; gap: 16px; margin-top: 12px; font-size: 15px"><span><?php echo esc_html( $ort['n'] ); ?></span><span style="text-align: right"><?php echo esc_html( $ort['bild']['nachweis'] ); ?></span></figcaption>
		</figure>
	<?php endif; ?>

	<div class="ort-k">
		<div style="padding: 48px var(--rand) 56px; display: grid; gap: 32px; align-content: start">
			<div><p class="lbl grau" style="margin: 0 0 10px">Öffnungszeiten</p><p style="margin: 0; font-size: 17px; line-height: 1.55"><?php echo esc_html( $ort['zeiten'] ? $ort['zeiten'] : 'Beim Haus erfragen' ); ?></p></div>
			<div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 32px; padding-top: 24px; border-top: 1px solid var(--linie)">
				<div><p class="lbl grau" style="margin: 0 0 10px">Adresse</p><p style="margin: 0; font-size: 16px; line-height: 1.5"><?php echo esc_html( $ort['adr'] ? $ort['adr'] : '–' ); ?></p></div>
				<div><p class="lbl grau" style="margin: 0 0 10px">Eintritt</p><p style="margin: 0; font-size: 16px; line-height: 1.5"><?php echo esc_html( $ort['eintritt'] ? $ort['eintritt'] : 'Beim Haus erfragen' ); ?></p></div>
			</div>
			<?php $osm = sw_osm_link( $ort ); if ( $osm ) : ?><span><a href="<?php echo esc_url( $osm ); ?>" class="kn" target="_blank" rel="noopener">Auf der Karte ↗</a></span><?php endif; ?>
		</div>
		<div class="ort-k-rechts">
			<p class="lbl grau" style="margin: 0 0 14px">Kalender</p>
			<h2 class="sw" style="margin: 0 0 28px; font-size: 48px; line-height: 1"><?php echo sw_nob( 'Termine hier' ); // phpcs:ignore ?></h2>
			<?php if ( $termine ) : foreach ( $termine as $t ) :
				$tb = get_post_meta( $t->ID, 'beginn', true );
				?>
				<a href="<?php echo esc_url( get_permalink( $t ) ); ?>" class="ev" style="grid-template-columns: 96px minmax(0, 1fr)"><span><span class="lbl" style="display: block"><?php echo esc_html( sw_tag_kurz( $tb ) ); ?></span><span class="num grau" style="display: block; margin-top: 4px; font-size: 15px"><?php echo esc_html( sw_uhrzeit( $tb ) ? sw_uhrzeit( $tb ) : 'ganztägig' ); ?></span></span><span><span style="display: block; font-size: 22px; line-height: 1.15"><span class="t"><?php echo esc_html( get_the_title( $t ) ); ?></span></span><span class="lbl grau" style="display: block; margin-top: 6px"><?php echo esc_html( sw_termin_typ( $t->ID ) ); ?></span></span></a>
			<?php endforeach; else : ?>
				<p class="grau" style="margin: 0; padding: 22px 0; border-top: 1px solid var(--linie); font-size: 16px">Keine Termine eingetragen.</p>
			<?php endif; ?>
		</div>
	</div>

	<section class="wrap" style="padding-top: 128px; padding-bottom: 152px">
		<p class="lbl grau" style="margin: 0 0 14px">Ausstellungen</p>
		<h2 class="sw" style="margin: 0 0 28px; font-size: 56px; line-height: 1"><?php echo sw_nob( 'Jetzt und demnächst' ); // phpcs:ignore ?></h2>
		<?php if ( $ausst ) : ?>
			<div class="ort-ausst">
				<?php foreach ( $ausst as $aid ) :
					$al = sw_laufzeit( $aid );
					$ab = sw_ausst_bild( $aid, $ort );
					$at = trim( wp_strip_all_tags( get_post_field( 'post_content', $aid ) ) );
					?>
					<article style="padding: 28px 0 32px; border-top: 1px solid var(--ink)">
						<?php if ( $ab ) : ?><figure style="margin: 0 0 24px"><div class="bild" style="aspect-ratio: 3 / 2"><img src="<?php echo esc_url( $ab['url'] ); ?>" alt="" loading="lazy"></div><figcaption class="grau" style="margin-top: 8px; font-size: 14px"><?php echo esc_html( $ab['nachweis'] ); ?></figcaption></figure><?php endif; ?>
						<p class="lbl grau" style="margin: 0; display: flex; justify-content: space-between; gap: 16px"><span class="num"><?php echo esc_html( $al['zeitraum'] ); ?></span><span class="num" style="color: var(--ink); background: <?php echo $al['laeuft'] ? 'var(--gelb)' : 'transparent'; ?>; padding: 4px 8px"><?php echo esc_html( $al['rest'] ); ?></span></p>
						<h3 style="margin: 16px 0 0; font-weight: 400; font-size: 34px; line-height: 1.06; letter-spacing: -0.02em"><a href="<?php echo esc_url( get_permalink( $aid ) ); ?>"><span class="t"><?php echo esc_html( get_the_title( $aid ) ); ?></span></a></h3>
						<p class="grau" style="margin: 10px 0 0; font-size: 15px"><?php echo esc_html( wp_strip_all_tags( sw_kuenstler_html( sw_kuenstler( $aid ), 6 ) ) ); ?></p>
						<?php if ( $at ) : ?><p style="margin: 16px 0 0; font-size: 17px; line-height: 1.55; max-width: 640px"><?php echo esc_html( wp_trim_words( $at, 40, ' …' ) ); ?></p><?php endif; ?>
						<a href="<?php echo esc_url( get_permalink( $aid ) ); ?>" class="lbl pf" style="margin-top: 18px">Zur Ausstellung</a>
						<span style="display: block; height: 2px; background: var(--linie); margin-top: 20px"><span style="display: block; height: 2px; width: <?php echo (int) $al['prozent']; ?>%; background: var(--ink)"></span></span>
					</article>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<p class="grau" style="margin: 0; padding: 28px 0; border-top: 1px solid var(--ink); font-size: 18px">Für diesen Ort ist gerade keine Ausstellung eingetragen.</p>
		<?php endif; ?>
	</section>
	<?php
endwhile;

get_footer();
