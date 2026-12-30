<?php
/**
 * Startseite (nach Main.dc.html).
 * Bühne: neueste Magazin-Texte; solange es keine gibt, laufende Ausstellungen mit eigenem Bild.
 * Gast, Anzeigen und Art Map folgen, sobald es Inhalte bzw. die Karte gibt.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$heute    = sw_heute();
$laufende = sw_laufende_ids();

// Bühne.
$buehne = array();
$texte  = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 4 ) );
foreach ( $texte as $p ) {
	$b   = sw_bild( get_post_thumbnail_id( $p ) );
	$kat = get_the_category( $p->ID );
	$buehne[] = array(
		'rubrik' => $kat ? $kat[0]->name : 'Magazin',
		'datum'  => wp_date( 'j. F Y', get_post_timestamp( $p ) ),
		'titel'  => get_the_title( $p ),
		'wo'     => '',
		'teaser' => get_the_excerpt( $p ),
		'url'    => get_permalink( $p ),
		'knopf'  => 'Weiterlesen',
		'bild'   => $b,
		'sub'    => $kat ? $kat[0]->name : 'Magazin',
	);
}
$buehne_label = 'Neu im Magazin';
if ( ! $buehne ) {
	$buehne_label = 'Gerade zu sehen';
	$kand         = array();
	foreach ( $laufende as $aid ) {
		$tid = (int) get_post_thumbnail_id( $aid );
		if ( ! $tid || get_post_meta( $aid, 'bild_ersatz', true ) ) {
			continue;
		}
		$kand[] = $aid;
	}
	// Täglich wechselnde Auswahl, damit die Bühne nicht immer gleich aussieht.
	mt_srand( (int) $heute );
	shuffle( $kand );
	mt_srand();
	foreach ( array_slice( $kand, 0, 4 ) as $aid ) {
		$lz  = sw_laufzeit( $aid );
		$ort = sw_ort( get_post_meta( $aid, 'ort', true ) );
		$kue = sw_kuenstler( $aid );
		$txt = wp_strip_all_tags( get_post_field( 'post_content', $aid ) );
		$buehne[] = array(
			'rubrik' => 'Ausstellung',
			'datum'  => $lz['bis'] ? 'bis ' . sw_datum_kurz( $lz['bis'] ) : '',
			'titel'  => get_the_title( $aid ),
			'wo'     => trim( ( $ort ? $ort['n'] . ' · ' . $ort['stadt'] : '' ), ' ·' ),
			'teaser' => wp_trim_words( $txt, 34, ' …' ),
			'url'    => get_permalink( $aid ),
			'knopf'  => 'Zur Ausstellung',
			'bild'   => sw_bild( get_post_thumbnail_id( $aid ) ),
			'sub'    => $ort ? $ort['stadt'] : '',
			'meta'   => $kue ? wp_strip_all_tags( sw_kuenstler_html( $kue, 2 ) ) : '',
		);
	}
}

// Live-Zeile.
$termine7 = 0;
$grenze   = wp_date( 'Y-m-d', strtotime( '+7 days' ) ) . ' 23:59:59';
foreach ( sw_termine( array(), 200 ) as $t ) {
	if ( (string) get_post_meta( $t->ID, 'beginn', true ) <= $grenze ) {
		$termine7++;
	}
}
$n_orte = (int) wp_count_posts( 'k4_ort' )->publish;

// Als Nächstes und Gerade zu sehen.
$naechste = sw_termine( array(), 5 );
$gerade   = array();
foreach ( $laufende as $aid ) {
	$gerade[] = array( $aid, sw_laufzeit( $aid ) );
}
usort( $gerade, function ( $a, $b ) {
	return strcmp( $a[1]['bis'] ?: '99999999', $b[1]['bis'] ?: '99999999' );
} );
$gerade = array_slice( $gerade, 0, 6 );

// Bildmoment: feste Auswahl, wechselt täglich.
$moment = null;
$pool   = array_values( array_filter( array( 4210, 4231, 4045, 4255 ), function ( $id ) use ( $heute ) {
	$e = (string) get_post_meta( $id, 'ende', true );
	return 'publish' === get_post_status( $id ) && get_post_thumbnail_id( $id ) && ( ! $e || $e >= $heute );
} ) );
if ( $pool ) {
	$mid    = $pool[ (int) $heute % count( $pool ) ];
	$mo     = sw_ort( get_post_meta( $mid, 'ort', true ) );
	$mlz    = sw_laufzeit( $mid );
	$moment = array( 'id' => $mid, 'bild' => sw_bild( get_post_thumbnail_id( $mid ), 'full' ), 'ort' => $mo, 'lz' => $mlz );
}

// Zitat aus der Lektüre Skulptur Projekte.
$zitat = null;
$lekt  = get_posts( array( 'post_type' => 'k4_lektuere', 'post_status' => 'publish', 'numberposts' => -1, 'meta_key' => 'bereich', 'meta_value' => 'skulptur-projekte' ) );
foreach ( $lekt as $l ) {
	$z = (string) get_post_meta( $l->ID, 'zitat', true );
	if ( 0 === strpos( $z, 'König: „Wenn' ) ) {
		$zitat = array( $z, 'Kasper König', $l );
		break;
	}
}
if ( ! $zitat ) {
	foreach ( $lekt as $l ) {
		$z = (string) get_post_meta( $l->ID, 'zitat', true );
		if ( $z && 'de' === get_post_meta( $l->ID, 'sprache', true ) ) {
			$zitat = array( $z, '', $l );
			break;
		}
	}
}
if ( $zitat ) {
	$zt = preg_replace( '/^[^„]*„/u', '„', $zitat[0] );
	$zt = preg_replace( '/“.*$/us', '“', $zt );
	$zq = trim( $zitat[1] . ' · ' . get_post_meta( $zitat[2]->ID, 'medium', true ) . ', ' . substr( (string) get_post_meta( $zitat[2]->ID, 'datum', true ), 0, 4 ), ' ·,' );
}
$tage_sp = sw_tage_bis_skulptur();
?>
<div data-sw-start>
<div class="wrap" style="padding-top: 40px"><h1 class="lbl" style="margin: 0; font-size: 13px; display: flex; flex-wrap: wrap; gap: 10px 18px; align-items: baseline"><span>SEHENSWERT · Kunst in Münster, im Münsterland und in Osnabrück</span><span class="grau" style="font-weight: 500">Ausstellungen, Termine, Orte und Kritik</span></h1></div>

<?php if ( $buehne ) : ?>
<section class="wrap" style="padding-top: 40px" data-sw-buehne>
	<div class="buehne">
		<?php foreach ( $buehne as $i => $h ) : ?>
			<div class="held" data-i="<?php echo (int) $i; ?>" style="<?php echo $i ? 'opacity:0;pointer-events:none' : ''; ?>" aria-hidden="<?php echo $i ? 'true' : 'false'; ?>">
				<div style="padding-bottom: 8px">
					<p class="lbl" style="margin: 0; display: flex; gap: 14px; align-items: center"><span style="background: var(--gelb); padding: 5px 9px"><?php echo esc_html( $h['rubrik'] ); ?></span><span class="grau num"><?php echo esc_html( $h['datum'] ); ?></span></p>
					<h2 class="h1m" style="margin: 30px 0 0; font-weight: 400; font-size: clamp(44px, 5vw, 88px); line-height: .96; letter-spacing: -0.035em; hyphens: auto"><a href="<?php echo esc_url( $h['url'] ); ?>"<?php echo $i ? ' tabindex="-1"' : ''; ?>><span class="t"><?php echo esc_html( $h['titel'] ); ?></span></a></h2>
					<?php if ( $h['wo'] ) : ?><p class="lbl grau" style="margin: 22px 0 0"><?php echo esc_html( $h['wo'] ); ?></p><?php endif; ?>
					<?php if ( $h['teaser'] ) : ?><p style="margin: 30px 0 0; max-width: 470px; font-size: 20px; line-height: 1.5"><?php echo esc_html( $h['teaser'] ); ?></p><?php endif; ?>
					<div style="display: flex; align-items: center; gap: 22px; margin-top: 36px; padding-top: 18px; border-top: 1px solid var(--linie)">
						<a href="<?php echo esc_url( $h['url'] ); ?>" class="kn voll"<?php echo $i ? ' tabindex="-1"' : ''; ?>><?php echo esc_html( $h['knopf'] ); ?></a>
						<span class="lbl grau"><?php echo esc_html( $h['meta'] ?? '' ); ?></span>
					</div>
				</div>
				<figure class="held-bild" style="margin: 0">
					<a href="<?php echo esc_url( $h['url'] ); ?>" class="bild held-film" style="aspect-ratio: 5 / 4; position: relative" tabindex="-1"><?php if ( $h['bild'] ) : ?><img src="<?php echo esc_url( $h['bild']['url'] ); ?>" alt="" style="object-position: 50% 30%"<?php echo $i ? ' loading="lazy"' : ''; ?>><?php endif; ?></a>
					<figcaption class="grau" style="display: flex; justify-content: space-between; gap: 16px; margin-top: 12px; font-size: 15px"><span><?php echo esc_html( $h['titel'] ); ?></span><span style="text-align: right"><?php echo esc_html( $h['bild']['nachweis'] ?? '' ); ?></span></figcaption>
				</figure>
			</div>
		<?php endforeach; ?>
	</div>
	<?php if ( count( $buehne ) > 1 ) : ?>
	<div class="inhalt-r" style="display: grid; grid-template-columns: 200px repeat(4, minmax(0, 1fr)); gap: 32px; align-items: start; padding-top: 88px">
		<div style="padding-top: 22px"><p class="lbl" style="margin: 0"><?php echo esc_html( $buehne_label ); ?></p><button type="button" class="lbl grau pause" data-sw-pause>Abspielen</button></div>
		<?php foreach ( $buehne as $i => $h ) : ?>
			<button type="button" class="reiter" aria-pressed="<?php echo $i ? 'false' : 'true'; ?>" data-sw-reiter="<?php echo (int) $i; ?>">
				<span class="fortschritt"><span></span></span>
				<span class="lbl grau num" style="padding-top: 5px"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span>
				<span><span style="display: block; font-size: 21px; line-height: 1.2"><span class="t"><?php echo esc_html( $h['titel'] ); ?></span></span><span class="grau" style="display: block; margin-top: 6px; font-size: 15px"><?php echo esc_html( $h['sub'] ); ?></span></span>
			</button>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>
</section>
<?php endif; ?>

<div class="wrap orient" style="padding-top: 112px">
	<p class="intro">Was in Münster, im Münsterland und in Osnabrück gerade sehenswert ist: Ausstellungen, Termine, Orte und Kritik.</p>
	<p class="live">
		<a href="<?php echo esc_url( home_url( '/ausstellungen/' ) ); ?>"><i class="k4-dot offen"></i><b class="num"><?php echo count( $laufende ); ?></b> Ausstellungen laufen</a>
		<a href="<?php echo esc_url( home_url( '/kalender/' ) ); ?>"><b class="num"><?php echo (int) $termine7; ?></b> Termine in den nächsten 7 Tagen</a>
		<a href="<?php echo esc_url( home_url( '/orte/' ) ); ?>"><b class="num"><?php echo (int) $n_orte; ?></b> Orte</a>
		<span class="grau">Stand <?php echo esc_html( wp_date( 'j. F Y' ) ); ?></span>
	</p>
	<nav class="wege" aria-label="Einstiege">
		<a href="<?php echo esc_url( home_url( '/ausstellungen/' ) ); ?>"><span class="lbl grau">01</span><span class="w-t">Was läuft?</span><span class="w-s">Ausstellungen und Termine, nach Laufzeit sortiert</span><span class="w-p" aria-hidden="true">→</span></a>
		<a href="<?php echo esc_url( home_url( '/orte/' ) ); ?>"><span class="lbl grau">02</span><span class="w-t">Wo ist was?</span><span class="w-s">Museen, Galerien und Kunstvereine von A bis Z</span><span class="w-p" aria-hidden="true">→</span></a>
		<a href="<?php echo esc_url( home_url( '/kalender/' ) ); ?>"><span class="lbl grau">03</span><span class="w-t">Was ist los?</span><span class="w-s">Führungen, Eröffnungen und Gespräche im Kalender</span><span class="w-p" aria-hidden="true">→</span></a>
	</nav>
	<a href="<?php echo esc_url( home_url( '/skulptur-projekte-2027/' ) ); ?>" class="sp-streifen"><span style="display: flex; flex-wrap: wrap; gap: 6px 18px; align-items: baseline; justify-content: space-between"><span style="display: inline-flex; gap: 10px; align-items: baseline"><span class="punkt" style="align-self: center"></span><span class="lbl">Skulptur Projekte Münster 2027</span><span class="grau" style="font-size: 15px">13. Juni bis 3. Oktober</span></span><span style="display: inline-flex; gap: 16px; align-items: baseline"><span class="num" style="font-size: 15px">Noch <?php echo (int) $tage_sp; ?> Tage</span><span class="lbl pf">Zum Schwerpunkt</span></span></span></a>
</div>

<section class="split" style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); margin-top: 96px; border-top: 1px solid var(--ink); border-bottom: 1px solid var(--ink)">
	<div style="padding: 56px var(--rand) 56px; border-right: 1px solid var(--ink)">
		<div style="display: flex; justify-content: space-between; align-items: baseline; gap: 16px; margin-bottom: 28px">
			<div><p class="lbl grau" style="margin: 0 0 14px">Kalender</p><h2 class="sw" style="margin: 0; font-weight: 400; font-size: 52px; line-height: 1; letter-spacing: 0"><?php echo sw_nob( 'Als Nächstes' ); // phpcs:ignore ?></h2></div>
			<a href="<?php echo esc_url( home_url( '/kalender/' ) ); ?>" class="lbl pf">Ganzer Kalender</a>
		</div>
		<?php foreach ( $naechste as $t ) :
			$beg = (string) get_post_meta( $t->ID, 'beginn', true );
			$ort = sw_ort( get_post_meta( $t->ID, 'ort', true ) );
			$aid = (int) get_post_meta( $t->ID, 'ausstellung', true );
			$b   = $aid && 'publish' === get_post_status( $aid ) ? sw_ausst_bild( $aid, $ort ) : ( $ort ? $ort['bild'] : null );
			$typ = sw_termin_typ( $t->ID );
			$z   = sw_uhrzeit( $beg );
			?>
			<a href="<?php echo esc_url( get_permalink( $t ) ); ?>" class="zeile">
				<span><span class="lbl" style="display: block"><?php echo esc_html( sw_tag_kurz( $beg ) ); ?></span><span class="num grau" style="display: block; margin-top: 4px; font-size: 15px"><?php echo esc_html( $z ? $z : 'ganztägig' ); ?></span></span>
				<span class="bild"><?php if ( $b ) : ?><img src="<?php echo esc_url( $b['url'] ); ?>" alt="" loading="lazy"><?php else : ?><span class="ersatz" style="padding: 10px"><span class="lbl" style="overflow-wrap: anywhere; hyphens: auto; font-size: 11px"><?php echo esc_html( $typ ); ?></span></span><?php endif; ?></span>
				<span><span style="display: block; font-size: 24px; line-height: 1.12"><span class="t"><?php echo esc_html( get_the_title( $t ) ); ?></span></span><span class="grau" style="display: block; margin-top: 4px; font-size: 15px"><?php echo esc_html( $ort ? $ort['n'] : '' ); ?></span></span>
				<span class="typ lbl grau"><?php echo esc_html( $ort ? $ort['stadt'] : '' ); ?></span>
			</a>
		<?php endforeach; ?>
		<?php if ( ! $naechste ) : ?>
			<p style="margin: 0; padding: 22px 0; border-top: 1px solid var(--linie); font-size: 18px; line-height: 1.4">Gerade sind keine Termine eingetragen. <a href="<?php echo esc_url( home_url( '/ausstellungen/' ) ); ?>" class="ps-link"><?php echo count( $laufende ); ?> Ausstellungen laufen</a>, die meisten Häuser haben am Wochenende geöffnet.</p>
		<?php endif; ?>
	</div>
	<div style="padding: 56px var(--rand) 56px">
		<div style="display: flex; justify-content: space-between; align-items: baseline; gap: 16px; margin-bottom: 28px">
			<div><p class="lbl grau" style="margin: 0 0 14px">Ausstellungen</p><h2 class="sw" style="margin: 0; font-weight: 400; font-size: 52px; line-height: 1; letter-spacing: 0"><?php echo sw_nob( 'Endet bald' ); // phpcs:ignore ?></h2></div>
			<a href="<?php echo esc_url( home_url( '/ausstellungen/' ) ); ?>" class="lbl pf">Alle Ausstellungen</a>
		</div>
		<?php foreach ( $gerade as $a ) :
			$o = sw_ort( get_post_meta( $a[0], 'ort', true ) );
			?>
			<a href="<?php echo esc_url( get_permalink( $a[0] ) ); ?>" style="display: block; padding: 18px 0; border-top: 1px solid var(--linie)">
				<span style="display: block; font-size: 21px; line-height: 1.18"><span class="t"><?php echo esc_html( get_the_title( $a[0] ) ); ?></span></span><span class="grau" style="display: block; margin-top: 5px; font-size: 15px"><?php echo esc_html( $o ? $o['n'] . ', ' . $o['stadt'] : '' ); ?></span><span class="lauf-l" style="display: block"><span style="width: <?php echo (int) $a[1]['prozent']; ?>%"></span></span><span class="lbl grau num" style="display: flex; justify-content: space-between; margin-top: 8px"><span><?php echo esc_html( $a[1]['rest'] ); ?></span><span><?php echo esc_html( $a[1]['bis'] ? 'bis ' . sw_datum_kurz( $a[1]['bis'], false ) : '' ); ?></span></span>
			</a>
		<?php endforeach; ?>
	</div>
</section>

<?php if ( $texte ) : ?>
<section class="wrap" style="padding-top: 144px; padding-bottom: 144px">
	<div style="margin-bottom: 48px"><p class="lbl grau" style="margin: 0 0 14px">Magazin</p><h2 class="sw" style="margin: 0; font-weight: 400; font-size: 68px; line-height: 1; letter-spacing: 0"><?php echo sw_nob( 'Erzählt' ); // phpcs:ignore ?></h2><a href="<?php echo esc_url( home_url( '/magazin/' ) ); ?>" class="lbl pf" style="margin-top: 18px">Zum Magazin</a></div>
	<div class="raster3">
		<?php foreach ( $texte as $p ) :
			$b   = sw_bild( get_post_thumbnail_id( $p ) );
			$kat = get_the_category( $p->ID );
			?>
			<a href="<?php echo esc_url( get_permalink( $p ) ); ?>" style="display: flex; flex-direction: column; gap: 14px">
				<span class="bild" style="aspect-ratio: 4 / 5"><?php if ( $b ) : ?><img src="<?php echo esc_url( $b['url'] ); ?>" alt="" loading="lazy"><?php endif; ?></span>
				<?php if ( $b && $b['nachweis'] ) : ?><span class="grau" style="font-size: 14px; margin-top: -4px"><?php echo esc_html( $b['nachweis'] ); ?></span><?php endif; ?>
				<span class="lbl grau" style="margin-top: 2px"><?php echo esc_html( $kat ? $kat[0]->name : '' ); ?></span>
				<span style="font-size: 28px; line-height: 1.08; letter-spacing: -0.015em"><span class="t"><?php echo esc_html( get_the_title( $p ) ); ?></span></span>
				<span class="grau" style="font-size: 15px; line-height: 1.5"><?php echo esc_html( get_the_excerpt( $p ) ); ?></span>
			</a>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>

<section style="background: var(--gelb); margin-top: 144px">
	<div class="wrap sp" style="display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 48px; align-items: end; padding-top: 112px; padding-bottom: 112px">
		<div>
			<p class="lbl" style="margin: 0 0 22px">Schwerpunkt · Münster 2027</p>
			<p style="margin: 0; font-size: clamp(48px, 5.2vw, 88px); line-height: .95; letter-spacing: -0.035em">Skulptur Projekte</p>
			<p style="margin: 26px 0 0; max-width: 560px; font-size: 19px; line-height: 1.5">13. Juni bis 3. Oktober 2027. Fünfzig Jahre nach der ersten Ausgabe: Lektüre, Termine und Orte an einem Platz.</p>
			<p class="lbl num" style="margin: 22px 0 0; display: flex; gap: 24px"><span><?php echo count( $lekt ); ?> Texte</span><span>6 Ausgaben seit 1977</span></p>
			<a href="<?php echo esc_url( home_url( '/skulptur-projekte-2027/' ) ); ?>" class="kn voll" style="margin-top: 32px">Zum Schwerpunkt</a>
		</div>
		<div style="text-align: right">
			<span class="countdown num" style="display: block; font-size: clamp(120px, 14vw, 240px); line-height: .8; letter-spacing: -0.06em"><?php echo (int) $tage_sp; ?></span>
			<span class="lbl" style="display: block; margin-top: 18px">Tage bis zur Eröffnung</span>
		</div>
	</div>
</section>

<?php if ( $moment ) : ?>
<figure style="margin: 0 0 120px" aria-label="Bildmoment">
	<a href="<?php echo esc_url( get_permalink( $moment['id'] ) ); ?>" style="display: block; position: relative; color: var(--ink); text-decoration: none"><div class="moment"><img src="<?php echo esc_url( $moment['bild']['url'] ); ?>" alt="" loading="lazy"></div><span class="mo-anker"><span class="lbl" style="display: flex; gap: 8px; align-items: center"><span class="punkt" style="box-shadow: 0 0 0 1px #000"></span>Gerade zu sehen</span><span class="mo-t"><span class="t"><?php echo esc_html( get_the_title( $moment['id'] ) ); ?></span></span><span class="lbl pf" style="margin-top: 4px">Zur Ausstellung</span></span></a>
	<figcaption class="wrap moment-cap"><span><?php echo esc_html( $moment['ort'] ? $moment['ort']['n'] . ', ' . $moment['ort']['stadt'] : '' ); ?><span class="grau"><?php echo esc_html( $moment['lz']['bis'] ? ' · bis ' . sw_datum_kurz( $moment['lz']['bis'] ) : '' ); ?></span></span><span class="grau" style="text-align: right; max-width: 46%"><?php echo esc_html( $moment['bild']['nachweis'] ); ?></span></figcaption>
</figure>
<?php endif; ?>

<?php if ( $zitat ) : ?>
<section style="background: var(--papier); border-top: 1px solid var(--linie); border-bottom: 1px solid var(--linie)">
	<figure class="wrap" style="margin: 0 auto; padding-top: 128px; padding-bottom: 128px; max-width: 1360px">
		<blockquote class="haeng sw" style="margin: 0; font-size: clamp(34px, 3.6vw, 60px); line-height: 1.12; letter-spacing: 0"><?php echo sw_nob( $zt ); // phpcs:ignore ?></blockquote>
		<figcaption class="lbl grau" style="margin-top: 36px"><?php echo esc_html( $zq ); ?></figcaption>
	</figure>
</section>
<?php endif; ?>
</div>
<?php
get_footer();
