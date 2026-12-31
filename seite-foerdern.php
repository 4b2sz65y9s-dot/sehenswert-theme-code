<?php
/**
 * Förderer werden, erreichbar unter /foerdern/ (Dirk 31.12.2026: Förderung anteasern, Förderer gewinnen).
 * Ohne Preise und ohne Förderer-Namen, bis Dirk beides festlegt.
 */

defined( 'ABSPATH' ) || exit;

get_header();
$kue_n  = count( get_posts( array( 'post_type' => 'k4_kuenstler', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) ) );
$zahlen = array(
	array( (int) wp_count_posts( 'k4_ort' )->publish, 'Orte', 'Museen, Galerien und Kunstvereine auf der Art Map' ),
	array( count( sw_laufende_ids() ), 'Ausstellungen', 'laufen gerade' ),
	array( $kue_n, 'Künstler*innen', 'mit eigener Seite' ),
	array( sw_tage_bis_skulptur(), 'Tage', 'bis zur Eröffnung der Skulptur Projekte 2027' ),
);
$wofuer = array(
	'Frei lesbar für alle.'      => 'Kalender, Art Map, Ortsverzeichnis und Texte bleiben ohne Bezahlschranke. Wer wissen will, was am Wochenende zu sehen ist, soll es erfahren.',
	'Kritik statt Pressetext.'   => 'Eigene Texte, der Kritikenspiegel und Rundgänge brauchen Zeit. Förderung bezahlt die Arbeit, die eine Ausstellung nicht nur ankündigt, sondern einordnet.',
	'Skulptur Projekte 2027.'    => 'Ein Schwerpunkt mit allen Werken im Stadtraum, Karte, Lektüre und Terminen, von der Künstlerliste im März bis zum Ende im Oktober.',
	'Art Paper.'                 => 'Eine gedruckte Ausgabe zum Mitnehmen, ausgelegt in Häusern und Cafés der Region. In Planung.',
);
$wege = array(
	array( 'Unternehmen', 'Eine Förderpartnerschaft über ein Jahr. Für Firmen aus der Region, die zeigen wollen, dass ihnen die Kunst vor der eigenen Haustür etwas wert ist.' ),
	array( 'Stiftungen und Institutionen', 'Die Förderung eines bestimmten Vorhabens, zum Beispiel des Schwerpunkts Skulptur Projekte, des Art Paper oder einer Reihe von Rundgängen.' ),
	array( 'Privatpersonen', 'Wer SEHENSWERT persönlich unterstützen möchte, schreibt uns. Wir melden uns mit den Möglichkeiten.' ),
);
$regeln = array(
	'Die Redaktion bleibt frei.'  => 'Förderer haben keinen Einfluss darauf, worüber wir schreiben und wie. Eine Förderung kauft keinen Text und keine Kritik.',
	'Offen genannt.'              => 'Wer fördert, steht auf dieser Seite. Texte über Förderer oder ihre Häuser tragen einen Hinweis.',
	'Sichtbar, aber ruhig.'       => 'Förderer werden auf dieser Seite und im Newsletter genannt, nicht zwischen den Absätzen eines Textes.',
	'Nachvollziehbar.'            => 'Einmal im Jahr berichten wir, was mit der Förderung entstanden ist.',
);
$mail = 'mailto:redaktion@sehenswert.art?subject=' . rawurlencode( 'Förderung von SEHENSWERT' );
?>
<div class="neg">
<section class="wrap" style="padding-top: 104px; padding-bottom: 88px">
	<div class="in-kopf">
		<div>
			<p class="lbl grau" style="margin: 0 0 18px">Förderer werden</p>
			<h1 class="sw ein" style="margin: 0; font-weight: 400; font-size: clamp(44px, 7vw, 116px); line-height: .92"><?php echo sw_nob( 'Kunst sichtbar machen' ); // phpcs:ignore ?></h1>
			<p class="ein2" style="margin: 32px 0 0; max-width: 760px; font-size: 21px; line-height: 1.5">SEHENSWERT ist unabhängig und für alle frei lesbar. Damit das so bleibt, suchen wir Förderer: Unternehmen, Stiftungen, Institutionen und Menschen aus der Region, denen die Kunst in Münster, im Münsterland und in Osnabrück etwas bedeutet.</p>
		</div>
		<div class="ein3" style="border-top: 2px solid var(--ink); padding-top: 18px">
			<p class="lbl grau" style="margin: 0 0 10px">Gespräch vereinbaren</p>
			<a href="<?php echo esc_url( $mail ); ?>" style="font-size: 24px; text-decoration: underline; text-underline-offset: 4px">redaktion@sehenswert.art</a>
			<p class="grau" style="margin: 14px 0 0; font-size: 15px; line-height: 1.5">Wir melden uns persönlich und besprechen, was zu dir passt.</p>
		</div>
	</div>
	<div class="in-vier md-zahlen" style="margin-top: 88px">
		<?php foreach ( $zahlen as $z ) : ?>
		<div>
			<span class="sw num" style="font-size: 64px; line-height: 1"><?php echo (int) $z[0]; ?></span>
			<span style="font-size: 22px; line-height: 1.2"><?php echo esc_html( $z[1] ); ?></span>
			<span class="grau" style="font-size: 15px; line-height: 1.5"><?php echo esc_html( $z[2] ); ?></span>
		</div>
		<?php endforeach; ?>
	</div>
</section>
</div>

<div class="wrap" style="padding-bottom: 144px">
	<section class="in-abschnitt" style="border-top: 0">
		<h2>Was Förderung möglich macht</h2>
		<div class="in-schritte">
			<?php foreach ( $wofuer as $t => $x ) : ?>
			<div><b><?php echo esc_html( $t ); ?></b><p><?php echo esc_html( $x ); ?></p></div>
			<?php endforeach; ?>
		</div>
	</section>

	<section class="in-abschnitt">
		<h2>Wie du fördern kannst</h2>
		<div>
			<?php foreach ( $wege as $w ) : ?>
			<div class="fd-weg">
				<h3><?php echo esc_html( $w[0] ); ?></h3>
				<p><?php echo esc_html( $w[1] ); ?></p>
			</div>
			<?php endforeach; ?>
			<p style="margin: 32px 0 0"><a class="kn voll" href="<?php echo esc_url( $mail ); ?>">Über eine Förderung sprechen</a></p>
		</div>
	</section>

	<section class="in-abschnitt">
		<h2>Unabhängig bleibt unabhängig</h2>
		<div class="in-schritte">
			<?php foreach ( $regeln as $t => $x ) : ?>
			<div><b><?php echo esc_html( $t ); ?></b><p><?php echo esc_html( $x ); ?></p></div>
			<?php endforeach; ?>
		</div>
	</section>

	<section class="in-abschnitt">
		<h2>Die ersten Förderer</h2>
		<div class="in-text">
			<p>Hier stehen bald die Namen derer, die SEHENSWERT möglich machen. Wer von Anfang an dabei ist, steht ganz oben.</p>
			<p class="grau">Für Häuser, die ihre Ausstellungen bewerben möchten, gibt es eigene Plätze: <a href="<?php echo esc_url( home_url( '/mediadaten/' ) ); ?>" style="color: var(--ink); text-decoration: underline; text-underline-offset: 3px">Mediadaten</a>.</p>
		</div>
	</section>
</div>
<?php
get_footer();
