<?php
defined( 'ABSPATH' ) || exit;
$sw_img = get_template_directory_uri() . '/assets/img/';
$sw_spalten = array(
	'Magazin'     => array( 'Alle Texte' => '/magazin/' ),
	'Entdecken'   => array( 'Kalender' => '/kalender/', 'Orte' => '/orte/', 'Künstler*innen' => '/kuenstler/', 'Art Map' => '/orte/#art-map', 'In der Nähe' => '/in-der-naehe/', 'Mit Ausstellung' => '/orte/?lauf=1' ),
	'Übersichten' => array( 'Ausstellungen in Münster' => '/ausstellungen/muenster/', 'Museen in Münster' => '/orte/museen-muenster/', 'Galerien in Münster' => '/orte/galerien-muenster/', 'Ausstellungen in Osnabrück' => '/ausstellungen/osnabrueck/', 'Museen in Osnabrück' => '/orte/museen-osnabrueck/', 'Museen im Münsterland' => '/orte/museen-muensterland/' ),
	'SEHENSWERT'  => array( 'So funktioniert’s' => '/so-funktionierts/', 'Über uns' => '/ueber-uns/', 'Mediadaten' => '/mediadaten/', 'Für Häuser' => '/fuer-haeuser/', 'SEHENSWERT Plus' => '/plus/', 'Förderer werden' => '/foerdern/', 'Kontakt' => 'mailto:redaktion@sehenswert.art' ),
);
?>
</main>
<footer class="k4 neg" id="newsletter" style="border-top: 1px solid var(--linie)">
<div class="wrap fuss-raster" style="display: grid; grid-template-columns: minmax(0, 7fr) minmax(0, 5fr); gap: 120px; padding-top: 104px; padding-bottom: 88px">
	<div>
		<p class="lbl grau" style="margin: 0 0 22px">Newsletter · jeden Donnerstag</p>
		<p style="margin: 0; font-size: clamp(34px, 3.4vw, 52px); line-height: 1.04; letter-spacing: -0.02em; max-width: 760px">Was sich am Wochenende lohnt. Ausstellungen, Eröffnungen, ein Text zum Lesen.</p>
		<form data-sw-newsletter<?php echo sw_nl_bereit() ? ' data-sw-nl-live' : ''; ?> novalidate style="margin-top: 44px; max-width: 620px">
			<div style="display: flex; align-items: flex-end; gap: 16px">
				<label style="flex: 1"><span class="lbl grau" style="display: block; margin-bottom: 6px">E-Mail-Adresse</span><input class="feld" type="email" name="email" required placeholder="name@beispiel.de" autocomplete="email"></label>
				<button type="submit" class="kn voll">Anmelden</button>
			</div>
			<p role="status" aria-live="polite" data-sw-nl-status class="nl-status" hidden></p>
			<label class="nl-falle" aria-hidden="true">Bitte leer lassen<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
			<label style="display: flex; gap: 12px; align-items: flex-start; margin-top: 18px; font-size: 15px; line-height: 1.45; cursor: pointer"><input type="checkbox" name="app" style="flex: none; width: 20px; height: 20px; margin: 0; accent-color: var(--gelb)"><span>Sagt mir auch Bescheid, wenn die SEHENSWERT-App kommt.</span></label>
			<p class="grau" style="margin: 14px 0 0; font-size: 15px; line-height: 1.5">Kostenlos und jederzeit abbestellbar. Du bekommst zuerst eine Mail, in der du deine Anmeldung bestätigst. Der Versand läuft über Brevo. Wir zählen, wie oft eine Mail geöffnet und angeklickt wird, aber nicht, von wem. Mehr dazu im <a href="<?php echo esc_url( home_url( '/datenschutz/' ) ); ?>" style="color: var(--ink); text-decoration: underline">Datenschutz</a>.</p>
		</form>
	</div>
	<div class="spalten" style="display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 32px; font-size: 15px">
		<?php foreach ( $sw_spalten as $sw_titel => $sw_links ) : ?>
			<div><p class="lbl grau" style="margin: 0 0 14px"><?php echo esc_html( $sw_titel ); ?></p>
			<?php foreach ( $sw_links as $sw_name => $sw_pfad ) : ?>
				<a href="<?php echo esc_url( 0 === strpos( $sw_pfad, 'mailto:' ) ? $sw_pfad : home_url( $sw_pfad ) ); ?>"><?php echo esc_html( $sw_name ); ?></a>
			<?php endforeach; ?>
			</div>
		<?php endforeach; ?>
	</div>
</div>
<div class="wrap" style="padding-bottom: 28px">
	<img src="<?php echo esc_url( $sw_img . 'logo-lang.svg' ); ?>" alt="" aria-hidden="true" class="neg-logo" style="display: block; width: 100%; height: auto; max-height: 340px; object-fit: contain; object-position: left bottom">
	<div class="lbl grau" style="display: flex; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-top: 28px; padding-top: 16px; border-top: 1px solid var(--linie)">
		<span>SEHENSWERT · Magazin für Kunst in Münster, Münsterland und Osnabrück</span>
		<a href="https://www.nolte-hammer.de" data-sw-agentur>Initiiert und gestaltet von nolte/hammer</a>
		<span style="display: flex; gap: 24px"><a href="<?php echo esc_url( home_url( '/impressum/' ) ); ?>">Impressum</a><a href="<?php echo esc_url( home_url( '/datenschutz/' ) ); ?>">Datenschutz</a><?php if ( function_exists( 'sw_plus_verkauf' ) && get_option( 'sw_plus_verkauf' ) ) : ?><a href="<?php echo esc_url( home_url( '/plus/beenden/' ) ); ?>">Plus kündigen</a><?php endif; ?><span class="num">© <?php echo esc_html( wp_date( 'Y' ) ); ?></span></span>
	</div>
</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
