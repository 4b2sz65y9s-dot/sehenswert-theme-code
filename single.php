<?php
/**
 * Artikel (nach Artikel.dc.html). Kopf je Rubrik: Kritikenspiegel/Vorschau mittig,
 * Kritik geteilt, Empfehlung Vollbild, Rundgang Panorama.
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$t   = sw_text( get_the_ID() );
	$lay = array( 'Kritik' => 'geteilt', 'Empfehlung' => 'vollbild', 'Rundgang' => 'panorama' );
	$lay = $lay[ $t['rubrik'] ] ?? 'mitte';
	$b   = $t['bild_artikel'];
	$video = sw_artikel_video( get_the_ID() );

	// Text: Info-Zeile oben (fett) entfällt, erster echter Absatz bekommt die Initiale.
	$text = apply_filters( 'the_content', $t['text'] );
	$text = preg_replace( '#^\s*<p><strong>[^<]*</strong></p>#u', '', $text, 1 );
	$text = preg_replace( '#<p>(?!\s*<(?:strong|em)>)#u', '<p class="initial">', $text, 1 );

	// Bildstrecke aus Meta.
	$strecke = array();
	foreach ( array_filter( array_map( 'intval', explode( ',', (string) get_post_meta( get_the_ID(), 'k4_bildstrecke', true ) ) ) ) as $sid ) {
		$sb = sw_bild( $sid );
		if ( $sb ) {
			$strecke[] = $sb;
		}
	}
	$stimmen = sw_stimmen( $t['aid'] );
	$haltung = array( -2 => 'Verriss', -1 => 'kritisch', 0 => 'gemischt', 1 => 'positiv', 2 => 'begeistert' );
	$vert    = array_fill( -2, 5, 0 );
	foreach ( $stimmen as $s ) {
		$h = max( -2, min( 2, (int) get_post_meta( $s->ID, 'haltung', true ) ) );
		$vert[ $h ]++;
	}
	$audio = (string) get_post_meta( get_the_ID(), 'audio_url', true );
	$kopf_meta = function () use ( $t, $audio ) {
		?>
		<span>Text: <?php echo esc_html( $t['autor'] ); ?></span><span class="num"><?php echo esc_html( $t['datum'] ); ?></span><span><?php echo esc_html( $t['lesezeit'] ); ?> Lesezeit</span>
		<?php if ( $audio ) : ?><button type="button" class="hoer-kn" data-sw-hoer aria-label="Artikel anhören"><i class="hoer-ic" aria-hidden="true"></i>Anhören</button><?php endif; ?>
		<?php
	};
	$rubrik = '<a href="' . esc_url( home_url( '/magazin/' ) ) . '" style="background: var(--gelb); padding: 5px 9px">' . esc_html( $t['rubrik'] ) . '</a>';
	$bildcap = $b ? '<span>' . esc_html( get_the_title() ) . '</span><span style="text-align: right">' . esc_html( $b['nachweis'] ) . '</span>' : '';
	$ausst   = $t['aid'] && 'publish' === get_post_status( $t['aid'] ) ? $t['aid'] : 0;
	?>
	<div class="fortschritt" aria-hidden="true"></div>
	<article>
	<div class="neg art-kopf">
	<?php if ( 'mitte' === $lay ) : ?>
		<header class="wrap" style="max-width: 1280px; padding-top: 96px; padding-bottom: 64px; text-align: center">
			<p class="lbl ein" style="margin: 0; display: inline-flex; gap: 14px; align-items: center"><?php echo $rubrik; // phpcs:ignore ?></p>
			<h1 class="h1m ein2" style="margin: 34px 0 0; font-weight: 400; font-size: clamp(52px, 6.2vw, 104px); line-height: .94; letter-spacing: -0.04em"><?php the_title(); ?></h1>
			<p class="ein3" style="margin: 36px auto 0; max-width: 760px; font-size: 23px; line-height: 1.42"><?php echo esc_html( $t['teaser'] ); ?></p>
			<div class="ein3 lbl grau" style="display: flex; justify-content: center; flex-wrap: wrap; gap: 28px; margin-top: 44px"><?php $kopf_meta(); ?></div>
		</header>
		<?php if ( $b ) : ?><figure style="margin: 0"><div class="bild" style="height: min(80vh, 820px); background: #e9e7e1"><img src="<?php echo esc_url( sw_bild( get_post_thumbnail_id(), 'full' )['url'] ); ?>" alt="" style="object-fit: contain"></div><figcaption class="wrap grau" style="display: flex; justify-content: space-between; gap: 16px; padding-top: 14px; font-size: 15px"><?php echo $bildcap; // phpcs:ignore ?></figcaption></figure><?php endif; ?>
	<?php elseif ( 'geteilt' === $lay ) : ?>
		<header class="art-geteilt" style="display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); min-height: min(88vh, 900px); border-bottom: 1px solid var(--ink)">
			<div style="display: flex; flex-direction: column; justify-content: space-between; gap: 48px; padding: 72px 56px 48px var(--rand, 56px)">
				<p class="lbl ein" style="margin: 0"><?php echo $rubrik; // phpcs:ignore ?></p>
				<div><h1 class="h1m ein2" style="margin: 0; font-weight: 400; font-size: clamp(48px, 5vw, 88px); line-height: .95; letter-spacing: -0.04em"><?php the_title(); ?></h1><p class="ein3" style="margin: 32px 0 0; max-width: 520px; font-size: 21px; line-height: 1.45"><?php echo esc_html( $t['teaser'] ); ?></p></div>
				<div class="ein3 lbl grau" style="display: flex; flex-wrap: wrap; gap: 28px"><?php $kopf_meta(); ?></div>
			</div>
			<figure style="margin: 0; display: flex; flex-direction: column"><div class="bild" style="flex: 1; min-height: 520px; position: relative"><?php if ( $b ) : ?><img src="<?php echo esc_url( $b['url'] ); ?>" alt="" style="position: absolute; inset: 0"><?php endif; ?></div><figcaption class="grau moment-cap" style="padding: 12px 24px 14px"><?php echo $bildcap; // phpcs:ignore ?></figcaption></figure>
		</header>
	<?php else : ?>
		<?php if ( 'vollbild' === $lay && $b ) : ?><figure style="margin: 0"><div class="moment" style="height: min(92vh, 980px)"><img src="<?php echo esc_url( $b['url'] ); ?>" alt=""></div><figcaption class="wrap grau moment-cap"><?php echo $bildcap; // phpcs:ignore ?></figcaption></figure><?php endif; ?>
		<header class="wrap art-vollbild" style="display: grid; grid-template-columns: minmax(0, 7fr) minmax(0, 4fr); gap: 72px; align-items: end; padding-top: 88px; padding-bottom: 24px">
			<div><p class="lbl ein" style="margin: 0"><?php echo $rubrik; // phpcs:ignore ?></p><h1 class="h1m ein2" style="margin: 30px 0 0; font-weight: 400; font-size: clamp(52px, 6.4vw, 112px); line-height: .92; letter-spacing: -0.045em"><?php the_title(); ?></h1></div>
			<div><p class="ein3" style="margin: 0 0 28px; font-size: 21px; line-height: 1.45"><?php echo esc_html( $t['teaser'] ); ?></p><div class="ein3 lbl grau" style="display: flex; flex-wrap: wrap; gap: 28px"><?php $kopf_meta(); ?></div></div>
		</header>
		<?php if ( 'panorama' === $lay && $b ) : ?><figure style="margin: 0"><div class="bild" style="aspect-ratio: 21 / 9"><img src="<?php echo esc_url( $b['url'] ); ?>" alt=""></div><figcaption class="wrap grau moment-cap"><?php echo $bildcap; // phpcs:ignore ?></figcaption></figure><?php endif; ?>
	<?php endif; ?>
	</div>

		<div class="wrap lesen" style="display: grid; grid-template-columns: 300px minmax(0, 720px) 1fr; gap: 96px; padding-top: 112px; padding-bottom: 128px; align-items: start">
			<aside class="info" style="position: sticky; top: 32px">
				<p class="lbl" style="margin: 0">Zum Text</p>
				<dl style="margin: 6px 0 0"><dt>Rubrik</dt><dd><?php echo esc_html( $t['rubrik'] ); ?></dd><dt>Erschienen</dt><dd class="num"><?php echo esc_html( $t['datum'] ); ?></dd><dt>Autor</dt><dd><?php echo esc_html( $t['autor'] ); ?></dd></dl>
				<?php if ( $ausst ) :
					$alz = sw_laufzeit( $ausst );
					$ao  = sw_ort( get_post_meta( $ausst, 'ort', true ) );
					$ak  = sw_kuenstler( $ausst );
					?>
					<div style="margin-top: 28px; padding: 20px; background: var(--papier)">
						<p class="lbl" style="margin: 0">Die Ausstellung</p>
						<p style="margin: 12px 0 0; font-size: 18px; line-height: 1.3"><?php echo esc_html( get_the_title( $ausst ) ); ?></p>
						<?php if ( $ak ) : ?><p class="grau" style="margin: 8px 0 0; font-size: 15px; line-height: 1.45"><?php echo wp_strip_all_tags( sw_kuenstler_html( $ak, 3 ) ); // phpcs:ignore ?></p><?php endif; ?>
						<p style="margin: 12px 0 0; font-size: 15px; line-height: 1.45"><?php echo esc_html( $ao ? $ao['n'] . ', ' . $ao['stadt'] : '' ); ?><br><span class="num"><?php echo esc_html( $alz['zeitraum'] ); ?></span></p>
						<div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 16px">
							<?php if ( $ao ) : ?><a href="<?php echo esc_url( $ao['link'] ); ?>" class="kn">Zum Ort</a><?php endif; ?>
							<a href="<?php echo esc_url( get_permalink( $ausst ) ); ?>" class="kn">Zur Ausstellung</a>
						</div>
					</div>
				<?php endif; ?>
				<div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 24px"><button type="button" class="kn" data-sw-merk="t:<?php the_ID(); ?>">Merken</button></div>
				<div style="display: flex; align-items: center; gap: 8px; margin-top: 32px; padding-top: 16px; border-top: 1px solid var(--linie)">
					<span class="lbl grau" style="margin-right: 8px">Teilen</span>
					<a class="teilen" href="mailto:?subject=<?php echo rawurlencode( get_the_title() ); ?>&amp;body=<?php echo rawurlencode( get_permalink() ); ?>" aria-label="Per E-Mail teilen">@</a><button type="button" class="teilen" data-sw-link="<?php echo esc_url( get_permalink() ); ?>" aria-label="Link kopieren" style="background: none; cursor: pointer">↗</button>
				</div>
			</aside>
			<div class="text" style="font-size: 20px; line-height: 1.64">
				<?php echo $text; // phpcs:ignore ?>
				<?php if ( ! $stimmen && $t['rest'] ) :
					echo apply_filters( 'the_content', preg_replace( '#<figure class="k4-bildstrecke".*?</figure>\s*</figure>#s', '', $t['rest'] ) ); // phpcs:ignore
				endif; ?>
				<div style="display: grid; grid-template-columns: 64px minmax(0, 1fr); gap: 20px; align-items: center; margin-top: 3em; padding-top: 28px; border-top: 1px solid var(--linie)">
					<span style="width: 64px; height: 64px; border-radius: 50%; background: var(--papier); display: flex; align-items: center; justify-content: center; font-size: 28px" class="sw"><?php echo sw_nob( mb_substr( $t['autor'], 0, 1 ) ); // phpcs:ignore ?></span>
					<span style="font-size: 16px; line-height: 1.45"><span style="display: block"><?php echo esc_html( $t['autor'] ); ?></span><span class="grau">Veröffentlicht am <?php echo esc_html( $t['datum'] ); ?>.</span></span>
				</div>
				<?php if ( $audio ) : ?><audio data-sw-audio src="<?php echo esc_url( $audio ); ?>" preload="none" controls style="width: 100%; margin-top: 32px" hidden></audio><?php endif; ?>
			</div>
			<div></div>
		</div>

		<?php if ( $video ) :
			$vposter = (string) get_post_meta( get_the_ID(), 'k4_video_poster', true );
			$vtext   = (string) get_post_meta( get_the_ID(), 'k4_video_text', true );
			$vnach   = (string) get_post_meta( get_the_ID(), 'k4_video_nachweis', true );
			?>
		<section class="wrap" style="padding-bottom: 96px">
			<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: baseline; gap: 12px 16px; margin-bottom: 28px; padding-top: 18px; border-top: 1px solid var(--ink)"><p class="lbl" style="margin: 0">Im Raum</p><p class="lbl grau" style="margin: 0">Video, ohne Ton</p></div>
			<figure class="art-video" style="margin: 0; display: flex; flex-direction: column; align-items: center; background: #e9e7e1; padding: 40px 0">
				<video data-sw-video src="<?php echo esc_url( $video ); ?>"<?php echo $vposter ? ' poster="' . esc_url( $vposter ) . '"' : ''; ?> muted loop playsinline preload="metadata" style="display: block; max-height: min(80vh, 820px); max-width: 100%; height: auto; cursor: pointer" aria-label="<?php echo esc_attr( $vtext ? $vtext : 'Video aus der Ausstellung' ); ?>"></video>
			</figure>
			<figcaption style="display: flex; justify-content: space-between; gap: 16px; margin-top: 12px; font-size: 15px"><span><?php echo esc_html( $vtext ); ?></span><span class="grau" style="text-align: right"><?php echo esc_html( $vnach ); ?></span></figcaption>
		</section>
		<?php endif; ?>

		<?php if ( $strecke ) :
			$hoch = array_shift( $strecke );
			?>
		<section class="wrap" style="padding-bottom: 128px">
			<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: baseline; gap: 12px 16px; margin-bottom: 28px; padding-top: 18px; border-top: 1px solid var(--ink)"><p class="lbl" style="margin: 0">Bildstrecke</p><p class="lbl grau num" style="margin: 0"><?php echo count( $strecke ) + 1; ?> Bilder</p></div>
			<div class="strecke" style="display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); gap: 40px; align-items: start">
				<figure style="margin: 0"><div class="bild" style="aspect-ratio: 2 / 3"><img src="<?php echo esc_url( $hoch['url'] ); ?>" alt="<?php echo esc_attr( (string) get_post_meta( $hoch['id'], '_wp_attachment_image_alt', true ) ); ?>" loading="lazy"></div><figcaption style="margin-top: 10px; font-size: 14px; line-height: 1.4"><?php $ht = trim( wp_strip_all_tags( (string) get_post_field( 'post_content', $hoch['id'] ) ) ); if ( $ht ) : ?><?php echo esc_html( $ht ); ?><br><?php endif; ?><span class="grau"><?php echo esc_html( $hoch['nachweis'] ); ?></span></figcaption></figure>
				<div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 28px 24px">
					<?php foreach ( $strecke as $q ) : $qt = trim( wp_strip_all_tags( (string) get_post_field( 'post_content', $q['id'] ) ) ); $hochf = sw_bild_hoch( $q['id'] ); ?><figure style="margin: 0"><div class="bild" style="aspect-ratio: <?php echo $hochf ? '4 / 5' : '3 / 2'; ?>"><img src="<?php echo esc_url( $q['url'] ); ?>" alt="<?php echo esc_attr( (string) get_post_meta( $q['id'], '_wp_attachment_image_alt', true ) ); ?>" loading="lazy"></div><?php if ( $qt ) : ?><figcaption style="margin-top: 8px; font-size: 14px; line-height: 1.4"><?php echo esc_html( $qt ); ?></figcaption><?php endif; ?></figure><?php endforeach; ?>
					<p class="grau" style="grid-column: 1 / -1; margin: 0; font-size: 14px; line-height: 1.4"><?php echo esc_html( implode( ' · ', array_unique( array_filter( wp_list_pluck( $strecke, 'nachweis' ) ) ) ) ); ?></p>
				</div>
			</div>
		</section>
		<?php endif; ?>
	</article>

	<?php if ( $stimmen ) :
		$max = max( $vert );
		?>
	<section style="background: var(--papier); border-top: 1px solid var(--linie)">
		<div class="wrap" style="padding-top: 104px; padding-bottom: 120px">
			<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 24px; margin-bottom: 40px">
				<div><p class="lbl grau" style="margin: 0 0 14px">Kritikenspiegel · <?php echo count( $stimmen ); ?> Texte gelesen</p><h2 class="sw" style="margin: 0; font-weight: 400; font-size: 56px; line-height: 1"><?php echo sw_nob( 'Die Stimmen' ); // phpcs:ignore ?></h2></div>
				<div class="skala" aria-label="Verteilung der Haltungen" style="display: flex; gap: 6px; align-items: flex-end">
					<?php foreach ( $vert as $h => $n ) : ?><span style="display: flex; flex-direction: column; align-items: center; gap: 8px; width: 78px"><span style="display: block; width: 100%; height: <?php echo (int) ( $max ? 8 + 64 * $n / $max : 8 ); ?>px; background: <?php echo $h > 0 ? 'var(--ink)' : ( 0 === $h ? '#9a9890' : '#d6d3cb' ); ?>"></span><span class="lbl grau" style="font-size: 11px"><?php echo esc_html( $haltung[ $h ] . ' · ' . $n ); ?></span></span><?php endforeach; ?>
				</div>
			</div>
			<div class="stimmen" style="display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0 40px">
				<?php foreach ( $stimmen as $s ) :
					$h  = max( -2, min( 2, (int) get_post_meta( $s->ID, 'haltung', true ) ) );
					$z  = (string) get_post_meta( $s->ID, 'zitat', true );
					$au = (string) get_post_meta( $s->ID, 'autor', true );
					?>
					<article style="padding: 24px 0 28px; border-top: 1px solid var(--ink)">
						<p class="lbl" style="margin: 0; display: flex; justify-content: space-between; gap: 12px"><span><?php echo esc_html( get_post_meta( $s->ID, 'medium', true ) ); ?></span><span style="display: inline-flex; gap: 3px; align-items: center" title="<?php echo esc_attr( $haltung[ $h ] ); ?>"><?php for ( $k = -2; $k <= 2; $k++ ) : ?><span style="width: 7px; height: 7px; border-radius: 50%; border: 1px solid var(--ink); background: <?php echo $k <= $h ? 'var(--ink)' : 'transparent'; ?>"></span><?php endfor; ?></span></p>
						<p class="grau" style="margin: 6px 0 0; font-size: 15px"><?php echo esc_html( trim( $au . ' · ' . $haltung[ $h ], ' ·' ) ); ?></p>
						<?php if ( $z ) : ?><p class="haeng sw" style="margin: 18px 0 0; font-size: 23px; line-height: 1.25; letter-spacing: 0"><?php echo sw_nob( $z ); // phpcs:ignore ?></p><?php endif; ?>
						<p style="margin: 14px 0 0; font-size: 15px; line-height: 1.5"><?php echo esc_html( wp_strip_all_tags( $s->post_content ) ); ?></p>
						<?php if ( get_post_meta( $s->ID, 'url', true ) ) : ?><a href="<?php echo esc_url( get_post_meta( $s->ID, 'url', true ) ); ?>" target="_blank" rel="noopener" class="lbl pf" style="display: inline-flex; margin-top: 16px">Zum Text ↗</a><?php endif; ?>
					</article>
				<?php endforeach; ?>
			</div>
			<p class="grau" style="margin: 28px 0 0; font-size: 14px">Zusammenfassungen in eigenen Worten, Zitate kurz und mit Quelle. Punkte: Haltung des Textes von Verriss bis begeistert.</p>
		</div>
	</section>
	<?php endif; ?>

	<?php
	$weiter = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 3, 'post__not_in' => array( get_the_ID() ) ) );
	if ( $weiter ) :
		?>
	<section style="border-top: 1px solid var(--ink)">
		<div class="wrap" style="padding-top: 96px; padding-bottom: 152px">
			<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: baseline; gap: 12px 16px; margin-bottom: 40px"><h2 class="sw" style="margin: 0; font-weight: 400; font-size: 56px; line-height: 1"><?php echo sw_nob( 'Weiter erzählt' ); // phpcs:ignore ?></h2><a href="<?php echo esc_url( home_url( '/magazin/' ) ); ?>" class="lbl pf">Alle Texte</a></div>
			<div class="weiter" style="display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 40px">
				<?php foreach ( $weiter as $w ) :
					$wt = sw_text( $w );
					?>
					<a href="<?php echo esc_url( $wt['url'] ); ?>" style="display: flex; flex-direction: column; gap: 14px"><span class="bild" style="aspect-ratio: 3 / 2"><?php if ( $wt['bild'] ) : ?><img src="<?php echo esc_url( $wt['bild']['url'] ); ?>" alt="" loading="lazy"><?php else : echo sw_ersatz( $wt['titel'], $wt['rubrik'] ); endif; // phpcs:ignore ?></span><span class="lbl grau" style="margin-top: 4px"><?php echo esc_html( $wt['rubrik'] ); ?></span><span style="font-size: 28px; line-height: 1.08; letter-spacing: -0.015em"><span class="t"><?php echo esc_html( $wt['titel'] ); ?></span></span></a>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php endif; ?>
	<?php
endwhile;
get_footer();
