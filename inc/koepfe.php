<?php
/**
 * Eigene Köpfe der Rubrik-Übersichten (Dirk 31.12.2026: mehr Abwechslung).
 * Jeder Kopf lässt sich einzeln abschalten: Option sw_koepfe_aus = array( 'ausstellungen', 'kalender', 'orte', 'kuenstler' ).
 * Abgeschaltet zeigt die Seite wieder den alten, einheitlichen Kopf.
 */

defined( 'ABSPATH' ) || exit;

/** Ist der eigene Kopf dieser Rubrik eingeschaltet? */
function sw_kopf_an( $name ) {
	return ! in_array( $name, (array) get_option( 'sw_koepfe_aus', array() ), true );
}

/** Ausstellungen: Bildband über die ganze Breite, Titel liegt auf den Bildern. */
function sw_kopf_ausstellungen( $karten, $n ) {
	$wahl = array();
	foreach ( $karten as $k ) {
		if ( 'laufend' !== $k['zeit'] || ! $k['bild'] || 0 === strpos( (string) $k['bild']['nachweis'], 'Bild zeigt das Haus' ) ) {
			continue;
		}
		$wahl[] = $k;
	}
	if ( count( $wahl ) < 3 ) {
		return false;
	}
	// Täglich neu gemischt, damit der Kopf nicht immer gleich aussieht.
	mt_srand( (int) wp_date( 'Ymd' ) );
	shuffle( $wahl );
	mt_srand();
	$wahl  = array_slice( $wahl, 0, 5 );
	$breit = array( 3, 2, 2, 3, 2 );
	?>
	<section class="kp-band" aria-label="Gerade zu sehen">
		<div class="kp-band-reihe">
			<?php foreach ( $wahl as $i => $k ) : ?>
			<a href="<?php echo esc_url( $k['link'] ); ?>" class="kp-band-k" style="flex-grow: <?php echo (int) $breit[ $i ]; ?>">
				<img src="<?php echo esc_url( $k['bild']['url'] ); ?>" alt="" <?php echo $i > 1 ? 'loading="lazy"' : ''; ?>>
				<span class="kp-band-t"><span class="lbl"><?php echo esc_html( $k['ort'] ? $k['ort']['stadt'] : '' ); ?></span><?php echo esc_html( $k['titel'] ); ?></span>
			</a>
			<?php endforeach; ?>
		</div>
		<div class="kp-band-titel wrap">
			<p class="lbl ein" style="margin: 0 0 16px"><span class="num"><?php echo (int) $n['laufend']; ?></span> laufen gerade · <span class="num"><?php echo (int) $n['bald']; ?></span> enden bald · <span class="num"><?php echo (int) $n['kommt']; ?></span> kommen noch</p>
			<h1 class="sw ein2" style="margin: 0; font-weight: 400; font-size: clamp(64px, 9vw, 160px); line-height: .86"><?php echo sw_nob( 'Ausstellungen' ); // phpcs:ignore ?></h1>
		</div>
	</section>
	<p class="wrap grau kp-nachweis">Bilder: <?php echo esc_html( implode( ' · ', array_map( function ( $k ) { return $k['titel'] . ( $k['bild']['nachweis'] ? ' (' . $k['bild']['nachweis'] . ')' : '' ); }, $wahl ) ) ); ?></p>
	<?php
	return true;
}

