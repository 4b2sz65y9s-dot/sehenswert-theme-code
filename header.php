<?php
defined( 'ABSPATH' ) || exit;
$sw_img     = get_template_directory_uri() . '/assets/img/';
$sw_laufend = count( sw_laufende_ids() );
$sw_tage    = sw_tage_bis_skulptur();
$sw_menue   = array(
	'Was läuft'      => array(
		array( 'Ausstellungen', '/ausstellungen/', $sw_laufend . ' laufen gerade' ),
		array( 'Kalender', '/kalender/', 'Eröffnungen, Führungen, Gespräche' ),
		array( 'Mein Wochenende', '/wochenende/', 'Route für einen freien Tag planen' ),
		array( 'In der Nähe', '/orte/#karte', 'Was um dich herum offen ist' ),
	),
	'Orte und Kunst' => array(
		array( 'Orte', '/orte/', 'Museen, Kunstvereine, Galerien' ),
		array( 'Art Map', '/orte/#karte', 'Alles auf einer Karte' ),
		array( 'Künstler*innen', '/kuenstler/', 'Wer wo ausstellt' ),
		array( 'Skulpturen im Stadtraum', '/skulptur-projekte-2027/stadtraum/', 'Was von den Skulptur Projekten geblieben ist' ),
	),
	'Lesen'          => array(
		array( 'Magazin', '/magazin/', 'Alle Texte, neueste zuerst' ),
		array( 'Kritikenspiegel', '/magazin/?rubrik=kritikenspiegel', 'Was die Kritik sagt, verglichen' ),
		array( 'Kritiken und Empfehlungen', '/magazin/?rubrik=kritik', 'Ein Urteil, mit Gründen' ),
		array( 'Rundgänge und Vorschau', '/magazin/?rubrik=rundgang', 'Raum für Raum, und was kommt' ),
	),
	'Nach Region'    => array(
		array( 'Ausstellungen in Münster', '/ausstellungen/muenster/', '' ),
		array( 'Museen in Münster', '/orte/museen-muenster/', '' ),
		array( 'Galerien in Münster', '/orte/galerien-muenster/', '' ),
		array( 'Münsterland', '/orte/museen-muensterland/', 'Museen im Münsterland' ),
		array( 'Osnabrück', '/ausstellungen/osnabrueck/', 'Ausstellungen in Osnabrück' ),
		array( 'Großstädte', '/ausstellungen/?region=grossstaedte', 'Essen, Duisburg, Dortmund, Bielefeld' ),
	),
);
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header class="k4 kopf">
<div class="wrap lbl grau" style="display: flex; justify-content: space-between; gap: 24px; padding-top: 14px; padding-bottom: 14px; border-bottom: 1px solid var(--linie)">
	<span style="display: flex; gap: 22px"><span class="num"><?php echo esc_html( wp_date( 'l, j. F Y' ) ); ?></span><span class="dienst-r" style="color: #000">Magazin für Kunst in Münster, Münsterland und Osnabrück</span></span>
	<span class="dienst-r" style="display: flex; gap: 28px"><a href="#newsletter">Newsletter</a><a href="<?php echo esc_url( home_url( '/art-paper/' ) ); ?>">Art Paper</a><a href="<?php echo esc_url( home_url( '/mediadaten/' ) ); ?>">Mediadaten</a></span>
