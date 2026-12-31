<?php
/**
 * Über uns, erreichbar unter /ueber-uns/. Abschnitt „Kunst muss man nicht verstehen“ nach Dirks Angaben vom 31.12.2026.
 */

defined( 'ABSPATH' ) || exit;

get_header();
$n_orte = (int) wp_count_posts( 'k4_ort' )->publish;
?>
<section class="wrap" style="padding-top: 96px; padding-bottom: 72px">
	<div class="in-kopf">
		<div>
			<p class="lbl grau" style="margin: 0 0 18px">Über uns</p>
			<h1 class="sw ein" style="margin: 0; font-size: clamp(44px, 7vw, 116px); line-height: .92"><?php echo sw_nob( 'Kunst, die man sehen sollte' ); // phpcs:ignore ?></h1>
			<p class="ein2" style="margin: 32px 0 0; max-width: 760px; font-size: 21px; line-height: 1.5">SEHENSWERT ist ein Magazin für Kunst in Münster, im Münsterland und in Osnabrück. Wir sammeln, was in <?php echo (int) $n_orte; ?> Museen, Kunstvereinen, Galerien und Projekträumen zu sehen ist, und schreiben darüber. Dazu kommen die großen Ausstellungen in Essen, Duisburg, Dortmund und Bielefeld, die eine Fahrt lohnen.</p>
		</div>
		<div class="ein3" style="border-top: 2px solid var(--ink); padding-top: 18px">
			<p class="lbl grau" style="margin: 0 0 10px">Schreib uns</p>
			<a href="mailto:redaktion@sehenswert.art" style="font-size: 24px; text-decoration: underline; text-underline-offset: 4px">redaktion@sehenswert.art</a>
		</div>
	</div>
</section>

<div class="wrap" style="padding-bottom: 144px">
	<section class="in-abschnitt">
		<h2>Kunst muss man nicht verstehen</h2>
		<div class="in-text">
			<p>Münster, das Münsterland und Osnabrück haben eine dichte und vielfältige Kunstszene. Einen Überblick über das aktuelle Geschehen zu bekommen, war bislang jedoch mühsam: Programme und Termine sind über viele einzelne Websites verstreut, und manche Ausstellung ist beendet, bevor man von ihr erfährt. SEHENSWERT führt diese Informationen an einem Ort zusammen und ordnet sie redaktionell ein.</p>
			<p>Dahinter steht eine Überzeugung: Kunst braucht kein Vorwissen. Die Szene bewegt sich häufig in ihren eigenen Kreisen und wirkt von außen schnell elitär und unzugänglich. SEHENSWERT möchte diese Schwelle senken und mehr Menschen den Zugang zur Kunst erleichtern. Man muss sie nicht „verstehen“, um sie zu erfahren und zu genießen.</p>
			<p>Initiator ist der Designer Dirk Nolte. Er studierte von 1997 bis 1999 Computer Art in New York, wo ihn Matthew Barneys „Cremaster 5“ in der Galerie Barbara Gladstone nachhaltig prägte. Bis heute besucht er regelmäßig die Museen und Galerien der Stadt. Die Idee zu SEHENSWERT begleitete ihn über viele Jahre. Umgesetzt hat er sie mit dem Designteam seiner Agentur <a href="https://www.nolte-hammer.de" style="text-decoration: underline; text-underline-offset: 3px">nolte/hammer</a> in Altenberge. Erst der Einsatz von KI bei der Recherche macht ein Angebot dieser Größe für ein kleines Team möglich.</p>
			<p>Von Beginn an war auch eine gedruckte Publikation Teil des Konzepts. Das Art Paper ist in Planung und soll der Kunst im Münsterland eine neue, zeitgemäße Bühne geben.</p>
			<p>Die Angaben nach dem Gesetz stehen im <a href="<?php echo esc_url( home_url( '/impressum/' ) ); ?>" style="text-decoration: underline; text-underline-offset: 3px">Impressum</a>.</p>
		</div>
	</section>

	<section class="in-abschnitt">
		<h2>Was wir machen</h2>
		<div class="in-text">
			<p>Ein Ort für alles, was in der Region an Kunst läuft: Ausstellungen, Eröffnungen, Führungen und Gespräche, mit Öffnungszeiten, Karte und dem Ende jeder Ausstellung im Blick.</p>
			<p>Im Magazin schreiben wir Kritiken, Empfehlungen und Rundgänge. Im Kritikenspiegel sammeln wir, was andere über eine Ausstellung geschrieben haben, und vergleichen es.</p>
			<p>Bis zur Eröffnung der Skulptur Projekte Münster im Juni 2027 begleiten wir die Ausstellung mit einem eigenen <a href="<?php echo esc_url( home_url( '/skulptur-projekte-2027/' ) ); ?>" style="text-decoration: underline; text-underline-offset: 3px">Schwerpunkt</a>.</p>
		</div>
	</section>

	<section class="in-abschnitt">
		<h2>Wie wir arbeiten</h2>
		<div class="in-text">
			<p>Die Angaben kommen von den Häusern selbst. Jede Woche gleichen wir die Programme ab, unterstützt von KI-Recherche-Assistenten. Öffentlich wird ein Eintrag erst, wenn die Redaktion ihn geprüft hat. Wie das genau läuft, steht unter <a href="<?php echo esc_url( home_url( '/so-funktionierts/' ) ); ?>" style="text-decoration: underline; text-underline-offset: 3px">So funktioniert SEHENSWERT</a>.</p>
			<p>Werbung kauft bei uns keinen Text und keine Kritik. Anzeigen sind immer als Anzeige gekennzeichnet.</p>
		</div>
	</section>

	<section class="in-abschnitt">
		<h2>Fördern</h2>
		<div class="in-text">
			<p>SEHENSWERT ist unabhängig und frei lesbar. Unternehmen, Stiftungen und Menschen aus der Region können das mit einer Förderung möglich machen. Wie das geht, steht unter <a href="<?php echo esc_url( home_url( '/foerdern/' ) ); ?>" style="text-decoration: underline; text-underline-offset: 3px">Förderer werden</a>.</p>
		</div>
	</section>

	<section class="in-abschnitt">
		<h2>Für Häuser</h2>
		<div class="in-text">
			<p>Fehlt dein Haus oder stimmt eine Angabe nicht? Eine Mail an die Redaktion genügt. Wie du dein Programm von SEHENSWERT auf deiner eigenen Website zeigst, steht unter <a href="<?php echo esc_url( home_url( '/fuer-haeuser/' ) ); ?>" style="text-decoration: underline; text-underline-offset: 3px">Für Häuser</a>.</p>
		</div>
	</section>
</div>
<?php
get_footer();
