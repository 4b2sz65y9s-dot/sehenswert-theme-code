<?php
/**
 * Newsletter: Anmeldung bestätigt, erreichbar unter /newsletter/bestaetigt/ (Ziel des Bestätigungslinks von Brevo).
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'wp_robots', 'wp_robots_no_robots' );
get_header();
?>
<div class="neg">
<section class="wrap" style="padding-top: 120px; padding-bottom: 128px">
	<p class="lbl grau" style="margin: 0 0 18px">Newsletter</p>
	<h1 class="sw ein" style="margin: 0; font-weight: 400; font-size: clamp(48px, 8vw, 132px); line-height: .9"><?php echo sw_nob( 'Du bist dabei' ); // phpcs:ignore ?></h1>
	<p class="ein2" style="margin: 36px 0 0; max-width: 680px; font-size: 22px; line-height: 1.5">Danke für die Bestätigung. Ab dem Start im März bekommst du jeden Donnerstag „Was sich am Wochenende lohnt“: Ausstellungen, Eröffnungen und einen Text zum Lesen.</p>
	<p class="ein3" style="margin: 44px 0 0; display: flex; flex-wrap: wrap; gap: 12px">
		<a class="kn gelb" href="<?php echo esc_url( home_url( '/ausstellungen/' ) ); ?>">Was gerade läuft</a>
		<a class="kn" href="<?php echo esc_url( home_url( '/kalender/' ) ); ?>">Zum Kalender</a>
	</p>
</section>
</div>
<?php
get_footer();