</div>
<div class="wrap" style="display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: 24px; padding-top: 26px; padding-bottom: 26px">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="SEHENSWERT Startseite" style="justify-self: start; line-height: 0"><picture><source media="(max-width: 700px)" srcset="<?php echo esc_url( $sw_img . 'logo-kurz.svg' ); ?>"><img src="<?php echo esc_url( $sw_img . 'logo-lang.svg' ); ?>" alt="SEHENSWERT" style="width: 320px; max-width: 100%; height: auto"></picture></a>
	<nav class="nav" aria-label="Hauptmenü" style="display: flex; gap: 40px; font-size: 17px">
		<?php foreach ( sw_navigation() as $sw_name => $sw_pfad ) : ?>
			<a href="<?php echo esc_url( home_url( $sw_pfad ) ); ?>"<?php echo sw_ist_aktiv( $sw_pfad ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $sw_name ); ?></a>
		<?php endforeach; ?>
	</nav>
	<div style="justify-self: end; display: flex; gap: 10px; align-items: center">
		<button type="button" class="ico" data-sw-suche aria-label="Suche öffnen" title="Suche · ⌘K oder Strg K"><svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><circle cx="7.5" cy="7.5" r="5.5"/><path d="M11.5 11.5 16 16"/></svg></button>
		<a href="<?php echo esc_url( home_url( '/gemerkt/' ) ); ?>" class="ico k4-merk-ico" aria-label="Merkliste" title="Merkliste"><svg width="16" height="16" viewBox="0 0 14 14" aria-hidden="true"><path d="M3 1.5h8v11L7 9.6 3 12.5z" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round"/></svg><span class="k4-merk-n" data-sw-merk-n hidden></span></a>
		<a href="<?php echo esc_url( home_url( '/ausstellungen/' ) ); ?>" class="kn gelb" style="padding: 0 18px"><span class="punkt" style="box-shadow: 0 0 0 1px #000"></span><span class="heute-txt">Jetzt zu sehen</span><span class="num" style="font-weight: 500"><?php echo (int) $sw_laufend; ?></span></a>
		<button type="button" class="kn menue-kn" aria-controls="sw-menue" aria-expanded="false" data-sw-menue><span class="menue-txt">Menü</span><svg width="16" height="12" viewBox="0 0 16 12" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="M0 2h16M0 6h16M0 10h16"/></svg></button>
	</div>
</div>
<div class="k4m" id="sw-menue" role="dialog" aria-modal="true" aria-label="Menü" hidden>
	<div class="k4m-kopf"><a href="<?php echo esc_url( home_url( '/' ) ); ?>" style="line-height: 0"><img class="k4m-logo" src="<?php echo esc_url( $sw_img . 'logo-lang.svg' ); ?>" alt="SEHENSWERT"></a><div style="display: flex; gap: 10px; align-items: center"><button type="button" class="kn" data-sw-suche><svg width="14" height="14" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="7.5" cy="7.5" r="5.5"/><path d="M11.5 11.5 16 16"/></svg>Suche</button><button type="button" class="kn voll" data-sw-menue-zu>Schließen</button></div></div>
	<div class="k4m-raster">
		<?php foreach ( $sw_menue as $sw_titel => $sw_links ) : ?>
			<nav class="k4m-sp" aria-label="<?php echo esc_attr( $sw_titel ); ?>"><p class="lbl grau"><?php echo esc_html( $sw_titel ); ?></p>
			<?php foreach ( $sw_links as $sw_l ) : ?>
				<a href="<?php echo esc_url( home_url( $sw_l[1] ) ); ?>"<?php echo sw_ist_aktiv( $sw_l[1] ) ? ' aria-current="page"' : ''; ?>><span class="k4m-t"><?php echo esc_html( $sw_l[0] ); ?></span><?php if ( $sw_l[2] ) : ?><span class="k4m-i"><?php echo esc_html( $sw_l[2] ); ?></span><?php endif; ?></a>
			<?php endforeach; ?>
			</nav>
		<?php endforeach; ?>
		<a href="<?php echo esc_url( home_url( '/skulptur-projekte-2027/' ) ); ?>" class="k4m-sp k4m-sk"><p class="lbl"><span class="punkt" style="box-shadow: 0 0 0 1px #000"></span> Schwerpunkt</p><span class="k4m-sk-t">Skulptur Projekte Münster 2027</span><span class="k4m-i">13. Juni bis 3. Oktober 2027 · noch <?php echo (int) $sw_tage; ?> Tage. Lektüre, Termine, Werke im Stadtraum.</span><span class="lbl pf" style="margin-top: auto">Zum Schwerpunkt</span></a>
	</div>
	<div class="k4m-fuss lbl grau"><a href="<?php echo esc_url( home_url( '/gemerkt/' ) ); ?>">Merkliste</a><a href="<?php echo esc_url( home_url( '/gemerkt/#warteliste' ) ); ?>">SEHENSWERT Plus</a><a href="<?php echo esc_url( home_url( '/so-funktionierts/' ) ); ?>">So funktioniert’s</a><a href="#newsletter">Newsletter</a><a href="<?php echo esc_url( home_url( '/art-paper/' ) ); ?>">Art Paper</a><a href="<?php echo esc_url( home_url( '/mediadaten/' ) ); ?>">Mediadaten</a><a href="mailto:redaktion@sehenswert.art">Kontakt</a></div>
</div>
</header>
<main id="inhalt" class="k4">
