<?php
/**
 * SEHENSWERT Plus, erreichbar unter /plus/ (Dirk 31.12.2026): Vorstellung und Warteliste.
 * Funktionen = Plan, noch nicht buchbar. Warteliste über Brevo (eigene Liste, Double-Opt-in, Vorlage 5).
 * Nicht dabei (Dirk): eigene Führungen, Vorteile bei Häusern.
 */

defined( 'ABSPATH' ) || exit;

get_header();
$dabei = isset( $_GET['dabei'] ); // phpcs:ignore WordPress.Security.NonceVerification
$live  = sw_nl_bereit() && sw_plus_liste();
$funktionen = array(
	'Unterwegs-Modus.'    => 'Dein Standort läuft auf der Art Map mit. Du siehst, welche Häuser gerade geöffnet haben, und bekommst den Weg zur nächsten Ausstellung oder Skulptur.',
	'Mein Wochenende.'    => 'Aus deiner Merkliste wird ein Plan: in sinnvoller Reihenfolge, mit Öffnungszeiten und Wegen. Teilen geht per Link, auch mit Leuten ohne Plus.',
	'Gemeinsam planen.'   => 'Eine Merkliste für zwei oder für den ganzen Freundeskreis. Alle sehen dieselbe Liste und können ergänzen.',
	'Eröffnungs-Alarm.'   => 'Folge Häusern und Künstler*innen. Wenn dort etwas eröffnet, bekommst du eine Mail, bevor es im Kalender untergeht.',
	'Kunsttagebuch.'      => 'Hake ab, was du gesehen hast, mit Notiz und Foto. Am Jahresende bekommst du dein persönliches Kunstjahr.',
	'Gemeinsam hingehen.' => 'Sag, wann du in eine Ausstellung gehst, und triff andere, die sich dafür interessieren. Dazu ein offener SEHENSWERT-Termin im Monat.',
);
$frei = array( 'Magazin und Kritikenspiegel', 'Kalender und Ausstellungen', 'Art Map und Orte', 'In der Nähe mit deinem Standort', 'Merkliste mit Konto auf allen Geräten', 'Newsletter jeden Donnerstag' );
?>
<div class="neg">
<section class="wrap" style="padding-top: 104px; padding-bottom: 88px">
	<div class="in-kopf">
		<div>
			<p class="lbl grau" style="margin: 0 0 18px">SEHENSWERT Plus · in Vorbereitung</p>
			<h1 class="sw ein" style="margin: 0; font-weight: 400; font-size: clamp(44px, 7vw, 116px); line-height: .92"><?php echo sw_nob( 'Mehr aus jedem Wochenende' ); // phpcs:ignore ?></h1>
			<p class="ein2" style="margin: 32px 0 0; max-width: 760px; font-size: 21px; line-height: 1.5">Alles auf SEHENSWERT bleibt frei. Plus ist für alle, die oft losgehen: mit deinem Standort auf der Karte, einem Plan fürs Wochenende, Listen mit Freund*innen und einem Tagebuch für das, was du gesehen hast.</p>
		</div>
		<div class="ein3" style="border-top: 2px solid var(--ink); padding-top: 18px">
			<p class="lbl grau" style="margin: 0 0 10px">Geplanter Preis</p>
			<p style="margin: 0"><span class="sw num" style="font-size: 56px; line-height: 1">9,99 €</span> <span class="grau" style="font-size: 17px">im Jahr</span></p>
			<?php if ( function_exists( 'sw_plus_verkauf' ) && sw_plus_verkauf() ) : ?>
			<p class="grau" style="margin: 12px 0 0; font-size: 15px; line-height: 1.5">oder 1,49 € im Monat. Inklusive Mehrwertsteuer, jederzeit zum Ende der Laufzeit kündbar.<?php echo sw_stripe_test() ? ' <strong>Testmodus</strong>' : ''; ?></p>
			<?php if ( sw_plus_aktiv() ) : ?>
			<p style="margin: 20px 0 0"><a class="kn gelb" href="<?php echo esc_url( home_url( '/konto/' ) ); ?>">Du hast Plus</a></p>
			<?php elseif ( is_user_logged_in() ) : ?>
			<p style="margin: 20px 0 0; display: flex; flex-wrap: wrap; gap: 10px"><button type="button" class="kn gelb" data-sw-plus-kaufen="jahr">Plus für 9,99 € im Jahr</button><button type="button" class="kn" data-sw-plus-kaufen="monat">1,49 € im Monat</button></p>
			<p class="grau" data-sw-plus-status role="status" style="margin: 10px 0 0; font-size: 15px"></p>
			<?php else : ?>
			<p style="margin: 20px 0 0"><a class="kn gelb" href="<?php echo esc_url( home_url( '/konto/?ziel=%2Fplus%2F' ) ); ?>">Anmelden und Plus buchen</a></p>
			<p class="grau" style="margin: 10px 0 0; font-size: 15px">Plus hängt an deinem kostenlosen Konto. Die Anmeldung geht per Mail-Link.</p>
			<?php endif; ?>
			<?php else : ?>
			<p class="grau" style="margin: 12px 0 0; font-size: 15px; line-height: 1.5">oder 1,49 € im Monat. Noch nicht buchbar: Trag dich in die Warteliste ein, dann sagen wir dir zum Start Bescheid.</p>
			<p style="margin: 20px 0 0"><a class="kn gelb" href="#warteliste">Auf die Warteliste</a></p>
			<?php endif; ?>
		</div>
	</div>
