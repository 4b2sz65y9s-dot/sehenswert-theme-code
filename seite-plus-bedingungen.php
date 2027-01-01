<?php
/**
 * /plus/bedingungen/: Bedingungen und Widerrufsbelehrung für SEHENSWERT Plus (Aufbau wie page.php).
 * Quelle: inhalte/plus-bedingungen.html. Öffentlich erst mit Option sw_plus_verkauf, vorher nur für Admins.
 */

defined( 'ABSPATH' ) || exit;

if ( ! get_option( 'sw_plus_verkauf' ) && ! current_user_can( 'manage_options' ) ) {
	wp_safe_redirect( home_url( '/plus/' ) );
	exit;
}
$datei = get_theme_file_path( 'inhalte/plus-bedingungen.html' );
$html  = file_exists( $datei ) ? (string) file_get_contents( $datei ) : ''; // phpcs:ignore
$teile = preg_split( '#<h2[^>]*>(.*?)</h2>#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
array_shift( $teile );
get_header();
?>
<section class="wrap re-kopf">
	<p class="lbl grau" style="margin: 0 0 18px">SEHENSWERT · Rechtliches</p>
	<h1 class="sw" style="margin: 0; font-size: clamp(44px, 11vw, 124px); line-height: .9"><?php echo sw_nob( 'Bedingungen für Plus' ); // phpcs:ignore ?></h1>
	<p style="margin: 28px 0 0; max-width: 760px; font-size: 21px; line-height: 1.45">Was gilt, wenn du SEHENSWERT Plus buchst, mit Widerrufsbelehrung.</p>
</section>
<div class="wrap" style="padding-bottom: 144px">
	<?php for ( $i = 0; $i + 1 < count( $teile ); $i += 2 ) : ?>
	<section class="re-abschnitt"><h2><?php echo wp_kses_post( $teile[ $i ] ); ?></h2><div class="re-text"><?php echo wp_kses_post( $teile[ $i + 1 ] ); ?></div></section>
	<?php endfor; ?>
</div>
<?php
get_footer();
