<?php
/**
 * Leserkonto unter /konto/: Anmelden per Mail-Link, Konto verwalten. Logik in inc/konto.php.
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'wp_robots', 'wp_robots_no_robots' );
$u    = wp_get_current_user();
$an   = $u->exists();
$ziel = sw_konto_ziel( isset( $_GET['ziel'] ) ? wp_unslash( $_GET['ziel'] ) : '' ); // phpcs:ignore
get_header();
?>
<div class="neg">
<section class="wrap" style="padding-top: 120px; padding-bottom: 112px">
	<p class="lbl grau" style="margin: 0 0 18px">Konto</p>
	<?php if ( ! $an ) : ?>
	<h1 class="sw ein" style="margin: 0; font-weight: 400; font-size: clamp(48px, 8vw, 132px); line-height: .9"><?php echo sw_nob( 'Anmelden' ); // phpcs:ignore ?></h1>
	<p class="ein2" style="margin: 36px 0 0; max-width: 680px; font-size: 22px; line-height: 1.5">Mit einem kostenlosen Konto hast du deine Merkliste auf dem Handy, am Laptop und überall sonst. Ohne Passwort: Du bekommst einen Link per Mail und bist angemeldet.</p>
	<?php if ( isset( $_GET['abgelaufen'] ) ) : // phpcs:ignore ?>
	<p class="ein2" style="margin: 28px 0 0; max-width: 680px; font-size: 17px; border-left: 2px solid var(--gelb); padding-left: 14px">Dieser Link ist abgelaufen oder wurde schon benutzt. Fordere einfach einen neuen an.</p>
	<?php elseif ( isset( $_GET['abgemeldet'] ) ) : // phpcs:ignore ?>
	<p class="ein2" style="margin: 28px 0 0; max-width: 680px; font-size: 17px; border-left: 2px solid var(--gelb); padding-left: 14px">Du bist abgemeldet. Deine Merkliste bleibt in deinem Konto gespeichert.</p>
	<?php elseif ( isset( $_GET['geloescht'] ) ) : // phpcs:ignore ?>
	<p class="ein2" style="margin: 28px 0 0; max-width: 680px; font-size: 17px; border-left: 2px solid var(--gelb); padding-left: 14px">Dein Konto und deine gespeicherte Merkliste sind gelöscht.</p>
	<?php endif; ?>
	<form class="ein3 konto-form" data-sw-konto-form data-ziel="<?php echo esc_attr( $ziel ); ?>" style="margin: 44px 0 0; max-width: 620px">
		<label for="sw-konto-mail" class="lbl grau" style="display: block; margin-bottom: 10px">E-Mail-Adresse</label>
		<div style="display: flex; flex-wrap: wrap; gap: 12px">
			<input id="sw-konto-mail" type="email" name="email" required autocomplete="email" placeholder="name@beispiel.de" style="flex: 1 1 260px; min-width: 0; font: inherit; font-size: 19px; padding: 14px 16px; background: transparent; color: var(--ink); border: 1px solid var(--ink); border-radius: 0">
			<input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position: absolute; left: -9999px; width: 1px; height: 1px">
			<button type="submit" class="kn gelb">Link schicken</button>
		</div>
		<p class="konto-status" data-sw-konto-status role="status" aria-live="polite" style="margin: 16px 0 0; font-size: 17px; line-height: 1.5"></p>
		<p class="grau" style="margin: 18px 0 0; font-size: 15px; line-height: 1.5">Wir speichern nur deine Mail-Adresse und deine Merkliste. Kein Newsletter, keine Weitergabe. Du kannst das Konto jederzeit selbst löschen. Mehr in der <a href="<?php echo esc_url( home_url( '/datenschutz/' ) ); ?>" style="text-decoration: underline">Datenschutzerklärung</a>.</p>
	</form>
	<?php else : ?>
	<h1 class="sw ein" style="margin: 0; font-weight: 400; font-size: clamp(48px, 8vw, 132px); line-height: .9"><?php echo sw_nob( 'Dein Konto' ); // phpcs:ignore ?></h1>
	<p class="ein2" style="margin: 36px 0 0; max-width: 680px; font-size: 22px; line-height: 1.5">Angemeldet als <strong style="font-weight: 500"><?php echo esc_html( $u->user_email ); ?></strong>. Deine Merkliste ist auf allen Geräten gleich, auf denen du angemeldet bist.</p>
	<p class="ein3" style="margin: 40px 0 0; display: flex; flex-wrap: wrap; gap: 12px">
		<a class="kn gelb" href="<?php echo esc_url( home_url( '/gemerkt/' ) ); ?>">Zur Merkliste <span data-sw-merk-n2></span></a>
		<a class="kn" href="<?php echo esc_url( wp_nonce_url( home_url( '/konto/?sw_abmelden=1' ), 'sw_abmelden' ) ); ?>">Abmelden</a>
	</p>
	<?php endif; ?>
</section>
</div>
<?php if ( $an ) : ?>
<section class="wrap" style="padding-top: 72px; padding-bottom: 144px">
	<div class="in-abschnitt" style="max-width: 760px">
		<h2>Plus</h2>
		<div>
		<?php
		$pl_bis   = (int) get_user_meta( $u->ID, 'sw_plus_bis', true );
		$pl_endet = (int) get_user_meta( $u->ID, 'sw_plus_endet', true );
		if ( isset( $_GET['plus'] ) && 'danke' === $_GET['plus'] ) : // phpcs:ignore
			?>
		<p class="nl-status" style="margin: 0 0 18px; font-size: 19px; line-height: 1.4; padding: 6px 0 6px 20px">Danke! Deine Zahlung ist angekommen. Plus ist gleich freigeschaltet, spätestens nach einer Minute. Die Rechnung kommt per Mail.</p>
		<?php endif; ?>
		<?php if ( function_exists( 'sw_plus_aktiv' ) && sw_plus_aktiv( $u->ID ) ) : ?>
		<p style="font-size: 19px; line-height: 1.5; margin: 0">Du hast SEHENSWERT Plus<?php echo 'monat' === get_user_meta( $u->ID, 'sw_plus_plan', true ) ? ' (monatlich)' : ' (jährlich)'; ?>. <?php echo $pl_endet ? 'Gekündigt, läuft bis ' : 'Verlängert sich am '; ?><?php echo esc_html( wp_date( 'j. F Y', $pl_bis ) ); ?>.</p>
		<p style="margin: 18px 0 0; display: flex; flex-wrap: wrap; gap: 12px"><a class="kn gelb" href="<?php echo esc_url( home_url( '/wochenende/' ) ); ?>">Mein Wochenende</a><a class="kn" href="<?php echo esc_url( home_url( '/tagebuch/' ) ); ?>">Kunsttagebuch</a><button type="button" class="kn" data-sw-plus-verwalten>Zahlung und Rechnungen</button><a class="kn" href="<?php echo esc_url( home_url( '/plus/beenden/' ) ); ?>">Plus kündigen</a></p>
		<p class="grau" data-sw-plus-status role="status" style="margin: 10px 0 0; font-size: 15px"></p>
		<?php elseif ( function_exists( 'sw_plus_verkauf' ) && sw_plus_verkauf() ) : ?>
		<p style="font-size: 19px; line-height: 1.5; margin: 0">Unterwegs-Modus, Mein Wochenende, Eröffnungs-Alarm und mehr. <a href="<?php echo esc_url( home_url( '/plus/' ) ); ?>" class="pf" style="text-decoration: underline">Was Plus kann</a></p>
		<p style="margin: 18px 0 0; display: flex; flex-wrap: wrap; gap: 10px"><button type="button" class="kn gelb" data-sw-plus-kaufen="jahr">Plus für 9,99 € im Jahr</button><button type="button" class="kn" data-sw-plus-kaufen="monat">1,49 € im Monat</button></p>
		<p class="grau" data-sw-plus-status role="status" style="margin: 10px 0 0; font-size: 15px"><?php echo sw_stripe_test() ? 'Testmodus: Es wird nichts abgebucht.' : ''; ?></p>
		<?php else : ?>
		<p style="font-size: 19px; line-height: 1.5; margin: 0">Unterwegs-Modus, Mein Wochenende, Eröffnungs-Alarm und mehr kommen mit SEHENSWERT Plus. <a href="<?php echo esc_url( home_url( '/plus/' ) ); ?>" class="pf" style="text-decoration: underline">Was Plus kann</a></p>
		<?php endif; ?>
		</div>
	</div>
	<?php if ( sw_konto_nur_leser( $u ) ) : ?>
	<div class="in-abschnitt" style="max-width: 760px; margin-top: 56px">
		<h2>Konto löschen</h2>
		<div><p style="font-size: 17px; line-height: 1.5; margin: 0 0 18px">Löscht dein Konto und die gespeicherte Merkliste sofort und endgültig. Die Liste in diesem Browser bleibt erhalten.</p>
		<button type="button" class="kn" data-sw-konto-weg>Konto löschen</button>
		<span data-sw-konto-weg-frage hidden style="margin-left: 12px; font-size: 17px">Wirklich? <button type="button" class="kn" data-sw-konto-weg-ja style="margin-left: 8px">Ja, endgültig löschen</button></span></div>
	</div>
	<?php endif; ?>
</section>
<?php endif; ?>
<?php
get_footer();
