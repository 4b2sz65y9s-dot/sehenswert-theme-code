<?php
/**
 * So funktioniert SEHENSWERT (nach Info.dc.html), erreichbar unter /so-funktionierts/.
 * Nur Funktionen, die es schon gibt; Konto, Plus und Anzeigen kommen später dazu.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$n_lauf = count( sw_laufende_ids() );
$n_orte = (int) wp_count_posts( 'k4_ort' )->publish;
$n_text = (int) wp_count_posts( 'post' )->publish;
$n_kue  = 0;
if ( function_exists( 'sw_kue_index' ) ) {
	foreach ( sw_kue_index()['v'] as $x ) {
		if ( $x['a'] || $x['e'] || $x['w'] || $x['l'] ) {
			++$n_kue;
		}
	}
}
$vier = array(
	array( $n_lauf, 'Ausstellungen und Termine', 'Was gerade läuft, was bald endet, was diese Woche ansteht.', '/ausstellungen/' ),
	array( $n_orte, 'Orte und Art Map', 'Museen, Kunstvereine, Galerien und Projekträume, mit Öffnungszeiten und auf der Karte.', '/orte/' ),
	array( $n_text, 'Magazin', 'Kritiken, Empfehlungen, Rundgänge und der Kritikenspiegel.', '/magazin/' ),
	array( $n_kue, 'Künstler*innen', 'Wer wo ausstellt, welche Werke im Stadtraum stehen, was über sie geschrieben wurde.', '/kuenstler/' ),
);
$rub = array(
	'Kritikenspiegel' => 'Was die Kritik sagt: Stimmen gesammelt, verglichen und zugespitzt.',
	'Kritik'          => 'Eine Ausstellung, ein Urteil. Mit Gründen, auch wenn es unbequem wird.',
	'Empfehlung'      => 'Kurz und entschieden: Das sollte man nicht verpassen.',
	'Rundgang'        => 'Durch eine Schau oder ein Haus, Raum für Raum, Werk für Werk.',
	'Vorschau'        => 'Was kommt: Ausstellungen und Eröffnungen der nächsten Wochen.',
);
?>
<section class="wrap" style="padding-top: 96px; padding-bottom: 72px">
	<div class="in-kopf">
		<div>
			<p class="lbl grau" style="margin: 0 0 18px">Über SEHENSWERT</p>
			<h1 class="sw ein" style="margin: 0; font-size: clamp(44px, 7vw, 116px); line-height: .92"><?php echo sw_nob( 'So funktioniert SEHENSWERT' ); // phpcs:ignore ?></h1>
			<p class="ein2" style="margin: 32px 0 0; max-width: 760px; font-size: 21px; line-height: 1.5">SEHENSWERT zeigt, was in Münster, im Münsterland und in Osnabrück gerade an Kunst zu sehen ist, und erzählt davon. Dazu kommen die großen Ausstellungen in Essen, Duisburg, Dortmund und Bielefeld. Alles ist miteinander verknüpft: Jede Ausstellung führt zum Haus, jedes Haus und jedes Werk zur Karte.</p>
		</div>
		<div class="ein3" style="border-top: 2px solid var(--ink); padding-top: 18px">
			<p class="lbl grau" style="margin: 0 0 10px">Fragen, Hinweise, Fehler gefunden?</p>
			<a href="mailto:redaktion@sehenswert.art" style="font-size: 24px; text-decoration: underline; text-underline-offset: 4px">redaktion@sehenswert.art</a>
		</div>
	</div>
</section>

<section class="wrap" style="padding-bottom: 40px">
	<p class="lbl grau" style="margin: 0 0 18px">Was du hier findest</p>
	<div class="in-vier">
		<?php foreach ( $vier as $v ) : ?>
		<a href="<?php echo esc_url( home_url( $v[3] ) ); ?>">
			<span class="sw num" style="font-size: 64px; line-height: 1"><?php echo $v[0] ? (int) $v[0] : sw_nob( 'Bald' ); // phpcs:ignore ?></span>
			<span class="t" style="font-size: 22px; line-height: 1.2"><?php echo esc_html( $v[1] ); ?></span>
			<span class="grau" style="font-size: 15px; line-height: 1.5"><?php echo esc_html( $v[2] ); ?></span>
		</a>
		<?php endforeach; ?>
	</div>
</section>

<div class="wrap" style="padding-bottom: 144px">
	<section class="in-abschnitt">
		<h2>Woher die Angaben kommen</h2>
		<div class="in-schritte">
			<div><b>Die Häuser selbst</b><p>Programme, Öffnungszeiten und Eintritt stammen von den Websites und Pressestellen der Museen, Kunstvereine, Galerien und Projekträume.</p></div>
			<div><b>Wöchentlich nachgesehen</b><p>Jede Woche gleichen wir die Programme der Häuser ab, unterstützt von KI-Recherche-Assistenten. Neue Einträge landen zuerst als Entwurf bei der Redaktion.</p></div>
			<div><b>Von der Redaktion geprüft</b><p>Erst nach Prüfung wird ein Eintrag öffentlich. Texte im Magazin schreibt und verantwortet die Redaktion.</p></div>
			<div><b>Quelle und Stand sichtbar</b><p>Orte nennen ihre Quelle und den Datenstand. Trotzdem gilt: Vor dem Besuch lohnt ein Blick auf die Website des Hauses.</p></div>
		</div>
	</section>

	<section class="in-abschnitt">
		<h2>Das Magazin</h2>
		<ul class="in-liste">
			<?php foreach ( $rub as $name => $text ) : ?>
			<li><span><?php echo esc_html( $name ); ?></span><span class="grau"><?php echo esc_html( $text ); ?></span></li>
			<?php endforeach; ?>
		</ul>
	</section>

	<section class="in-abschnitt">
		<h2>Merken</h2>
		<div class="in-text">
			<p>Ausstellungen, Termine und Orte lassen sich mit dem Lesezeichen merken, ohne Anmeldung. Die Merkliste bleibt in deinem Browser und wird nicht an uns übertragen.</p>
			<p>Termine und das Ende einer Ausstellung kannst du direkt in deinen Kalender übernehmen.</p>
		</div>
	</section>

	<section class="in-abschnitt">
		<h2>Bilder</h2>
		<div class="in-text">
			<p>Wir zeigen Pressebilder der Häuser und Fotos mit freier Lizenz, immer mit Bildnachweis. Wo eine Ausstellung noch kein eigenes Bild hat, zeigen wir das Haus und sagen das dazu.</p>
		</div>
	</section>

	<section class="in-abschnitt">
		<h2>Daten&shy;schutz</h2>
		<div class="in-text">
			<p>Keine Werbe-Cookies, keine Werbenetzwerke. Die Karte und die Schrift Nobleman liegen auf unserem eigenen Server, die Besucherstatistik läuft ohne Cookies. Alles Weitere steht in der <a href="<?php echo esc_url( home_url( '/datenschutz/' ) ); ?>" style="text-decoration: underline; text-underline-offset: 3px">Datenschutzerklärung</a>.</p>
		</div>
	</section>

	<section class="in-abschnitt">
		<h2>Wer dahinter steht</h2>
		<div class="in-text">
			<p>SEHENSWERT ist eine Initiative der Agentur <a href="https://www.nolte-hammer.de" style="text-decoration: underline; text-underline-offset: 3px">nolte/hammer</a> aus Altenberge, die auch die Gestaltung verantwortet. Anzeigen und Aufträge der Agentur haben keinen Einfluss darauf, welche Ausstellungen wir zeigen und was wir darüber schreiben.</p>
		</div>
	</section>
</div>
<?php
get_footer();
