<?php
/**
 * Für Häuser (nach Einbindung.dc.html), erreichbar unter /fuer-haeuser/.
 * Vorschau nutzt denselben Baustein wie die Häuser (assets/js/baustein.js).
 */

defined( 'ABSPATH' ) || exit;

get_header();
$orte  = get_posts( array( 'post_type' => 'k4_ort', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids' ) );
$start = 0;
foreach ( $orte as $o ) {
	foreach ( sw_ausstellungen_aktuell( array( $o ), 0 ) as $a ) {
		if ( sw_laufzeit( $a )['laeuft'] ) {
			$start = $o;
			break 2;
		}
	}
}
$start = $start ? $start : ( $orte ? $orte[0] : 0 );
$js    = get_template_directory_uri() . '/assets/js/baustein.js';
$code  = '<div data-sehenswert-ort="' . $start . '"></div>' . "\n" . '<script src="' . $js . '" defer></script>';
$abz   = '<a href="' . ( $start ? get_permalink( $start ) : home_url( '/' ) ) . '">Unser Programm auf SEHENSWERT</a>';
?>
<section class="wrap" style="padding-top: 96px; padding-bottom: 72px">
	<div class="in-kopf">
		<div>
			<p class="lbl grau" style="margin: 0 0 18px">Für Museen, Kunstvereine und Galerien</p>
			<h1 class="sw ein" style="margin: 0; font-size: clamp(44px, 7vw, 116px); line-height: .92"><?php echo sw_nob( 'Dein Programm, aktuell auf deiner Website' ); // phpcs:ignore ?></h1>
			<p class="ein2" style="margin: 32px 0 0; max-width: 760px; font-size: 21px; line-height: 1.5">Ein kleiner Baustein zeigt eure laufenden Ausstellungen und die nächsten Termine, so wie sie auf SEHENSWERT stehen. Kostenlos, ohne Cookies, zwei Zeilen Code.</p>
		</div>
		<div class="ein3" style="border-top: 2px solid var(--ink); padding-top: 18px">
			<p class="lbl grau" style="margin: 0 0 10px">Fragen, oder euer Programm fehlt?</p>
			<a href="mailto:redaktion@sehenswert.art" style="font-size: 24px; text-decoration: underline; text-underline-offset: 4px">redaktion@sehenswert.art</a>
		</div>
	</div>
</section>

<section class="wrap eb-buehne" style="padding-bottom: 72px" data-sw-baustein="<?php echo esc_attr( $js ); ?>">
	<div>
		<label class="lbl grau" style="display: block; margin-bottom: 10px" for="eb-wahl">Vorschau für</label>
		<select id="eb-wahl" class="eb-wahl">
			<?php foreach ( $orte as $o ) : ?>
			<option value="<?php echo (int) $o; ?>" data-url="<?php echo esc_url( get_permalink( $o ) ); ?>"<?php selected( $o, $start ); ?>><?php echo esc_html( get_the_title( $o ) ); ?></option>
			<?php endforeach; ?>
		</select>
		<div class="eb-seite" style="margin-top: 18px">
			<p class="lbl grau" style="margin: 0 0 14px">So sieht es auf eurer Website aus</p>
			<div class="eb-leer" style="width: 62%"></div><div class="eb-leer" style="width: 88%"></div><div class="eb-leer" style="width: 74%"></div>
			<div id="eb-vorschau" data-sehenswert-ort="<?php echo (int) $start; ?>" style="margin-top: 22px; font-size: 16px; line-height: 1.35"></div>
		</div>
	</div>
	<div>
		<p class="lbl grau" style="margin: 0 0 10px">Einbinden</p>
		<pre class="eb-code" id="eb-code"><?php echo esc_html( $code ); ?></pre>
		<p class="grau" style="margin: 14px 0 0; font-size: 15px; line-height: 1.5">Der Baustein übernimmt Schrift und Farben eurer Seite. Er setzt keine Cookies und lädt nichts von Dritten, nur eure Daten von sehenswert.art.</p>
		<p class="lbl grau" style="margin: 40px 0 10px">Oder klein: ein Link</p>
		<pre class="eb-code" id="eb-abz"><?php echo esc_html( $abz ); ?></pre>
		<p class="grau" style="margin: 14px 0 0; font-size: 15px; line-height: 1.5">Für Fußzeile oder Pressebereich. Führt auf eure Seite bei SEHENSWERT.</p>
	</div>
</section>

<div class="wrap" style="padding-bottom: 144px">
	<section class="in-abschnitt">
		<h2>Was ihr davon habt</h2>
		<ul class="in-liste">
			<li><span>Immer aktuell</span><span class="grau">Was ihr uns schickt oder was wir aus eurer Ankündigung übernehmen, steht automatisch auch auf eurer Seite.</span></li>
			<li><span>Mehr Besuch</span><span class="grau">Euer Haus erscheint auf der Art Map, im Kalender und bei den Ausstellungen.</span></li>
			<li><span>Eure Hoheit</span><span class="grau">Stimmt etwas nicht, genügt eine Mail an die Redaktion, und wir korrigieren es.</span></li>
			<li><span>Kostenlos</span><span class="grau">Der Baustein kostet nichts. Wer mehr Sichtbarkeit möchte, findet Formate in den <a href="<?php echo esc_url( home_url( '/mediadaten/' ) ); ?>" style="text-decoration: underline; text-underline-offset: 3px">Mediadaten</a>.</span></li>
		</ul>
	</section>
</div>
<script src="<?php echo esc_url( $js ); ?>" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
	var w = document.getElementById('eb-wahl'), v = document.getElementById('eb-vorschau'), js = document.querySelector('[data-sw-baustein]').dataset.swBaustein;
	if (!w) return;
	w.addEventListener('change', function () {
		var id = w.value, o = w.options[w.selectedIndex];
		v.setAttribute('data-sehenswert-ort', id);
		if (window.sehenswertBaustein) window.sehenswertBaustein(v);
		document.getElementById('eb-code').textContent = '<div data-sehenswert-ort="' + id + '"></div>\n<script src="' + js + '" defer></' + 'script>';
		document.getElementById('eb-abz').textContent = '<a href="' + o.dataset.url + '">Unser Programm auf SEHENSWERT</a>';
	});
});
</script>
<?php
get_footer();
