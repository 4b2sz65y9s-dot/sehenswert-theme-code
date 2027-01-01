<?php
/**
 * Einzelseite Ausstellung (nach Ausstellung.dc.html).
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$id    = get_the_ID();
	$lz    = sw_laufzeit( $id );
	$ort   = sw_ort( get_post_meta( $id, 'ort', true ) );
	$bild  = sw_ausst_bild( $id, $ort );
	$kue   = sw_kuenstler( $id );
	$quelle = esc_url_raw( (string) get_post_meta( $id, 'quelle_url', true ) );
	if ( ! $quelle && $ort ) {
		$quelle = $ort['web'];
	}
	$text  = trim( get_the_content() );
	$kur   = trim( (string) get_post_meta( $id, 'kuratorinnen', true ) );
	$was   = 1 === count( $kue ) ? 'Einzelausstellung ' . $kue[0]['n'] : ( count( $kue ) > 1 ? 'Gruppenausstellung, ' . count( $kue ) . ' Künstler*innen' : 'Ausstellung' );
	$termine = sw_termine( array( 'ausstellung' => (string) $id ), 12 );

	$im_haus = $ort ? sw_ausstellungen_aktuell( array( $ort['id'] ), 3, $id ) : array();
	$mehr    = $im_haus;
	if ( ! $mehr && $ort && $ort['stadt'] ) {
		$mehr = sw_ausstellungen_aktuell( sw_orte_in( $ort['stadt'] ), 3, $id );
	}
	$mehr_titel = $im_haus ? 'Ebenfalls im Haus' : 'Ebenfalls in ' . ( $ort && $ort['stadt'] ? $ort['stadt'] : 'der Nähe' );

	$kal = null;
	if ( $lz['bis'] && ! $lz['vorbei'] ) {
		$tag = sw_dt( $lz['bis'] );
		$kal = sw_kalender( 'ausstellung-' . $id . '-ende', 'Letzter Tag: ' . get_the_title(), $tag, $tag->modify( '+1 day' ), true, $ort ? $ort['n'] . ', ' . $ort['adr'] : '', wp_strip_all_tags( sw_kuenstler_html( $kue, 6 ) ) . ' · ' . $lz['zeitraum'], get_permalink(), 3 );
	}

	$mag    = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 3, 'meta_query' => array( array( 'key' => 'bezug_ausstellungen', 'value' => '"' . $id . '"', 'compare' => 'LIKE' ) ) ) );
	$presse = get_posts( array( 'post_type' => 'k4_lektuere', 'post_status' => 'publish', 'numberposts' => -1, 'meta_query' => array( array( 'key' => 'bereich', 'value' => 'presseschau' ), array( 'key' => 'bezug_ausstellungen', 'value' => '"' . $id . '"', 'compare' => 'LIKE' ) ) ) );
	usort( $presse, function ( $x, $y ) {
		return strcmp( (string) get_post_meta( $y->ID, 'datum', true ), (string) get_post_meta( $x->ID, 'datum', true ) );
	} );
	$buecher = json_decode( (string) get_post_meta( $id, 'buecher', true ), true );
	$buecher = is_array( $buecher ) ? $buecher : array();
	?>
	<header class="wrap au-kopf" style="padding-top: 72px; padding-bottom: 56px">
		<div>
			<p class="lbl ein" style="margin: 0; display: flex; flex-wrap: wrap; gap: 14px"><a href="<?php echo esc_url( home_url( '/ausstellungen/' ) ); ?>" class="grau">Ausstellungen</a><span class="grau">/</span><span>Ausstellung</span><?php if ( $ort && $ort['stadt'] ) : ?><span class="grau"><?php echo esc_html( $ort['stadt'] ); ?></span><?php endif; ?></p>
			<h1 class="sw h1m ein2" style="margin: 26px 0 0; font-size: clamp(52px, 6vw, 104px); line-height: .94; overflow-wrap: anywhere"><?php echo sw_nob( get_the_title() ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h1>
			<?php if ( $kue ) : ?>
				<p class="ein3" style="margin: 26px 0 0; font-size: 22px; line-height: 1.35"><?php echo sw_kuenstler_html( $kue, 6 ); // phpcs:ignore ?></p>
			<?php endif; ?>
			<?php if ( $ort ) : ?>
				<p class="ein3" style="margin: 10px 0 0; font-size: 17px"><a href="<?php echo esc_url( $ort['link'] ); ?>" class="pf"><span class="t"><?php echo esc_html( $ort['n'] ); ?></span></a><span class="grau"> · <?php echo esc_html( $ort['stadt'] ); ?></span></p>
			<?php endif; ?>
		</div>
		<div class="ein3 au-aktion">
			<span class="kn<?php echo $lz['laeuft'] ? ' gelb' : ''; ?>" style="cursor: default"><?php if ( $lz['laeuft'] ) : ?><span class="punkt"></span><?php endif; ?><?php echo esc_html( $lz['rest'] ); ?></span>
			<span class="au-knoepfe">
				<button type="button" class="kn" aria-pressed="false" data-sw-merk="a:<?php echo (int) $id; ?>">Merken</button>
				<button type="button" class="kn" aria-pressed="false" data-sw-gesehen="<?php echo (int) $id; ?>" hidden>Gesehen</button>
				<?php if ( $kal ) : ?>
					<span class="kal rechts" data-sw-kal>
						<button type="button" class="kn" aria-expanded="false">Letzten Tag eintragen <span aria-hidden="true">▾</span></button>
						<span class="kal-menu" role="menu" hidden>
							<p>Ganztägig am <?php echo esc_html( wp_date( 'l, j. F Y', sw_dt( $lz['bis'] )->getTimestamp() ) ); ?>, mit Erinnerung drei Tage vorher.</p>
							<a href="<?php echo esc_attr( $kal['ics'] ); ?>" download="<?php echo esc_attr( $kal['datei'] ); ?>" role="menuitem">Apple- oder Outlook-Kalender <small>.ics</small></a>
							<a href="<?php echo esc_url( $kal['google'] ); ?>" target="_blank" rel="noopener" role="menuitem">Google Kalender <small>↗</small></a>
						</span>
					</span>
				<?php endif; ?>
				<?php if ( $quelle ) : ?><a href="<?php echo esc_url( $quelle ); ?>" target="_blank" rel="noopener" class="kn">Beim Haus ↗</a><?php endif; ?>
			</span>
		</div>
	</header>

	<div class="wrap" style="padding-top: 0; padding-bottom: 48px">
		<?php if ( $lz['vorbei'] ) : ?>
			<div class="vorbei"><span><b style="font-weight: 600">Diese Ausstellung ist beendet.</b> Sie lief <?php echo esc_html( $lz['zeitraum'] ); ?>. Die Seite bleibt als Archiv.</span><a href="<?php echo esc_url( home_url( '/ausstellungen/' ) ); ?>" class="kn voll">Was jetzt läuft →</a></div>
		<?php endif; ?>
		<dl class="fakt" style="--fk: 6">
			<div><dt>Was</dt><dd><?php echo esc_html( $was ); ?></dd></div>
			<div><dt>Wo</dt><dd><?php if ( $ort ) : ?><a href="<?php echo esc_url( $ort['link'] ); ?>" class="pf"><span class="t"><?php echo esc_html( $ort['n'] ); ?></span></a>, <?php echo esc_html( $ort['stadt'] ); ?><?php else : ?>–<?php endif; ?></dd></div>
			<div><dt>Wann</dt><dd><?php echo esc_html( $lz['zeitraum'] ); ?></dd></div>
			<div><dt>Eintritt</dt><dd><?php echo esc_html( $ort && $ort['eintritt'] ? $ort['eintritt'] : 'Beim Haus erfragen' ); ?></dd></div>
			<div><dt>Öffnungszeiten</dt><dd><?php echo esc_html( $ort && $ort['zeiten'] ? $ort['zeiten'] : 'Beim Haus erfragen' ); ?></dd></div>
			<div><dt>Adresse</dt><dd><?php echo esc_html( $ort && $ort['adr'] ? $ort['adr'] : '–' ); ?></dd></div>
		</dl>
		<p class="fakt-q"><?php if ( $quelle ) : ?><span>Quelle: <a href="<?php echo esc_url( $quelle ); ?>" target="_blank" rel="noopener"><?php echo esc_html( sw_domain( $quelle ) ); ?></a></span><?php endif; ?><span>Stand <?php echo esc_html( sw_datum_kurz( get_the_modified_date( 'Ymd' ) ) ); ?></span></p>
	</div>

	<?php if ( $bild ) : ?>
		<figure class="wrap" style="margin: 0 auto">
			<div class="bild" style="aspect-ratio: 16 / 8; background: var(--papier)"><img src="<?php echo esc_url( $bild['url'] ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>"></div>
			<figcaption class="grau" style="display: flex; justify-content: space-between; gap: 16px; margin-top: 12px; font-size: 15px"><span><?php the_title(); ?></span><span style="text-align: right; max-width: 70%"><?php echo esc_html( $bild['nachweis'] ); ?></span></figcaption>
		</figure>
	<?php endif; ?>

	<?php if ( empty( $lz['dauer'] ) ) : ?>
	<section class="wrap" style="padding-top: 72px">
		<div style="display: flex; justify-content: space-between; gap: 16px" class="lbl"><span><?php echo esc_html( $lz['von'] ? sw_datum_kurz( $lz['von'] ) : 'Ohne Startdatum' ); ?></span><span class="grau"><?php echo $lz['laeuft'] ? 'Heute' : ( $lz['kommt'] ? 'Noch nicht eröffnet' : '' ); ?></span><span><?php echo esc_html( $lz['bis'] ? sw_datum_kurz( $lz['bis'] ) : 'Ohne Enddatum' ); ?></span></div>
		<div class="au-zeit"><span style="width: <?php echo (int) $lz['prozent']; ?>%"></span><?php if ( $lz['laeuft'] && $lz['von'] && $lz['bis'] ) : ?><i style="left: <?php echo (int) $lz['prozent']; ?>%" title="Heute"></i><?php endif; ?></div>
	</section>
	<?php endif; ?>

	<section class="wrap au-body" style="padding-top: 96px; padding-bottom: 128px">
		<div>
			<p class="lbl grau" style="margin: 0 0 18px">Über die Ausstellung</p>
			<div class="au-text-lang"><?php echo $text ? wp_kses_post( wpautop( $text ) ) : '<p>Eine Beschreibung folgt.</p>'; ?></div>
		</div>
		<dl class="au-info" style="margin: 0">
			<div><dt class="lbl grau">Laufzeit</dt><dd class="num"><?php echo esc_html( $lz['zeitraum'] ); ?></dd></div>
			<?php if ( $kue ) : ?><div><dt class="lbl grau">Künstler*innen</dt><dd><?php echo sw_kuenstler_html( $kue ); // phpcs:ignore ?></dd></div><?php endif; ?>
			<?php if ( $kur ) : ?><div><dt class="lbl grau">Kuratiert von</dt><dd><?php echo esc_html( $kur ); ?></dd></div><?php endif; ?>
			<?php if ( $ort ) : ?>
				<div><dt class="lbl grau">Ort</dt><dd><a href="<?php echo esc_url( $ort['link'] ); ?>" class="pf"><span class="t"><?php echo esc_html( $ort['n'] ); ?></span></a><br><span class="grau"><?php echo esc_html( $ort['adr'] ); ?></span></dd></div>
				<div><dt class="lbl grau">Öffnungszeiten</dt><dd><?php echo esc_html( $ort['zeiten'] ? $ort['zeiten'] : 'Beim Haus erfragen' ); ?></dd></div>
				<div><dt class="lbl grau">Eintritt</dt><dd><?php echo esc_html( $ort['eintritt'] ? $ort['eintritt'] : 'Beim Haus erfragen' ); ?></dd></div>
			<?php endif; ?>
		</dl>
	</section>

	<?php if ( $mag || $presse ) : ?>
		<section class="wrap" style="padding-bottom: 128px">
			<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 24px; padding-top: 28px; border-top: 1px solid var(--ink); margin-bottom: 36px">
				<div><p class="lbl grau" style="margin: 0 0 14px">Presse und Magazin</p><h2 class="sw" style="margin: 0; font-size: 48px; line-height: 1"><?php echo sw_nob( 'Was die Kritik schreibt' ); // phpcs:ignore ?></h2></div>
				<?php if ( $presse ) : ?><p class="grau" style="margin: 0; max-width: 420px; font-size: 15px; line-height: 1.5"><?php echo count( $presse ); ?> <?php echo 1 === count( $presse ) ? 'Text' : 'Texte'; ?> über diese Ausstellung gelesen und in eigenen Worten zusammengefasst.</p><?php endif; ?>
			</div>
			<?php foreach ( $mag as $m ) : $mt = sw_text( $m ); ?>
			<a href="<?php echo esc_url( $mt['url'] ); ?>" class="au-mag" style="display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 24px; align-items: end; padding: 28px 32px; margin-bottom: 36px; background: var(--papier)">
				<span><span class="lbl" style="background: var(--gelb); padding: 5px 9px"><?php echo esc_html( $mt['rubrik'] ); ?></span><span style="display: block; margin-top: 18px; font-size: 34px; line-height: 1.05; letter-spacing: -0.02em"><span class="t"><?php echo esc_html( $mt['titel'] ); ?></span></span><span style="display: block; margin-top: 12px; font-size: 17px; line-height: 1.5; max-width: 720px"><?php echo esc_html( $mt['teaser'] ); ?></span></span>
				<span class="kn voll">Im Magazin lesen</span>
			</a>
			<?php endforeach; ?>
			<?php if ( $presse ) : ?>
			<div class="au-presse" style="display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0 40px">
				<?php foreach ( array_slice( $presse, 0, 6 ) as $s ) :
					$au = (string) get_post_meta( $s->ID, 'autor', true );
					$dt = sw_dt( (string) get_post_meta( $s->ID, 'datum', true ) );
					?>
				<article style="padding: 22px 0 26px; border-top: 1px solid var(--ink)">
					<p class="lbl" style="margin: 0"><?php echo esc_html( get_post_meta( $s->ID, 'medium', true ) ); ?></p>
					<p class="grau" style="margin: 6px 0 0; font-size: 15px"><?php echo esc_html( trim( $au . ( $dt ? ' · ' . wp_date( 'j. M Y', $dt->getTimestamp() ) : '' ), ' ·' ) ); ?></p>
					<p style="margin: 14px 0 0; font-size: 15px; line-height: 1.5"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $s->post_content ), 45, ' …' ) ); ?></p>
					<?php if ( get_post_meta( $s->ID, 'url', true ) ) : ?><a href="<?php echo esc_url( get_post_meta( $s->ID, 'url', true ) ); ?>" target="_blank" rel="noopener" class="lbl pf" style="display: inline-flex; margin-top: 14px">Zum Text ↗</a><?php endif; ?>
				</article>
				<?php endforeach; ?>
			</div>
			<?php if ( count( $presse ) > 6 ) : ?><p class="grau" style="margin: 20px 0 0; font-size: 15px">Und <?php echo count( $presse ) - 6; ?> weitere<?php echo $mag ? ', alle verglichen im Magazin.' : '.'; ?></p><?php endif; ?>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<?php if ( $buecher ) : ?>
		<section class="wrap" style="padding-bottom: 128px">
			<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 24px; padding-top: 28px; border-top: 1px solid var(--ink); margin-bottom: 36px">
				<div><p class="lbl grau" style="margin: 0 0 14px">Bücher</p><h2 class="sw" style="margin: 0; font-size: 48px; line-height: 1"><?php echo sw_nob( 'Zum Weiterlesen' ); // phpcs:ignore ?></h2></div>
				<p class="grau" style="margin: 0; max-width: 420px; font-size: 15px; line-height: 1.5">Gekauft wird am liebsten in der Buchhandlung vor Ort, der Preis ist überall gleich.</p>
			</div>
			<div class="bu-raster">
				<?php foreach ( $buecher as $b ) :
					$bt   = isset( $b['titel'] ) ? (string) $b['titel'] : '';
					if ( '' === $bt ) {
						continue;
					}
					$isbn = isset( $b['isbn'] ) ? (string) $b['isbn'] : '';
					$info = array_filter( array( $b['autor_hg'] ?? '', $b['verlag'] ?? '', $b['jahr'] ?? '', $b['umfang'] ?? ( $b['seiten'] ?? '' ), $b['preis'] ?? '' ) );
					$such = $isbn ? str_replace( '-', '', $isbn ) : $bt;
					?>
					<article class="bu-buch">
						<div class="bu-cover dunkel"><span class="lbl"><?php echo esc_html( $b['verlag'] ?? '' ); ?></span><span class="bu-ct"><?php echo esc_html( $bt ); ?></span><span class="lbl"><?php echo esc_html( $b['art'] ?? '' ); ?></span></div>
						<div style="display: flex; flex-direction: column; gap: 8px; min-width: 0">
							<?php if ( ! empty( $b['art'] ) ) : ?><span class="lbl grau"><?php echo esc_html( $b['art'] ); ?></span><?php endif; ?>
							<span style="font-size: 24px; line-height: 1.15; letter-spacing: -0.01em"><?php echo esc_html( $bt ); ?></span>
							<span class="grau" style="font-size: 15px; line-height: 1.45"><?php echo esc_html( implode( ' · ', array_map( 'strval', $info ) ) ); ?></span>
							<?php if ( $isbn ) : ?><span class="lbl grau" style="font-size: 12px">ISBN <?php echo esc_html( $isbn ); ?></span><?php endif; ?>
							<div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px">
								<a class="chip" href="<?php echo esc_url( 'https://www.genialokal.de/suche/?q=' . rawurlencode( $such ) ); ?>" target="_blank" rel="noopener">Buchhandlung vor Ort</a>
								<?php if ( $ort && $ort['web'] ) : ?><a class="chip" href="<?php echo esc_url( $ort['web'] ); ?>" target="_blank" rel="noopener">Museumsshop</a><?php endif; ?>
							</div>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $ort ) : ?>
		<div class="au-karte<?php echo $ort['bild'] ? '' : ' ohne-bild'; ?>">
			<div style="padding: 48px var(--rand) 56px; display: flex; flex-direction: column; justify-content: space-between; gap: 32px">
				<div><p class="lbl grau" style="margin: 0 0 14px">Hier zu sehen</p><h2 style="margin: 0; font-weight: 400; letter-spacing: -0.025em; font-size: 44px; line-height: 1"><?php echo esc_html( $ort['n'] ); ?></h2><p style="margin: 16px 0 0; font-size: 16px; line-height: 1.5"><?php echo esc_html( $ort['adr'] ); ?></p></div>
				<span style="display: flex; gap: 8px; flex-wrap: wrap"><a href="<?php echo esc_url( $ort['link'] ); ?>" class="kn voll">Zum Ort</a><?php $osm = sw_osm_link( $ort ); if ( $osm ) : ?><a href="<?php echo esc_url( $osm ); ?>" class="kn" target="_blank" rel="noopener">Auf der Karte ↗</a><?php endif; ?></span>
			</div>
			<?php if ( $ort['bild'] ) : ?><div class="bild au-karte-bild"><img src="<?php echo esc_url( $ort['bild']['url'] ); ?>" alt="<?php echo esc_attr( $ort['n'] ); ?>" loading="lazy"></div><?php endif; ?>
		</div>
	<?php endif; ?>

	<section class="wrap" style="padding-top: 128px; padding-bottom: 72px">
		<p class="lbl grau" style="margin: 0 0 14px">Kalender</p>
		<h2 class="sw" style="margin: 0 0 28px; font-size: 56px; line-height: 1"><?php echo sw_nob( 'Termine zur Ausstellung' ); // phpcs:ignore ?></h2>
		<?php if ( $termine ) : foreach ( $termine as $t ) :
			$beg = get_post_meta( $t->ID, 'beginn', true );
			?>
			<a href="<?php echo esc_url( get_permalink( $t ) ); ?>" class="au-ev">
				<span><span class="lbl" style="display: block"><?php echo esc_html( sw_tag_kurz( $beg ) ); ?></span><span class="num grau" style="display: block; margin-top: 4px; font-size: 15px"><?php echo esc_html( sw_uhrzeit( $beg ) ? sw_uhrzeit( $beg ) : 'ganztägig' ); ?></span></span>
				<span class="bild"><?php if ( $bild ) : ?><img src="<?php echo esc_url( $bild['url'] ); ?>" alt="" loading="lazy"><?php endif; ?></span>
				<span><span style="display: block; font-size: 24px; line-height: 1.15"><span class="t"><?php echo esc_html( get_the_title( $t ) ); ?></span></span><span class="lbl grau" style="display: block; margin-top: 8px"><?php echo esc_html( sw_termin_typ( $t->ID ) ); ?></span></span>
			</a>
		<?php endforeach; else : ?>
			<p class="grau" style="margin: 0; padding: 22px 0; border-top: 1px solid var(--linie); font-size: 17px">Zu dieser Ausstellung sind gerade keine Führungen oder Gespräche eingetragen.</p>
		<?php endif; ?>
	</section>

	<?php if ( $mehr ) : ?>
		<section class="wrap" style="padding-top: 72px; padding-bottom: 152px">
			<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: baseline; gap: 12px 16px; margin-bottom: 32px; border-top: 1px solid var(--ink); padding-top: 28px">
				<h2 class="sw" style="margin: 0; font-size: 44px; line-height: 1"><?php echo sw_nob( $mehr_titel ); // phpcs:ignore ?></h2>
				<a href="<?php echo esc_url( home_url( '/ausstellungen/' ) ); ?>" class="lbl pf">Alle Ausstellungen</a>
			</div>
			<div class="au-mehr">
				<?php foreach ( $mehr as $mid ) :
					$mo = sw_ort( get_post_meta( $mid, 'ort', true ) );
					$mb = sw_ausst_bild( $mid, $mo );
					$ml = sw_laufzeit( $mid );
					?>
					<a href="<?php echo esc_url( get_permalink( $mid ) ); ?>" style="display: flex; flex-direction: column; gap: 12px">
						<span class="bild" style="aspect-ratio: 4 / 3"><?php if ( $mb ) : ?><img src="<?php echo esc_url( $mb['url'] ); ?>" alt="" loading="lazy"><?php else : ?><span class="ersatz"><span class="lbl"><?php echo esc_html( $mo ? $mo['stadt'] : '' ); ?></span><span class="sw" style="font-size: 72px; align-self: flex-end"><?php echo sw_nob( mb_strtoupper( mb_substr( $mo && $mo['stadt'] ? $mo['stadt'] : get_the_title( $mid ), 0, 1 ) ) ); // phpcs:ignore ?></span></span><?php endif; ?></span>
						<span class="lbl grau num"><?php echo esc_html( $ml['zeitraum'] ); ?></span>
						<span style="font-size: 24px; line-height: 1.12; letter-spacing: -0.015em"><span class="t"><?php echo esc_html( get_the_title( $mid ) ); ?></span></span>
						<span class="grau" style="font-size: 15px"><?php echo esc_html( $mo ? $mo['n'] : '' ); ?></span>
					</a>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>
	<?php
endwhile;

get_footer();
