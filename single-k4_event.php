<?php
/**
 * Einzelseite Termin (nach Termin.dc.html).
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$id    = get_the_ID();
	$beg   = (string) get_post_meta( $id, 'beginn', true );
	$end   = (string) get_post_meta( $id, 'ende', true );
	$d     = sw_dt( $beg );
	$de    = sw_dt( $end );
	$zeit  = sw_uhrzeit( $beg );
	$mehrt = $de && $d && $de->format( 'Ymd' ) > $d->format( 'Ymd' );
	$ort   = sw_ort( get_post_meta( $id, 'ort', true ) );
	$typ   = sw_termin_typ( $id );
	$link  = esc_url_raw( (string) get_post_meta( $id, 'link', true ) );
	$aid   = (int) get_post_meta( $id, 'ausstellung', true );
	$au    = ( $aid && 'publish' === get_post_status( $aid ) ) ? $aid : 0;
	$text  = trim( get_the_content() );
	$vorbei = $d && ( $de ? $de : $d )->format( 'Ymd' ) < sw_heute();

	$wann = $d ? wp_date( 'l, j. F Y', $d->getTimestamp() ) . ( $zeit ? ', ' . $zeit : '' ) : 'Datum folgt';
	if ( $mehrt ) {
		$wann = sw_datum_kurz( $beg ) . ' bis ' . sw_datum_kurz( $end ) . ( $zeit ? ', ab ' . $zeit : '' );
	}

	$kal = null;
	if ( $d && ! $vorbei ) {
		if ( $zeit ) {
			$kal = sw_kalender( 'termin-' . $id, get_the_title(), $d, $de && $de > $d ? $de : $d->modify( '+2 hours' ), false, $ort ? $ort['n'] . ', ' . $ort['adr'] : '', $typ, get_permalink() );
		} else {
			$kal = sw_kalender( 'termin-' . $id, get_the_title(), $d, ( $de ? $de : $d )->modify( '+1 day' ), true, $ort ? $ort['n'] . ', ' . $ort['adr'] : '', $typ, get_permalink() );
		}
	}

	$weitere = sw_termine( $ort && $ort['stadt'] ? array( 'ort' => array_map( 'strval', sw_orte_in( $ort['stadt'] ) ) ) : array(), 6, $id );
	$weitere_titel = $ort && $ort['stadt'] ? 'Mehr in ' . $ort['stadt'] : 'Weitere Termine';
	?>
	<header class="wrap te-kopf" style="padding-top: 72px; padding-bottom: 96px">
		<div class="te-datum ein">
			<?php if ( $d ) : ?>
				<span class="lbl" style="display: block"><?php echo esc_html( wp_date( 'l', $d->getTimestamp() ) ); ?></span>
				<span class="sw num" style="display: block; margin-top: 10px; font-size: 128px; line-height: .86"><?php echo esc_html( $d->format( 'j' ) ); ?></span>
				<span style="display: block; margin-top: 12px; font-size: 22px"><?php echo esc_html( wp_date( 'F Y', $d->getTimestamp() ) ); ?></span>
				<span class="num" style="display: block; margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--linie); font-size: 22px"><?php echo esc_html( $zeit ? $zeit : 'ganztägig' ); ?></span>
				<?php if ( $mehrt ) : ?><span class="grau" style="display: block; margin-top: 6px; font-size: 15px">bis <?php echo esc_html( sw_datum_kurz( $end ) ); ?></span><?php endif; ?>
			<?php else : ?>
				<span class="lbl" style="display: block">Datum folgt</span>
			<?php endif; ?>
		</div>
		<div>
			<p class="lbl ein" style="margin: 0; display: flex; flex-wrap: wrap; gap: 14px"><a href="<?php echo esc_url( home_url( '/kalender/' ) ); ?>" class="grau">Kalender</a><span class="grau">/</span><span><?php echo esc_html( $typ ); ?></span><?php if ( $ort && $ort['stadt'] ) : ?><span class="grau"><?php echo esc_html( $ort['stadt'] ); ?></span><?php endif; ?></p>
			<h1 class="h1m ein2" style="margin: 26px 0 0; font-weight: 400; letter-spacing: -0.025em; font-size: clamp(46px, 5vw, 88px); line-height: .96; overflow-wrap: anywhere"><?php the_title(); ?></h1>
			<?php if ( $ort ) : ?>
				<p class="ein3" style="margin: 24px 0 0; font-size: 19px"><a href="<?php echo esc_url( $ort['link'] ); ?>" class="pf"><span class="t"><?php echo esc_html( $ort['n'] ); ?></span></a><span class="grau"> · <?php echo esc_html( $ort['stadt'] ); ?></span></p>
			<?php endif; ?>
			<span class="ein3" style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: 36px">
				<button type="button" class="kn" aria-pressed="false" data-sw-merk="e:<?php echo (int) $id; ?>">Merken</button>
				<?php if ( $kal ) : ?>
					<span class="kal" data-sw-kal>
						<button type="button" class="kn" aria-expanded="false">In meinen Kalender <span aria-hidden="true">▾</span></button>
						<span class="kal-menu" role="menu" hidden>
							<a href="<?php echo esc_attr( $kal['ics'] ); ?>" download="<?php echo esc_attr( $kal['datei'] ); ?>" role="menuitem">Apple- oder Outlook-Kalender <small>.ics</small></a>
							<a href="<?php echo esc_url( $kal['google'] ); ?>" target="_blank" rel="noopener" role="menuitem">Google Kalender <small>↗</small></a>
						</span>
					</span>
				<?php endif; ?>
				<?php if ( $link ) : ?><a href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener" class="kn">Beim Veranstalter ↗</a><?php endif; ?>
			</span>
		</div>
	</header>

	<div class="wrap" style="padding-top: 0; padding-bottom: 56px">
		<dl class="fakt" style="--fk: 5">
			<div><dt>Was</dt><dd><?php echo esc_html( $typ . ( $au ? ' zur Ausstellung „' . get_the_title( $au ) . '“' : '' ) ); ?></dd></div>
			<div><dt>Wann</dt><dd><?php echo esc_html( $wann ); ?></dd></div>
			<div><dt>Wo</dt><dd><?php if ( $ort ) : ?><a href="<?php echo esc_url( $ort['link'] ); ?>" class="pf"><span class="t"><?php echo esc_html( $ort['n'] ); ?></span></a>, <?php echo esc_html( $ort['stadt'] ); ?><?php else : ?>–<?php endif; ?></dd></div>
			<div><dt>Adresse</dt><dd><?php echo esc_html( $ort && $ort['adr'] ? $ort['adr'] : '–' ); ?></dd></div>
			<div><dt>Eintritt</dt><dd><?php echo esc_html( $ort && $ort['eintritt'] ? $ort['eintritt'] : 'Beim Veranstalter erfragen' ); ?></dd></div>
		</dl>
		<p class="fakt-q"><?php if ( $link ) : ?><span>Quelle: <a href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener"><?php echo esc_html( sw_domain( $link ) ); ?></a></span><?php endif; ?><span>Stand <?php echo esc_html( sw_datum_kurz( get_the_modified_date( 'Ymd' ) ) ); ?></span><?php if ( $vorbei ) : ?><span style="color: #000; font-weight: 600">Dieser Termin ist vorbei</span><?php endif; ?></p>
	</div>

	<section class="wrap te-body" style="padding-bottom: 112px">
		<div>
			<p class="lbl grau" style="margin: 0 0 18px">Worum es geht</p>
			<div class="au-text-lang"><?php echo $text ? wp_kses_post( wpautop( $text ) ) : '<p>Mehr dazu beim Veranstalter.</p>'; ?></div>
		</div>
		<dl class="te-info">
			<div><dt class="lbl grau">Wann</dt><dd><?php echo esc_html( $wann ); ?></dd></div>
			<?php if ( $ort ) : ?><div><dt class="lbl grau">Wo</dt><dd><a href="<?php echo esc_url( $ort['link'] ); ?>" class="pf"><span class="t"><?php echo esc_html( $ort['n'] ); ?></span></a><br><span class="grau"><?php echo esc_html( $ort['adr'] ); ?></span></dd></div><?php endif; ?>
			<div><dt class="lbl grau">Art</dt><dd><?php echo esc_html( $typ ); ?></dd></div>
			<div><dt class="lbl grau">Eintritt</dt><dd><?php echo esc_html( $ort && $ort['eintritt'] ? $ort['eintritt'] : 'Beim Veranstalter erfragen' ); ?></dd></div>
		</dl>
	</section>

	<?php if ( $au ) :
		$ao = sw_ort( get_post_meta( $au, 'ort', true ) );
		$ab = sw_ausst_bild( $au, $ao );
		$al = sw_laufzeit( $au );
		?>
		<section class="wrap" style="padding-bottom: 128px">
			<a href="<?php echo esc_url( get_permalink( $au ) ); ?>" class="te-ausst">
				<span class="bild" style="aspect-ratio: 3 / 2"><?php if ( $ab ) : ?><img src="<?php echo esc_url( $ab['url'] ); ?>" alt="" loading="lazy"><?php else : ?><span class="ersatz"><span class="lbl">Ausstellung</span><span class="sw" style="font-size: 96px; align-self: flex-end"><?php echo sw_nob( mb_strtoupper( mb_substr( get_the_title( $au ), 0, 1 ) ) ); // phpcs:ignore ?></span></span><?php endif; ?></span>
				<span>
					<span class="lbl grau" style="display: block">Zur Ausstellung</span>
					<span style="display: block; margin-top: 18px; font-weight: 400; letter-spacing: -0.025em; font-size: 44px; line-height: 1"><span class="t"><?php echo esc_html( get_the_title( $au ) ); ?></span></span>
					<span style="display: block; margin-top: 16px; font-size: 18px"><?php echo esc_html( wp_strip_all_tags( sw_kuenstler_html( sw_kuenstler( $au ), 6 ) ) ); ?></span>
					<span class="lbl num" style="display: flex; gap: 12px; align-items: center; margin-top: 22px"><span><?php echo esc_html( $al['zeitraum'] ); ?></span><span style="background: <?php echo $al['laeuft'] ? 'var(--gelb)' : 'transparent'; ?>; padding: 4px 8px"><?php echo esc_html( $al['rest'] ); ?></span></span>
					<?php if ( $ab && $ab['nachweis'] ) : ?><span class="grau" style="display: block; margin-top: 12px; font-size: 14px"><?php echo esc_html( $ab['nachweis'] ); ?></span><?php endif; ?>
					<span class="kn" style="margin-top: 28px">Zur Ausstellung</span>
				</span>
			</a>
		</section>
	<?php endif; ?>

	<?php if ( $ort ) : ?>
		<?php $ort_bild = $ort['bild'] && ! ( $au && isset( $ab ) && $ab && $ab['url'] === $ort['bild']['url'] ); ?>
		<div class="te-karte<?php echo $ort_bild ? '' : ' ohne-bild'; ?>">
			<div style="padding: 48px var(--rand) 56px; display: flex; flex-direction: column; justify-content: space-between; gap: 32px">
				<div><p class="lbl grau" style="margin: 0 0 14px">So kommen Sie hin</p><h2 style="margin: 0; font-weight: 400; letter-spacing: -0.025em; font-size: 44px; line-height: 1"><?php echo esc_html( $ort['n'] ); ?></h2><p style="margin: 16px 0 0; font-size: 16px; line-height: 1.5"><?php echo esc_html( $ort['adr'] ); ?></p><?php if ( $ort['zeiten'] ) : ?><p class="grau" style="margin: 10px 0 0; font-size: 15px; line-height: 1.5"><?php echo esc_html( $ort['zeiten'] ); ?></p><?php endif; ?></div>
				<span style="display: flex; gap: 8px; flex-wrap: wrap"><a href="<?php echo esc_url( $ort['link'] ); ?>" class="kn voll">Zum Ort</a><?php $osm = sw_osm_link( $ort ); if ( $osm ) : ?><a href="<?php echo esc_url( $osm ); ?>" class="kn" target="_blank" rel="noopener">Auf der Karte ↗</a><?php endif; ?></span>
			</div>
			<?php if ( $ort_bild ) : ?><div class="bild au-karte-bild"><img src="<?php echo esc_url( $ort['bild']['url'] ); ?>" alt="<?php echo esc_attr( $ort['n'] ); ?>" loading="lazy"></div><?php endif; ?>
		</div>
	<?php endif; ?>

	<section class="wrap" style="padding-top: 128px; padding-bottom: 152px">
		<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: baseline; gap: 12px 16px; margin-bottom: 28px">
			<div><p class="lbl grau" style="margin: 0 0 14px">Kalender</p><h2 class="sw" style="margin: 0; font-size: 56px; line-height: 1"><?php echo sw_nob( $weitere_titel ); // phpcs:ignore ?></h2></div>
			<a href="<?php echo esc_url( home_url( '/kalender/' ) ); ?>" class="lbl pf">Ganzer Kalender</a>
		</div>
		<?php if ( $weitere ) : foreach ( $weitere as $w ) :
			$wb = get_post_meta( $w->ID, 'beginn', true );
			$wo = sw_ort( get_post_meta( $w->ID, 'ort', true ) );
			?>
			<a href="<?php echo esc_url( get_permalink( $w ) ); ?>" class="te-ev">
				<span><span class="lbl" style="display: block"><?php echo esc_html( sw_tag_kurz( $wb ) ); ?></span><span class="num grau" style="display: block; margin-top: 4px; font-size: 15px"><?php echo esc_html( sw_uhrzeit( $wb ) ? sw_uhrzeit( $wb ) : 'ganztägig' ); ?></span></span>
				<span><span style="display: block; font-size: 24px; line-height: 1.15"><span class="t"><?php echo esc_html( get_the_title( $w ) ); ?></span></span><span class="grau" style="display: block; margin-top: 6px; font-size: 15px"><?php echo esc_html( $wo ? $wo['n'] : '' ); ?></span></span>
				<span class="lbl grau"><?php echo esc_html( sw_termin_typ( $w->ID ) ); ?></span>
			</a>
		<?php endforeach; else : ?>
			<p class="grau" style="margin: 0; padding: 22px 0; border-top: 1px solid var(--linie); font-size: 17px">Keine weiteren Termine eingetragen.</p>
		<?php endif; ?>
	</section>
	<?php
endwhile;

get_footer();
