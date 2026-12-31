<?php
/**
 * Künstler*innen A–Z (nach Kuenstler.dc.html). Nur Personen mit Verknüpfungen.
 */

defined( 'ABSPATH' ) || exit;

get_header();

// Die Übersicht rechnet einmal pro Tag (oder nach jeder Änderung an Inhalten) und liegt dann fertig im Zwischenspeicher.
$sw_kc = get_transient( 'sw_kue_uebersicht' );
if ( is_array( $sw_kc ) && ( $sw_kc['tag'] ?? '' ) === sw_heute() ) {
	$liste = $sw_kc['liste'];
	$band  = $sw_kc['band'];
	$gruppe = $sw_kc['gruppe'];
	$z     = $sw_kc['z'];
} else {
	$liste = array();
	$band  = array();
	foreach ( get_posts( array( 'post_type' => 'k4_kuenstler', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
		$d = sw_kue_daten( $p->ID );
		if ( $d['leer'] && '' === trim( $p->post_content ) ) {
			continue;
		}
		$n    = html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' );
		$n_a  = count( $d['aktuell'] ) + count( $d['frueher'] );
		$info = array();
		if ( $d['jetzt'] ) {
			$info[] = 'gerade zu sehen';
		} elseif ( $n_a ) {
			$info[] = $n_a . ( 1 === $n_a ? ' Ausstellung' : ' Ausstellungen' );
		}
		if ( $d['werke'] ) {
			$info[] = count( $d['werke'] ) . ( 1 === count( $d['werke'] ) ? ' Werk im Stadtraum' : ' Werke im Stadtraum' );
		}
		if ( $d['lekt'] && count( $info ) < 2 ) {
			$info[] = count( $d['lekt'] ) . ( 1 === count( $d['lekt'] ) ? ' Text' : ' Texte' );
		}
		// Sortiert nach Nachnamen (letztes Wort), Anzeige mit vollem Namen.
		$teile = preg_split( '/\s+/', $n );
		$sort  = remove_accents( mb_strtolower( end( $teile ) . ' ' . $n, 'UTF-8' ) );
		$e     = array(
			'id'    => $p->ID,
			'n'     => $n,
			'url'   => get_permalink( $p ),
			'info'  => implode( ' · ', $info ),
			'jetzt' => $d['jetzt'] > 0,
			'werk'  => (bool) $d['werke'],
			'aus'   => $n_a > 0,
			'lekt'  => (bool) $d['lekt'],
			'sort'  => $sort,
			'such'  => sw_kue_norm( $n ),
		);
		$liste[] = $e;
		if ( $d['jetzt'] ) {
			$x = null;
			foreach ( $d['aktuell'] as $a ) {
				if ( $a['lz']['laeuft'] && has_post_thumbnail( $a['id'] ) && '1' !== (string) get_post_meta( $a['id'], 'bild_ersatz', true ) ) {
					$x = $a;
					break;
				}
			}
			if ( $x ) {
				$o      = sw_ort( (int) get_post_meta( $x['id'], 'ort', true ) );
				$band[] = $e + array(
					'bild' => sw_bild( get_post_thumbnail_id( $x['id'] ), 'medium_large' ),
					'wo'   => html_entity_decode( get_the_title( $x['id'] ), ENT_QUOTES, 'UTF-8' ) . ( $o ? ' · ' . $o['n'] : '' ),
					'ende' => $x['lz']['bis'],
					'aid'  => $x['id'],
				);
			}
		}
	}
	usort( $liste, 'sw_kue_alpha' );
	usort( $band, 'sw_kue_band_sort' );
	$schon = array();
	$band2 = array();
	foreach ( $band as $b ) {
		if ( empty( $schon[ $b['aid'] ] ) ) {
			$schon[ $b['aid'] ] = true;
			$band2[]           = $b;
		}
	}
	$band = array_slice( $band2, 0, 8 );
	$gruppe = array();
	foreach ( $liste as $e ) {
		$b = mb_strtoupper( mb_substr( remove_accents( $e['sort'] ), 0, 1 ) );
		$b = preg_match( '/[A-Z]/', $b ) ? $b : '#';
		$gruppe[ $b ][] = $e;
	}
	$z = array(
		'jetzt' => count( array_filter( array_column( $liste, 'jetzt' ) ) ),
		'werk'  => count( array_filter( array_column( $liste, 'werk' ) ) ),
		'aus'   => count( array_filter( array_column( $liste, 'aus' ) ) ),
		'lekt'  => count( array_filter( array_column( $liste, 'lekt' ) ) ),
	);
	set_transient( 'sw_kue_uebersicht', array( 'tag' => sw_heute(), 'liste' => $liste, 'band' => $band, 'gruppe' => $gruppe, 'z' => $z ), 12 * HOUR_IN_SECONDS );
}
?>
<div data-sw-kue>
<?php $sw_kp = sw_kopf_an( 'kuenstler' ) && sw_kopf_kuenstler( $liste ); ?>
<header class="wrap" style="padding-top: <?php echo $sw_kp ? 24 : 88; ?>px; padding-bottom: 56px">
	<div class="kn-kopf">
		<div>
			<?php if ( ! $sw_kp ) : ?>
			<p class="lbl grau" style="margin: 0 0 18px">Münster · Münsterland · Osnabrück · <?php echo (int) count( $liste ); ?> Namen</p>
			<h1 class="sw ein" style="margin: 0; font-size: clamp(48px, 6.6vw, 112px); line-height: .92"><?php echo sw_nob( 'Künstler*innen' ); // phpcs:ignore ?></h1>
			<?php endif; ?>
			<p class="ein2" style="margin: <?php echo $sw_kp ? 0 : 28; ?>px 0 0; font-size: 21px; line-height: 1.5; max-width: 680px">Wer gerade wo ausstellt, welche Werke in der Stadt stehen und was über sie geschrieben wurde. Jede Seite füllt sich von selbst aus Ausstellungen, Werken und Texten bei SEHENSWERT.</p>
		</div>
		<div class="ein3">
			<label class="lbl grau" for="kn-such" style="display: block; margin-bottom: 6px">Name suchen</label>
			<input id="kn-such" class="feld" type="search" placeholder="Zum Beispiel Oldenburg" autocomplete="off" data-sw-q>
		</div>
	</div>
	<div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 44px">
		<button type="button" class="chip" aria-pressed="true" data-sw-f="">Alle<span class="grau" style="margin-left: 8px; font-size: 14px"><?php echo (int) count( $liste ); ?></span></button>
		<button type="button" class="chip" aria-pressed="false" data-sw-f="jetzt"><span class="punkt" style="margin-right: 8px"></span>Gerade zu sehen<span class="grau" style="margin-left: 8px; font-size: 14px"><?php echo (int) $z['jetzt']; ?></span></button>
		<button type="button" class="chip" aria-pressed="false" data-sw-f="aus">Ausstellungen<span class="grau" style="margin-left: 8px; font-size: 14px"><?php echo (int) $z['aus']; ?></span></button>
		<button type="button" class="chip" aria-pressed="false" data-sw-f="werk">Werke im Stadtraum<span class="grau" style="margin-left: 8px; font-size: 14px"><?php echo (int) $z['werk']; ?></span></button>
		<button type="button" class="chip" aria-pressed="false" data-sw-f="lekt">In der Lektüre<span class="grau" style="margin-left: 8px; font-size: 14px"><?php echo (int) $z['lekt']; ?></span></button>
	</div>
</header>

<?php if ( count( $band ) >= 4 ) : ?>
<section class="wrap" style="padding-bottom: 96px" data-sw-band>
	<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: end; gap: 12px 24px; margin-bottom: 32px; border-top: 1px solid var(--ink); padding-top: 28px">
		<h2 class="sw" style="margin: 0; font-size: 56px; line-height: 1"><?php echo sw_nob( 'Gerade zu sehen' ); // phpcs:ignore ?></h2>
		<span class="lbl grau">Ausstellungen, die bald enden, zuerst</span>
	</div>
	<div class="kn-band">
		<?php foreach ( array_slice( $band, 0, 4 * (int) floor( count( $band ) / 4 ) ) as $b ) : ?>
		<a class="kn-jk" href="<?php echo esc_url( $b['url'] ); ?>">
			<span class="bild"><img src="<?php echo esc_url( $b['bild']['url'] ); ?>" alt="" loading="lazy"></span>
			<?php if ( $b['bild']['nachweis'] ) : ?><span class="grau" style="font-size: 13px; line-height: 1.4"><?php echo esc_html( $b['bild']['nachweis'] ); ?></span><?php endif; ?>
			<span style="font-size: 25px; line-height: 1.1; letter-spacing: -0.01em"><?php echo esc_html( $b['n'] ); ?></span>
			<span class="grau" style="font-size: 15px; line-height: 1.4"><?php echo esc_html( $b['wo'] ); ?></span>
		</a>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>

<section class="wrap" style="padding-bottom: 120px">
	<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: end; gap: 12px 24px; margin-bottom: 24px">
		<h2 class="sw" style="margin: 0; font-size: 68px; line-height: 1"><?php echo sw_nob( 'Von A bis Z' ); // phpcs:ignore ?></h2>
		<span class="lbl grau num"><span data-sw-anz><?php echo (int) count( $liste ); ?></span> Namen</span>
	</div>
	<?php foreach ( $gruppe as $b => $l ) : ?>
	<div class="kn-gruppe">
		<span class="sw" style="font-size: 72px; line-height: .8"><?php echo sw_nob( $b ); // phpcs:ignore ?></span>
		<div class="kn-drei">
			<?php foreach ( $l as $e ) : ?>
			<a href="<?php echo esc_url( $e['url'] ); ?>" class="kn-z" data-such="<?php echo esc_attr( $e['such'] ); ?>" data-f="<?php echo esc_attr( implode( ' ', array_keys( array_filter( array( 'jetzt' => $e['jetzt'], 'aus' => $e['aus'], 'werk' => $e['werk'], 'lekt' => $e['lekt'] ) ) ) ) ); ?>">
				<span style="font-size: 20px; line-height: 1.2"><span class="t"><?php echo esc_html( $e['n'] ); ?></span><?php if ( $e['info'] ) : ?><span class="grau" style="display: block; font-size: 15px; margin-top: 4px"><?php echo esc_html( $e['info'] ); ?></span><?php endif; ?></span>
				<span class="punkt" style="flex: none; visibility: <?php echo $e['jetzt'] ? 'visible' : 'hidden'; ?>" title="Gerade zu sehen"></span>
			</a>
			<?php endforeach; ?>
		</div>
	</div>
	<?php endforeach; ?>
	<p class="grau" data-sw-leer hidden style="margin: 0; padding: 32px 0; border-top: 1px solid var(--ink); font-size: 20px">Kein Name passt zu dieser Auswahl.</p>
	<p class="grau" style="margin: 40px 0 0; font-size: 14px; line-height: 1.5; max-width: 760px">Gelber Punkt: gerade in einer Ausstellung zu sehen. Die Namen stammen aus Ausstellungen, Werken im Stadtraum und Texten. Stand <?php echo esc_html( sw_datum_kurz( sw_heute() ) ); ?>.</p>
</section>
</div>
<?php
get_footer();
