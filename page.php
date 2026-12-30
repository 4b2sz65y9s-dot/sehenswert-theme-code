<?php
/**
 * Einfache Seiten, gestaltet wie Impressum.dc.html / Datenschutz.dc.html.
 * Text vor der ersten Zwischenüberschrift (h2) ist der Vorspann, jede h2 beginnt einen Abschnitt.
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$html  = apply_filters( 'the_content', get_the_content() );
	$teile = preg_split( '#<h2[^>]*>(.*?)</h2>#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	$vor   = trim( wp_strip_all_tags( array_shift( $teile ) ) );
	$recht = in_array( (int) get_the_ID(), array( 398, (int) get_option( 'wp_page_for_privacy_policy' ) ), true );
	?>
<section class="wrap re-kopf">
	<p class="lbl grau" style="margin: 0 0 18px"><?php echo $recht ? 'SEHENSWERT · Rechtliches' : 'SEHENSWERT'; ?></p>
	<h1 class="sw" style="margin: 0; font-size: clamp(64px, 7.4vw, 124px); line-height: .9"><?php echo sw_nob( get_the_title() ); // phpcs:ignore ?></h1>
	<?php if ( $vor ) : ?>
	<p style="margin: 28px 0 0; max-width: 760px; font-size: 21px; line-height: 1.45"><?php echo esc_html( $vor ); ?></p>
	<?php endif; ?>
</section>
<div class="wrap" style="padding-bottom: 144px">
	<?php for ( $i = 0; $i + 1 < count( $teile ); $i += 2 ) : ?>
	<section class="re-abschnitt"><h2><?php echo wp_kses_post( $teile[ $i ] ); ?></h2><div class="re-text"><?php echo $teile[ $i + 1 ]; // phpcs:ignore -- Seiteninhalt aus WordPress ?></div></section>
	<?php endfor; ?>
</div>
	<?php
endwhile;

get_footer();
