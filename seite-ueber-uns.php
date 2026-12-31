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
			<p>Ich bin Dirk Nolte, Designer aus Altenberge. SEHENSWERT habe ich mit dem Designteam meiner Agentur <a href="https://www.nolte-hammer.de" style="text-decoration: underline; text-underline-offset: 3px">nolte/hammer</a> entwickelt, weil mir genau das gefehlt hat.</p>
			<p>Von 1997 bis 1999 habe ich in New York Computer Art studiert. Am stärksten beeindruckt hat mich dort Matthew Barney mit „Cremaster 5“, 1997 in der Galerie Barbara Gladstone. Das wirkt bis heute nach. Ich fahre immer noch regelmäßig hin und mache dort meinen Kunsturlaub: Museen, Galerien, von einer Ausstellung in die nächste.</p>
			<p>Wieder zu Hause, wurde es mühsam. Was läuft gerade in Münster? Was in Osnabrück, was im nächsten Dorf? Wer das wissen wollte, musste sich durch viele Websites klicken. Das war Arbeit und hat keinen Spaß gemacht. Und trotzdem habe ich von mancher Ausstellung erst erfahren, als sie schon vorbei war.</p>
			<p>Die Idee, das zu ändern, hatte ich schon lange. Heute hilft uns KI, die Programme so vieler Häuser im Blick zu behalten. Deshalb schafft das auch ein kleines Team.</p>
			<p>Mir geht es aber um mehr als einen Kalender. Die Kunstszene spricht oft mit sich selbst, und von außen wirkt das schnell elitär. Viele trauen sich deshalb gar nicht erst hinein. Das möchte ich aufbrechen. Man muss Kunst nicht „verstehen“, um sie zu erleben, sie zu genießen oder einfach Spaß daran zu haben.</p>
			<p>Zur Idee gehörte von Anfang an auch etwas Gedrucktes. Ein Art Paper ist in Planung, mit frischem Blick auf die Kunst im Münsterland.</p>
			<p><b>Dirk Nolte</b>, Gründer und Herausgeber<br><a href="<?php echo esc_url( home_url( '/impressum/' ) ); ?>" style="text-decoration: underline; text-underline-offset: 3px">Impressum</a></p>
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
