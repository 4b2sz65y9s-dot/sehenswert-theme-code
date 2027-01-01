<?php
/**
 * Merkliste unter /gemerkt/. Die Liste liegt nur im Browser (localStorage k4merk); die Seite liefert die Angaben dazu.
 * Angemeldet gleicht sehenswert.js die Liste mit dem Konto ab (inc/konto.php).
 */

defined( 'ABSPATH' ) || exit;

$daten = array();
foreach ( sw_ausstellungen_aktuell( array(), 0 ) as $a ) {
	$o   = sw_ort( get_post_meta( $a, 'ort', true ) );
	$lz  = sw_laufzeit( $a );
	$daten[ 'a:' . $a ] = array( 't' => get_the_title( $a ), 'u' => get_permalink( $a ), 'i' => trim( ( $o ? $o['n'] . ' · ' : '' ) . $lz['zeitraum'] ), 'r' => $lz['rest'] );
}
foreach ( sw_termine( array(), -1 ) as $t ) {
	$b  = (string) get_post_meta( $t->ID, 'beginn', true );
	$o  = sw_ort( get_post_meta( $t->ID, 'ort', true ) );
	$daten[ 'e:' . $t->ID ] = array( 't' => get_the_title( $t ), 'u' => get_permalink( $t ), 'i' => trim( sw_tag_kurz( $b ) . ( sw_uhrzeit( $b ) ? ', ' . sw_uhrzeit( $b ) : '' ) . ( $o ? ' · ' . $o['n'] : '' ) ), 'r' => '' );
}
foreach ( get_posts( array( 'post_type' => 'k4_ort', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids' ) ) as $oid ) {
	$o = sw_ort( $oid );
	$daten[ 'o:' . $oid ] = array( 't' => $o['n'], 'u' => $o['link'], 'i' => trim( $o['typ'] . ' · ' . $o['stadt'], ' ·' ), 'r' => '' );
}
foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids' ) ) as $p ) {
	$daten[ 't:' . $p ] = array( 't' => get_the_title( $p ), 'u' => get_permalink( $p ), 'i' => 'Magazin', 'r' => '' );
}

get_header();
?>
<section class="wrap" style="padding-top: 96px; padding-bottom: 56px">
	<div class="in-kopf">
		<div>
			<p class="lbl grau" style="margin: 0 0 18px">Merkliste</p>
			<h1 class="sw ein" style="margin: 0; font-size: clamp(44px, 7vw, 116px); line-height: .92"><?php echo sw_nob( 'Gemerkt' ); // phpcs:ignore ?></h1>
			<p class="ein2" style="margin: 32px 0 0; max-width: 760px; font-size: 21px; line-height: 1.5">Was du mit dem Lesezeichen gemerkt hast.<?php if ( is_user_logged_in() ) : ?> Die Liste ist in deinem Konto gespeichert und auf allen deinen Geräten gleich.<?php else : ?> Die Liste bleibt in diesem Browser. Mit einem <a href="<?php echo esc_url( home_url( '/konto/' ) ); ?>" style="text-decoration: underline">kostenlosen Konto</a> hast du sie auf allen Geräten.<?php endif; ?></p>
		</div>
	</div>
</section>

<div class="wrap" style="padding-bottom: 144px" data-sw-gemerkt>
	<?php if ( function_exists( 'sw_plus_aktiv' ) && ( sw_plus_aktiv() || ( is_user_logged_in() && sw_plus_verkauf() ) ) ) : ?>
	<p style="margin: 0 0 40px; display: flex; flex-wrap: wrap; gap: 12px; align-items: center"><a class="kn gelb" href="<?php echo esc_url( home_url( '/wochenende/' ) ); ?>">Mein Wochenende planen</a><span class="grau" style="font-size: 15px">Aus dieser Liste wird ein Plan für Samstag und Sonntag<?php echo sw_plus_aktiv() ? '' : ', mit Plus'; ?>.</span></p>
	<?php endif; ?>
	<script type="application/json" data-sw-gemerkt-daten><?php echo wp_json_encode( $daten, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ); ?></script>
	<?php foreach ( array( 'a' => 'Ausstellungen', 'e' => 'Termine', 'o' => 'Orte', 't' => 'Texte' ) as $t => $n ) : ?>
	<section class="in-abschnitt" data-sw-gm-gruppe="<?php echo esc_attr( $t ); ?>" hidden>
		<h2><?php echo esc_html( $n ); ?></h2>
		<div data-sw-gm-liste style="border-top: 1px solid var(--ink)"></div>
	</section>
	<?php endforeach; ?>
	<div data-sw-gm-leer hidden style="border-top: 1px solid var(--ink); padding-top: 28px">
		<p style="margin: 0; font-size: 21px; line-height: 1.5; max-width: 680px">Noch nichts gemerkt. Bei jeder Ausstellung, jedem Termin und jedem Ort gibt es den Knopf „Merken“.</p>
		<p style="margin: 24px 0 0; display: flex; gap: 10px; flex-wrap: wrap"><a class="kn" href="<?php echo esc_url( home_url( '/ausstellungen/' ) ); ?>">Ausstellungen</a><a class="kn" href="<?php echo esc_url( home_url( '/kalender/' ) ); ?>">Kalender</a><a class="kn" href="<?php echo esc_url( home_url( '/orte/' ) ); ?>">Orte</a></p>
	</div>
	<p class="grau" data-sw-gm-alt hidden style="margin: 40px 0 0; font-size: 15px"></p>
</div>
<?php
get_footer();
