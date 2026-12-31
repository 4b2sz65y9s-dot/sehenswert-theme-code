<?php
/**
 * Mediadaten (nach Mediadaten.dc.html), erreichbar unter /mediadaten/.
 * Einführungspreise (Dirk 31.12.2026) bis 30.6.2027, danach nach Zugriffszahlen neu. Reichweite folgt nach Start.
 */

defined( 'ABSPATH' ) || exit;

get_header();
$zahlen  = array(
	array( (int) wp_count_posts( 'k4_ort' )->publish, 'Orte', 'Häuser auf der Art Map' ),
	array( count( sw_laufende_ids() ), 'Ausstellungen', 'laufen gerade' ),
	array( sw_tage_bis_skulptur(), 'Skulptur Projekte', 'Tage bis zur Eröffnung 2027' ),
	array( 0, 'Reichweite', 'Besuche und Newsletter nennen wir nach dem Start' ),
);
$formate = array(
	array( 'Bühne', 'Startseite', 'Ein großes Bild zwischen den Rubriken der Startseite, mit Titel, Haus und Laufzeit. Der größte und ruhigste Platz der Seite.', '1 Woche', 'Ein Partner pro Woche', 'Bild quer ab 2400 px, Titel, Text bis 120 Zeichen, Link', '150 €', 'pro Woche' ),
	array( 'Quadrat', 'Startseite', 'Eine Bildanzeige im Quadrat unter der Art Map. Passt für das Motiv, das Häuser und Galerien ohnehin für Instagram gestaltet haben.', '2 Wochen', 'Ein Motiv zur Zeit', 'Bild 1:1 ab 1080 px, Link', '90 €', 'für 2 Wochen' ),
	array( 'Empfohlene Ausstellung', 'Ausstellungen', 'Eure Ausstellung steht als zweite Kachel in der Ausstellungsübersicht, gekennzeichnet mit „Empfohlen vom Haus“. Auch beim Filtern nach Region.', '4 Wochen', 'Höchstens zwei Häuser gleichzeitig', 'Kommt aus unserem Kalender, kein eigenes Material nötig', '80 €', 'für 4 Wochen' ),
	array( 'Kalender-Seitenleiste', 'Kalender', 'Eine Karte mit Bild in der Seitenleiste des Kalenders, direkt neben den Terminen der Woche.', '4 Wochen', 'Ein Partner zur Zeit', 'Bild 3:2, Titel, Link', '60 €', 'für 4 Wochen' ),
	array( 'Partner Schwerpunkt', 'Skulptur Projekte 2027', 'Eine Partnerzeile mit Logo unter dem Kopf des Schwerpunkts Skulptur Projekte. Sponsoring für die ganze Saison.', 'Bis 3. Oktober 2027', 'Exklusiv, eine Marke', 'Logo als SVG, ein Satz', '1.500 €', 'für die Saison' ),
	array( 'Newsletter', 'Jeden Donnerstag', 'Ein Absatz mit Bild im Newsletter „Was sich am Wochenende lohnt“.', '1 Ausgabe', 'Eine Anzeige pro Ausgabe', 'Bild, Titel, 300 Zeichen, Link', '50 €', 'pro Ausgabe' ),
);
$regeln  = array(
	'Immer gekennzeichnet.' => 'Jede Anzeige trägt sichtbar das Wort „Anzeige“ und den Namen des Auftraggebers.',
	'Eine pro Ansicht.'     => 'Nie zwei Anzeigen gleichzeitig auf dem Bildschirm, nie mitten in einem Text.',
	'Ohne Tracking.'        => 'Keine Werbenetzwerke, keine Cookies von Dritten. Aufrufe und Klicks berichten wir selbst.',
	'Redaktion bleibt frei.' => 'Eine Anzeige kauft keinen Text und keine Kritik. Das gilt auch für Aufträge der Agentur nolte/hammer, die SEHENSWERT herausgibt.',
);
?>
<section class="wrap" style="padding-top: 96px; padding-bottom: 56px">
	<div class="in-kopf">
		<div>
			<p class="lbl grau" style="margin: 0 0 18px">Mediadaten 2027</p>
			<h1 class="sw ein" style="margin: 0; font-size: clamp(44px, 7vw, 116px); line-height: .92"><?php echo sw_nob( 'Werben, wo Kunst gesucht wird' ); // phpcs:ignore ?></h1>
			<p class="ein2" style="margin: 32px 0 0; max-width: 760px; font-size: 21px; line-height: 1.5">SEHENSWERT erreicht Menschen, die am Wochenende tatsächlich losgehen: in Museen, Galerien und Kunstvereinen in Münster, im Münsterland und in Osnabrück. Wenige Werbeplätze, immer gekennzeichnet, nie zwischen zwei Absätzen eines Textes.</p>
		</div>
		<div class="ein3" style="border-top: 2px solid var(--ink); padding-top: 18px">
			<p class="lbl grau" style="margin: 0 0 10px">Platz anfragen</p>
			<a href="mailto:redaktion@sehenswert.art?subject=Anzeige%20auf%20SEHENSWERT" style="font-size: 24px; text-decoration: underline; text-underline-offset: 4px">redaktion@sehenswert.art</a>
		</div>
	</div>