/** Kalender: das heutige Datum als Kopf, daneben was als Nächstes ansteht. */
function sw_kopf_kalender( $tage, $heute ) {
	$jetzt = new DateTimeImmutable( 'now', wp_timezone() );
	$naechste = array();
	$ist_heute = isset( $tage[ $heute ] );
	foreach ( $tage as $ymd => $liste ) {
		foreach ( $liste as $e ) {
			$naechste[] = $e + array( 'tag' => $ymd );
			if ( count( $naechste ) >= 3 ) {
				break 2;
			}
		}
	}
	?>
	<section class="wrap kp-datum">
		<div class="kp-datum-l">
			<p class="lbl grau ein" style="margin: 0 0 18px">Kalender · Münster · Münsterland · Osnabrück</p>
			<div class="kp-datum-zahl ein2">
				<span class="num kp-tag" aria-hidden="true"><?php echo esc_html( $jetzt->format( 'j' ) ); ?></span>
				<span class="kp-datum-wort"><span><?php echo esc_html( wp_date( 'l', $jetzt->getTimestamp() ) ); ?></span><span class="grau"><?php echo esc_html( wp_date( 'F Y', $jetzt->getTimestamp() ) ); ?></span></span>
			</div>
			<h1 class="kp-datum-h1 ein3"><span class="k4n-q"><?php echo esc_html( wp_date( 'l, j. F Y', $jetzt->getTimestamp() ) ); ?>: </span><span class="sw"><?php echo sw_nob( 'Kalender' ); // phpcs:ignore ?></span></h1>
		</div>
		<?php if ( $naechste ) : ?>
		<div class="kp-datum-r ein3">
			<p class="lbl" style="margin: 0 0 6px"><?php echo $ist_heute ? 'Heute' : 'Heute nichts. Als Nächstes'; ?></p>
			<?php foreach ( $naechste as $e ) :
				$d   = sw_dt( $e['beg'] );
				$ort = sw_ort( get_post_meta( $e['t']->ID, 'ort', true ) );
				$wann = ( $e['tag'] === $heute ? '' : wp_date( 'D j.n.', $d->getTimestamp() ) . ' · ' ) . ( '00:00' !== $d->format( 'H:i' ) ? $d->format( 'G.i' ) . ' Uhr' : 'ganztags' );
				?>
				<a href="<?php echo esc_url( get_permalink( $e['t'] ) ); ?>" class="kp-datum-e">
					<span class="lbl grau num"><?php echo esc_html( $wann ); ?> · <?php echo esc_html( $e['typ'] ); ?></span>
					<span class="t" style="font-size: 22px; line-height: 1.2"><?php echo esc_html( get_the_title( $e['t'] ) ); ?></span>
					<?php if ( $ort ) : ?><span class="grau" style="font-size: 15px"><?php echo esc_html( $ort['n'] . ( $ort['stadt'] ? ', ' . $ort['stadt'] : '' ) ); ?></span><?php endif; ?>
				</a>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
	</section>
	<?php
}

/** Orte: die Art Map als Kopf, der Titel liegt unten links auf der Karte. */
function sw_kopf_orte( $gesamt ) {
	?>
	<section id="karte" class="kp-karte">
		<?php sw_karte( array( 'hoehe' => 720, 'filter' => true, 'id' => 'art-map' ) ); ?>
		<div class="kp-karte-titel">
			<h1 class="sw ein" style="margin: 0; font-weight: 400; font-size: clamp(56px, 6vw, 104px); line-height: .9"><?php echo sw_nob( 'Orte' ); // phpcs:ignore ?></h1>
			<p class="lbl grau" style="margin: 12px 0 0"><span class="num"><?php echo (int) $gesamt; ?></span> Museen, Galerien und Kunstvereine</p>
		</div>
	</section>
	<?php
}

/** Künstler*innen: Namenswand mit allen, die gerade ausstellen. */
function sw_kopf_kuenstler( $liste ) {
	$jetzt = array_values( array_filter( $liste, function ( $e ) { return $e['jetzt']; } ) );
	if ( count( $jetzt ) < 8 ) {
		return false;
	}
	mt_srand( (int) wp_date( 'Ymd' ) );
	shuffle( $jetzt );
	mt_srand();
	$zeig = array_slice( $jetzt, 0, 30 );
	$rest = count( $jetzt ) - count( $zeig );
	// Auf dem Handy zeigt die Wand nur die ersten 18 Namen (koepfe.css).
	?>
	<section class="wrap kp-namen">
		<div class="kp-namen-kopf">
			<h1 class="sw ein" style="margin: 0; font-weight: 400; font-size: clamp(44px, 4.4vw, 72px); line-height: .95"><?php echo sw_nob( 'Künstler*innen' ); // phpcs:ignore ?></h1>
			<p class="lbl grau ein" style="margin: 0"><span class="punkt" style="margin-right: 8px"></span>Gerade zu sehen · <span class="num"><?php echo count( $jetzt ); ?></span> Namen</p>
		</div>
		<p class="kp-namen-wand ein2">
			<?php foreach ( $zeig as $i => $e ) : ?><span class="kp-n"><a href="<?php echo esc_url( $e['url'] ); ?>"><span class="t"><?php echo esc_html( $e['n'] ); ?></span></a><?php echo $i < count( $zeig ) - 1 ? '<span class="kp-namen-tr" aria-hidden="true">/</span>' : ''; ?></span> <?php endforeach; ?>
			<?php if ( count( $jetzt ) > 18 ) : ?><button type="button" class="kp-namen-mehr" data-kp-jetzt><?php if ( $rest > 0 ) : ?><span class="kp-gross">und <?php echo (int) $rest; ?> weitere</span><?php endif; ?><span class="kp-klein">und <?php echo (int) ( count( $jetzt ) - 18 ); ?> weitere</span></button><?php endif; ?>
		</p>
	</section>
	<script>document.addEventListener('click',function(e){var b=e.target.closest('[data-kp-jetzt]');if(!b)return;var c=document.querySelector('[data-sw-f="jetzt"]');if(c){c.click();var l=document.querySelector('[data-sw-kue] header');if(l)l.scrollIntoView({behavior:'smooth'});}});</script>
	<?php
	return true;
}
