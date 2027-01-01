<?php
/**
 * /plus/beenden/: Kündigungsbutton (§ 312k BGB) und Widerrufsbutton (§ 356a BGB), ohne Anmeldung erreichbar.
 * Logik: REST sehenswert/v1/plus/beenden (inc/plus-kauf.php). Bestätigungsseite wird nach dem Absenden eingeblendet.
 */

defined( 'ABSPATH' ) || exit;

if ( ! get_option( 'sw_plus_verkauf' ) && ! current_user_can( 'manage_options' ) ) {
	wp_safe_redirect( home_url( '/plus/' ) );
	exit;
}
add_filter( 'wp_robots', 'wp_robots_no_robots' );
$u = wp_get_current_user();
get_header();
?>
<section class="wrap" style="padding-top: 104px; padding-bottom: 144px">
	<p class="lbl grau" style="margin: 0 0 18px">SEHENSWERT Plus</p>
	<h1 class="sw ein" style="margin: 0; font-weight: 400; font-size: clamp(40px, 6vw, 96px); line-height: .95"><?php echo sw_nob( 'Kündigen oder widerrufen' ); // phpcs:ignore ?></h1>
	<p class="ein2" style="margin: 28px 0 0; max-width: 720px; font-size: 20px; line-height: 1.5">Hier beendest du dein Plus-Abo, ohne dich anzumelden. Du bekommst die Bestätigung sofort hier und per Mail.</p>

	<form data-sw-beenden style="margin: 48px 0 0; max-width: 720px" novalidate>
		<fieldset style="border: 0; padding: 0; margin: 0 0 28px">
			<legend class="lbl grau" style="margin-bottom: 12px">Was möchtest du?</legend>
			<label style="display: block; font-size: 18px; margin: 0 0 10px"><input type="radio" name="art" value="kuendigen" checked> Kündigen zum Ende der bezahlten Laufzeit</label>
			<label style="display: block; font-size: 18px; margin: 0 0 10px"><input type="radio" name="art" value="widerruf"> Widerrufen (innerhalb von 14 Tagen nach Abschluss, du bekommst dein Geld zurück)</label>
			<label style="display: block; font-size: 18px; margin: 0"><input type="radio" name="art" value="ausserordentlich"> Außerordentlich kündigen (sofort, mit Grund)</label>
		</fieldset>
		<label style="display: block; margin: 0 0 18px"><span class="lbl grau" style="display: block; margin-bottom: 6px">Vor- und Nachname</span><input class="feld" type="text" name="name" required autocomplete="name" style="width: 100%"></label>
		<label style="display: block; margin: 0 0 18px"><span class="lbl grau" style="display: block; margin-bottom: 6px">E-Mail-Adresse deines Kontos</span><input class="feld" type="email" name="email" required autocomplete="email" value="<?php echo esc_attr( $u->exists() ? $u->user_email : '' ); ?>" style="width: 100%"></label>
		<label style="display: block; margin: 0 0 18px" data-sw-grund hidden><span class="lbl grau" style="display: block; margin-bottom: 6px">Grund (nur bei außerordentlicher Kündigung)</span><textarea class="feld" name="grund" rows="3" style="width: 100%; font: inherit"></textarea></label>
		<label class="nl-falle" aria-hidden="true">Bitte leer lassen<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
		<p style="margin: 28px 0 0"><button type="submit" class="kn voll" data-sw-beenden-knopf>Jetzt kündigen</button></p>
		<p class="grau" role="status" aria-live="polite" data-sw-beenden-status style="margin: 14px 0 0; font-size: 15px"></p>
	</form>

	<div data-sw-beenden-fertig hidden tabindex="-1" style="margin: 48px 0 0; max-width: 720px; border-top: 2px solid var(--ink); padding-top: 24px">
		<p class="lbl grau" style="margin: 0 0 12px">Bestätigung</p>
		<h2 style="margin: 0; font-weight: 400; font-size: 36px; line-height: 1.1" data-sw-bf-titel></h2>
		<p style="margin: 18px 0 0; font-size: 19px; line-height: 1.5" data-sw-bf-folge></p>
		<p class="grau" style="margin: 14px 0 0; font-size: 15px">Eingegangen am <span data-sw-bf-zeit></span>. Eine Bestätigung ist per Mail unterwegs. Bitte heb sie auf.</p>
	</div>

	<p class="grau" style="margin: 56px 0 0; max-width: 720px; font-size: 15px; line-height: 1.5">Du kannst auch formlos per Mail an <a href="mailto:redaktion@sehenswert.art" style="text-decoration: underline">redaktion@sehenswert.art</a> kündigen oder widerrufen. Zahlungsart und Rechnungen änderst du angemeldet unter <a href="<?php echo esc_url( home_url( '/konto/' ) ); ?>" style="text-decoration: underline">Konto</a>. Die <a href="<?php echo esc_url( home_url( '/plus/bedingungen/' ) ); ?>" style="text-decoration: underline">Bedingungen für Plus</a> mit der Widerrufsbelehrung findest du hier.</p>
</section>
<?php
get_footer();