</section>

<section class="wrap" style="padding-bottom: 40px">
	<div class="in-vier md-zahlen">
		<?php foreach ( $zahlen as $z ) : ?>
		<div>
			<span class="sw num" style="font-size: 64px; line-height: 1"><?php echo $z[0] ? (int) $z[0] : sw_nob( 'Folgt' ); // phpcs:ignore ?></span>
			<span class="t" style="font-size: 22px; line-height: 1.2"><?php echo esc_html( $z[1] ); ?></span>
			<span class="grau" style="font-size: 15px; line-height: 1.5"><?php echo esc_html( $z[2] ); ?></span>
		</div>
		<?php endforeach; ?>
	</div>
</section>

<div class="wrap" style="padding-bottom: 144px">
	<section class="in-abschnitt">
		<div>
			<h2>Sechs Plätze, keine Banner</h2>
			<p class="grau" style="margin: 18px 0 0; font-size: 15px; line-height: 1.5">Einführungspreise bis 30. Juni 2027. Danach legen wir die Preise anhand der echten Zugriffszahlen neu fest. Alle Preise zuzüglich gesetzlicher Mehrwertsteuer. Kulturhäuser und Vereine erhalten 20 % Nachlass. Nach jeder Laufzeit bekommt ihr Aufrufe und Klicks eurer Anzeige als kurzen Bericht.</p>
		</div>
		<div class="md-raster">
			<?php foreach ( $formate as $i => $f ) : ?>
			<div class="md-format">
				<p class="lbl grau" style="margin: 0"><?php echo esc_html( sprintf( '%02d', $i + 1 ) . ' · ' . $f[1] ); ?></p>
				<h3 style="margin: 0; font-weight: 400; font-size: 28px; line-height: 1.1; letter-spacing: -.02em"><?php echo esc_html( $f[0] ); ?></h3>
				<p style="margin: 0; font-size: 16px; line-height: 1.5"><?php echo esc_html( $f[2] ); ?></p>
				<dl class="md-tab"><dt>Laufzeit</dt><dd><?php echo esc_html( $f[3] ); ?></dd><dt>Exklusiv</dt><dd><?php echo esc_html( $f[4] ); ?></dd><dt>Material</dt><dd><?php echo esc_html( $f[5] ); ?></dd></dl>
				<p class="md-preis"><span class="sw num"><?php echo esc_html( $f[6] ); ?></span> <span class="grau"><?php echo esc_html( $f[7] ); ?></span></p>
			</div>
			<?php endforeach; ?>
		</div>
	</section>

	<section class="in-abschnitt">
		<h2>Werbung, die sich benimmt</h2>
		<div class="in-schritte">
			<?php foreach ( $regeln as $t => $x ) : ?>
			<div><b><?php echo esc_html( $t ); ?></b><p><?php echo esc_html( $x ); ?></p></div>
			<?php endforeach; ?>
		</div>
	</section>

	<section class="in-abschnitt">
		<h2>Art Paper</h2>
		<div class="in-text">
			<p>Geplant ist SEHENSWERT auch gedruckt: als Art Paper, mindestens zweimal im Jahr, zum Mitnehmen in Museen, Galerien und Cafés. Herausgabe und Gestaltung liegen bei der Agentur <a href="https://www.nolte-hammer.de" style="text-decoration: underline; text-underline-offset: 3px">nolte/hammer</a>. Anzeigen im Art Paper auf Anfrage.</p>
		</div>
	</section>

	<section class="in-abschnitt">
		<h2>Kostenlos für Häuser</h2>
		<div class="in-text">
			<p>Jedes Haus steht kostenlos auf SEHENSWERT, mit Programm, Öffnungszeiten und Karte. Den Programm-Baustein für die eigene Website gibt es ebenfalls kostenlos: <a href="<?php echo esc_url( home_url( '/fuer-haeuser/' ) ); ?>" style="text-decoration: underline; text-underline-offset: 3px">Für Häuser</a>.</p>
		</div>
	</section>
</div>
<?php
get_footer();
