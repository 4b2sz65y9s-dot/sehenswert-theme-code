<?php
/**
 * Einzelseite Künstler*in (nach Person.dc.html): Fakten aus Verknüpfungen.
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$id    = get_the_ID();
	$name  = html_entity_decode( get_the_title(), ENT_QUOTES, 'UTF-8' );
	$d     = sw_kue_daten( $id );
	$text  = trim( get_the_content() );
	$wohn  = trim( (string) get_post_meta( $id, 'wohnort', true ) );
	$web   = esc_url_raw( (string) get_post_meta( $id, 'website', true ) );
	$insta = esc_url_raw( (string) get_post_meta( $id, 'instagram', true ) );
	$n_a   = count( $d['aktuell'] ) + count( $d['frueher'] );
	$n_w   = count( $d['werke'] );
	$jahre = array();
	foreach ( $d['werke'] as $wid ) {
		$j = (string) get_post_meta( $wid, 'ausgabe', true );
		if ( $j ) {
			$jahre[ $j ] = true;
		}
	}
	ksort( $jahre );

	// Zeile und Satz.
	$zeile = array();
	if ( $jahre ) {
		$zeile[] = 'Skulptur Projekte ' . implode( ', ', array_keys( $jahre ) );
	}
	if ( $wohn ) {
		$zeile[] = $wohn;
	}
	$satz = array();
	if ( $d['jetzt'] ) {
		$erste  = $d['aktuell'][0];
		$o      = sw_ort( (int) get_post_meta( $erste['id'], 'ort', true ) );
		$satz[] = 'Gerade zu sehen' . ( $o ? ' in ' . $o['n'] . ( $o['stadt'] ? ', ' . $o['stadt'] : '' ) : '' ) . ( $d['jetzt'] > 1 ? ( 2 === $d['jetzt'] ? ' und an einem weiteren Ort' : ' und an ' . ( $d['jetzt'] - 1 ) . ' weiteren Orten' ) : '' ) . '.';
	} elseif ( $d['aktuell'] ) {
		$satz[] = 'Demnächst in einer Ausstellung zu sehen.';
	}
	if ( $n_w ) {
		$satz[] = $n_w . ( 1 === $n_w ? ' Werk' : ' Werke' ) . ' für die Skulptur Projekte in Münster' . ( count( $d['werke'] ) - count( array_filter( $d['werke'], 'sw_kue_werk_da' ) ) === $n_w ? ', heute nicht mehr vor Ort.' : '.' );
	}
	if ( ! $satz && $n_a ) {
		$satz[] = $n_a . ( 1 === $n_a ? ' Ausstellung' : ' Ausstellungen' ) . ' bei SEHENSWERT.';
	}
	$lekt = array();
	foreach ( $d['lekt'] as $lid ) {
		$lekt[] = array(
			'titel'  => html_entity_decode( get_the_title( $lid ), ENT_QUOTES, 'UTF-8' ),
			'url'    => (string) get_post_meta( $lid, 'url', true ),
			'medium' => (string) get_post_meta( $lid, 'medium', true ),
			'datum'  => (string) get_post_meta( $lid, 'datum', true ),
		);
	}
	usort( $lekt, 'sw_kue_lekt_sort' );
	$nachbarn = sw_kue_nachbarn( $id );
	?>
	<header class="wrap kue-kopf" style="display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 48px; align-items: end; padding-top: 72px; padding-bottom: 56px">
		<div>
			<p class="lbl ein" style="margin: 0; display: flex; gap: 14px; flex-wrap: wrap"><a href="<?php echo esc_url( home_url( '/kuenstler/' ) ); ?>" class="grau">Künstler*innen</a><?php if ( $zeile ) : ?><span class="grau">/</span><span><?php echo esc_html( implode( ' · ', $zeile ) ); ?></span><?php endif; ?></p>
			<h1 class="sw ein2" style="margin: 26px 0 0; font-size: clamp(48px, 6.6vw, 112px); line-height: .92"><?php echo sw_nob( $name ); // phpcs:ignore ?></h1>
			<?php if ( $satz ) : ?><p class="ein3" style="margin: 28px 0 0; max-width: 680px; font-size: 21px; line-height: 1.5"><?php echo esc_html( implode( ' ', $satz ) ); ?></p><?php endif; ?>
			<?php if ( $text ) : ?><div class="ein3 ort-text" style="max-width: 680px"><?php echo wp_kses_post( wpautop( $text ) ); ?></div><?php endif; ?>
		</div>
		<div class="ein3" style="display: flex; flex-direction: column; align-items: flex-end; gap: 14px">
			<?php if ( $d['jetzt'] ) : ?><span class="kn gelb" style="cursor: default"><span class="punkt"></span>Gerade zu sehen</span><?php endif; ?>
			<span style="display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end">
				<?php if ( $web ) : ?><a href="<?php echo esc_url( $web ); ?>" target="_blank" rel="noopener" class="kn">Website ↗</a><?php endif; ?>
				<?php if ( $insta ) : ?><a href="<?php echo esc_url( $insta ); ?>" target="_blank" rel="noopener" class="kn">Instagram ↗</a><?php endif; ?>
				<?php if ( $n_w ) : ?><a href="<?php echo esc_url( home_url( '/skulptur-projekte-2027/#werk-' . (int) $d['werke'][0] ) ); ?>" class="kn">◇ Auf der Karte</a><?php endif; ?>
			</span>
		</div>
	</header>

	<div class="wrap" style="padding-bottom: 72px">
		<dl class="fakt" style="--fk: 4">
			<div><dt>Jetzt zu sehen</dt><dd><?php echo $d['jetzt'] ? esc_html( $d['jetzt'] . ( 1 === $d['jetzt'] ? ' Ausstellung' : ' Ausstellungen' ) ) : 'Gerade nicht'; ?></dd></div>
			<div><dt>Ausstellungen</dt><dd><?php echo esc_html( $n_a ? (string) $n_a : '–' ); ?></dd></div>
			<div><dt>Im Stadtraum</dt><dd><?php echo esc_html( $n_w ? $n_w . ( 1 === $n_w ? ' Werk' : ' Werke' ) : '–' ); ?></dd></div>
			<div><dt>Texte</dt><dd><?php echo esc_html( $lekt ? (string) count( $lekt ) : '–' ); ?></dd></div>
		</dl>
		<p class="fakt-q"><span>Zusammengestellt aus Ausstellungen, Werken und Texten bei SEHENSWERT</span><span>Stand <?php echo esc_html( sw_datum_kurz( sw_heute() ) ); ?></span></p>
	</div>

	<?php if ( $d['aktuell'] ) : ?>
	<section class="wrap" style="padding-bottom: 104px">
		<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: end; gap: 12px 24px; margin-bottom: 32px; border-top: 1px solid var(--ink); padding-top: 28px">
			<h2 class="sw" style="margin: 0; font-size: 56px; line-height: 1"><?php echo sw_nob( 'Ausstellungen' ); // phpcs:ignore ?></h2>
			<span class="lbl grau"><?php echo esc_html( $d['jetzt'] ? $d['jetzt'] . ' laufen gerade' : 'Demnächst' ); ?></span>
		</div>
		<div class="ps-raster">
			<?php
			foreach ( $d['aktuell'] as $x ) :
				$aid = $x['id'];
				$lz  = $x['lz'];
				$o   = sw_ort( (int) get_post_meta( $aid, 'ort', true ) );
				$b   = sw_ausst_bild( $aid, $o );
				$mit = array();
				foreach ( sw_kuenstler( $aid ) as $k ) {
					if ( sw_kue_norm( $k['n'] ) !== sw_kue_norm( $name ) ) {
						$mit[] = $k['n'];
					}
				}
				$titel = html_entity_decode( get_the_title( $aid ), ENT_QUOTES, 'UTF-8' );
				?>
			<a class="ps-ak" href="<?php echo esc_url( get_permalink( $aid ) ); ?>">
				<span class="bild"><?php if ( $b ) : ?><img src="<?php echo esc_url( $b['url'] ); ?>" alt="<?php echo esc_attr( $titel ); ?>" loading="lazy"><?php else : ?><span class="ps-ini"><?php echo esc_html( mb_substr( $titel, 0, 1 ) ); ?></span><?php endif; ?></span>
				<?php if ( $b && $b['nachweis'] ) : ?><span class="grau" style="font-size: 13px; line-height: 1.4"><?php echo esc_html( $b['nachweis'] ); ?></span><?php endif; ?>
				<span class="lbl" style="display: flex; justify-content: space-between; gap: 10px"><span><?php echo esc_html( $o ? $o['n'] : '' ); ?></span><span class="num" style="background: <?php echo $lz['laeuft'] ? 'var(--gelb)' : 'transparent'; ?>; padding: 2px 6px"><?php echo esc_html( $lz['rest'] ); ?></span></span>
				<span style="font-size: 23px; line-height: 1.12; letter-spacing: -0.01em"><?php echo esc_html( $titel ); ?></span>
				<span class="grau" style="font-size: 15px"><?php echo esc_html( $lz['zeitraum'] . ( $o && $o['stadt'] ? ' · ' . $o['stadt'] : '' ) ); ?></span>
				<?php if ( $mit ) : ?><span class="grau" style="font-size: 15px; line-height: 1.4">Mit <?php echo esc_html( implode( ', ', array_slice( $mit, 0, 4 ) ) . ( count( $mit ) > 4 ? ' u. a.' : '' ) ); ?></span><?php endif; ?>
			</a>
			<?php endforeach; ?>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( $d['termine'] ) : ?>
	<section class="wrap" style="padding-bottom: 104px">
		<p class="lbl grau" style="margin: 0 0 14px">Kalender</p>
		<h2 class="sw" style="margin: 0 0 24px; font-size: 48px; line-height: 1"><?php echo sw_nob( 'Termine dazu' ); // phpcs:ignore ?></h2>
		<div style="border-top: 1px solid var(--ink)">
			<?php
			foreach ( $d['termine'] as $eid ) :
				$b   = (string) get_post_meta( $eid, 'beginn', true );
				$o   = sw_ort( (int) get_post_meta( $eid, 'ort', true ) );
				$uhr = sw_uhrzeit( $b );
				?>
			<a class="ps-zeile" href="<?php echo esc_url( get_permalink( $eid ) ); ?>">
				<span class="lbl num"><?php echo esc_html( sw_tag_kurz( $b ) . ( $uhr ? ', ' . $uhr . ' Uhr' : '' ) ); ?></span>
				<span style="font-size: 21px; line-height: 1.2; letter-spacing: -0.01em"><?php echo esc_html( html_entity_decode( get_the_title( $eid ), ENT_QUOTES, 'UTF-8' ) ); ?></span>
				<span class="grau" style="font-size: 15px; line-height: 1.4"><?php echo esc_html( $o ? $o['n'] . ( $o['stadt'] ? ', ' . $o['stadt'] : '' ) : '' ); ?></span>
			</a>
			<?php endforeach; ?>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( $d['werke'] ) : ?>
	<section class="wrap" style="padding-bottom: 104px">
		<div class="ps-zwei">
			<div>
				<p class="lbl grau" style="margin: 0 0 14px">Skulptur Projekte · Stadtraum</p>
				<h2 class="sw" style="margin: 0 0 28px; font-size: 48px; line-height: 1"><?php echo sw_nob( 'Werke in Münster' ); // phpcs:ignore ?></h2>
				<div class="ps-werke">
					<?php
					foreach ( $d['werke'] as $wid ) :
						$wb  = sw_bild( get_post_thumbnail_id( $wid ) );
						$wt  = trim( html_entity_decode( get_the_title( $wid ), ENT_QUOTES, 'UTF-8' ), '„“"' );
						$da  = sw_kue_werk_da( $wid );
						$unt = array_filter( array( (string) get_post_meta( $wid, 'ausgabe', true ), (string) get_post_meta( $wid, 'standort', true ), $da ? '' : 'nicht mehr vor Ort' ) );
						?>
					<div class="ps-werk">
						<div class="bild"><?php if ( $wb ) : ?><img src="<?php echo esc_url( $wb['url'] ); ?>" alt="<?php echo esc_attr( $wt ); ?>" loading="lazy"><?php else : ?><span class="ps-ini"><?php echo esc_html( mb_substr( $wt, 0, 1 ) ); ?></span><?php endif; ?></div>
						<?php if ( $wb && $wb['nachweis'] ) : ?><span class="grau" style="font-size: 13px; line-height: 1.4"><?php echo esc_html( $wb['nachweis'] ); ?></span><?php endif; ?>
						<span style="font-size: 20px; line-height: 1.15"><?php echo esc_html( $wt ); ?></span>
						<span class="grau" style="font-size: 15px; line-height: 1.4"><?php echo esc_html( implode( ' · ', $unt ) ); ?></span>
						<div><a href="<?php echo esc_url( home_url( '/skulptur-projekte-2027/#werk-' . (int) $wid ) ); ?>" class="kn">◇ Auf der Karte</a></div>
					</div>
					<?php endforeach; ?>
				</div>
			</div>
			<div>
				<p class="grau" style="margin: 0; font-size: 15px; line-height: 1.55">Seit 1977 laden die Skulptur Projekte alle zehn Jahre Künstler*innen nach Münster ein. Manche Arbeiten sind geblieben und stehen bis heute in der Stadt, andere waren nur für einen Sommer da.</p>
				<a href="<?php echo esc_url( home_url( '/skulptur-projekte-2027/' ) ); ?>" class="kn" style="margin-top: 20px">Skulptur Projekte 2027 →</a>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( $d['frueher'] || $lekt ) : ?>
	<section class="wrap" style="padding-top: 32px; padding-bottom: 32px">
		<div class="ps-zwei">
			<div>
				<?php if ( $d['frueher'] ) : ?>
				<p class="lbl grau" style="margin: 0 0 14px">Frühere Ausstellungen</p>
				<div style="border-top: 1px solid var(--ink)">
					<?php
					foreach ( array_slice( $d['frueher'], 0, 12 ) as $x ) :
						$o = sw_ort( (int) get_post_meta( $x['id'], 'ort', true ) );
						?>
					<a href="<?php echo esc_url( get_permalink( $x['id'] ) ); ?>" style="display: block; padding: 16px 0; border-bottom: 1px solid var(--linie)"><span style="font-size: 19px; line-height: 1.25"><?php echo esc_html( html_entity_decode( get_the_title( $x['id'] ), ENT_QUOTES, 'UTF-8' ) ); ?></span><span class="grau" style="display: block; font-size: 15px; margin-top: 4px"><?php echo esc_html( ( $o ? $o['n'] . ' · ' : '' ) . $x['lz']['zeitraum'] ); ?></span></a>
					<?php endforeach; ?>
				</div>
				<?php endif; ?>
			</div>
			<div>
				<?php if ( $lekt ) : ?>
				<p class="lbl grau" style="margin: 0 0 14px">Lektüre · <?php echo (int) count( $lekt ); ?></p>
				<div style="border-top: 1px solid var(--ink)">
					<?php foreach ( array_slice( $lekt, 0, 10 ) as $l ) : ?>
					<a href="<?php echo esc_url( $l['url'] ); ?>" target="_blank" rel="noopener" style="display: block; padding: 16px 0; border-bottom: 1px solid var(--linie)"><span class="lbl grau" style="display: block; margin-bottom: 6px"><?php echo esc_html( trim( $l['medium'] . ( $l['datum'] ? ' · ' . substr( $l['datum'], 0, 4 ) : '' ), ' ·' ) ); ?></span><span style="font-size: 17px; line-height: 1.3"><?php echo esc_html( $l['titel'] ); ?> ↗</span></a>
					<?php endforeach; ?>
				</div>
				<p class="grau" style="margin: 14px 0 0; font-size: 14px; line-height: 1.5">Links zu Texten anderer Medien. Zusammenfassungen in eigenen Worten stehen auf der Seite <a href="<?php echo esc_url( home_url( '/skulptur-projekte-2027/#lektuere' ) ); ?>" style="text-decoration: underline">Skulptur Projekte</a>.</p>
				<?php endif; ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<section class="wrap" style="padding-top: 72px; padding-bottom: 128px">
		<?php if ( $nachbarn ) : ?><p class="lbl grau" style="margin: 0 0 18px">Gemeinsam ausgestellt mit</p><?php endif; ?>
		<div style="display: flex; flex-wrap: wrap; gap: 8px">
			<?php foreach ( $nachbarn as $nid ) : ?><a href="<?php echo esc_url( get_permalink( $nid ) ); ?>" class="chip"><?php echo esc_html( html_entity_decode( get_the_title( $nid ), ENT_QUOTES, 'UTF-8' ) ); ?></a><?php endforeach; ?>
			<a href="<?php echo esc_url( home_url( '/kuenstler/' ) ); ?>" class="chip">Alle Künstler*innen →</a>
		</div>
	</section>
	<?php
endwhile;

get_footer();