</section>
</div>

<div class="wrap" style="padding-bottom: 144px">
	<section class="in-abschnitt" style="border-top: 0">
		<h2>Was Plus kann</h2>
		<div class="in-schritte">
			<?php foreach ( $funktionen as $t => $x ) : ?>
			<div><b><?php echo esc_html( $t ); ?></b><p><?php echo esc_html( $x ); ?></p></div>
			<?php endforeach; ?>
		</div>
	</section>

	<section class="in-abschnitt">
		<h2>Was frei bleibt</h2>
		<div class="in-text">
			<p>Plus kauft keine Inhalte frei. Alles, was du zum Losgehen brauchst, bleibt ohne Bezahlschranke:</p>
			<ul class="plus-frei"><?php foreach ( $frei as $f ) : ?><li><?php echo esc_html( $f ); ?></li><?php endforeach; ?></ul>
			<p class="grau">Mit Plus unterstützt du außerdem eine unabhängige Redaktion für die Kunst in Münster, im Münsterland und in Osnabrück.</p>
		</div>
	</section>

	<section class="in-abschnitt" id="warteliste">
		<h2>Warteliste</h2>
		<div>
			<?php if ( $dabei ) : ?>
			<p class="nl-status" style="margin: 0; font-size: clamp(22px, 2vw, 28px); line-height: 1.3; padding: 6px 0 6px 20px">Danke, du stehst auf der Warteliste. Wir schreiben dir, sobald Plus startet.</p>
			<?php else : ?>
			<form data-sw-newsletter data-sw-ziel="plus"<?php echo $live ? ' data-sw-nl-live' : ''; ?> novalidate style="max-width: 620px">
				<div style="display: flex; align-items: flex-end; gap: 16px">
					<label style="flex: 1"><span class="lbl grau" style="display: block; margin-bottom: 6px">E-Mail-Adresse</span><input class="feld" type="email" name="email" required placeholder="name@beispiel.de" autocomplete="email"></label>
					<button type="submit" class="kn voll">Eintragen</button>
				</div>
				<p role="status" aria-live="polite" data-sw-nl-status class="nl-status" hidden></p>
				<label class="nl-falle" aria-hidden="true">Bitte leer lassen<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
				<p class="grau" style="margin: 18px 0 0; font-size: 15px; line-height: 1.5">Wir schreiben dir einmal, wenn Plus startet, sonst nichts. Du bekommst zuerst eine Mail, in der du deinen Platz bestätigst. Die Liste liegt beim Versanddienst Brevo. Mehr im <a href="<?php echo esc_url( home_url( '/datenschutz/' ) ); ?>" style="color: var(--ink); text-decoration: underline">Datenschutz</a>.</p>
			</form>
			<?php endif; ?>
		</div>
	</section>
</div>
<?php
get_footer();
