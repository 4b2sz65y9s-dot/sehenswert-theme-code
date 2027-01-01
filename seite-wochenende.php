<?php
/**
 * /wochenende/: Mein Wochenende (Plus). Logik in inc/wochenende.php.
 * Eigene Ansicht mit Knöpfen (angemeldet mit Plus), geteilte Ansicht per ?p=TOKEN (ohne Anmeldung), sonst Vorstellung.
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'wp_robots', 'wp_robots_no_robots' );
$token = isset( $_GET['p'] ) ? sanitize_key( wp_unslash( $_GET['p'] ) ) : ''; // phpcs:ignore
$uid   = 0;
$eigen = false;
if ( $token ) {
	$uid = sw_we_token_konto( $token );
} elseif ( is_user_logged_in() && sw_plus_aktiv() ) {
	$uid   = get_current_user_id();
	$eigen = true;
}
$plan  = $uid ? sw_we_plan( $uid ) : null;
$namen = array( 'sa' => 'Samstag', 'so' => 'Sonntag' );
$zeit  = function ( $oz ) {
	if ( null === $oz ) {
		return 'Öffnungszeiten bitte vorher prüfen';
	}
	return 'geöffnet ' . implode( ', ', array_map( function ( $s ) {
		return str_replace( ' Uhr', '', sw_we_uhr( $s[0] ) ) . '–' . sw_we_uhr( $s[1] );
	}, $oz ) );
};
$knopf = function ( $key, $tag, $text ) {
	return '<form method="post" class="we-f">' . wp_nonce_field( 'sw_we', '_wpnonce', true, false ) . '<input type="hidden" name="key" value="' . esc_attr( $key ) . '"><input type="hidden" name="tag" value="' . esc_attr( $tag ) . '"><button type="submit" class="we-k">' . esc_html( $text ) . '</button></form>';
};
get_header();
?>
<div class="neg">
<section class="wrap" style="padding-top: 104px; padding-bottom: 72px">
	<p class="lbl grau" style="margin: 0 0 18px"><?php echo $token ? 'Geteilter Plan' : 'SEHENSWERT Plus'; ?></p>
	<h1 class="sw ein" style="margin: 0; font-weight: 400; font-size: clamp(44px, 7vw, 116px); line-height: .92"><?php echo sw_nob( $token ? 'Ein Wochenende voller Kunst' : 'Mein Wochenende' ); // phpcs:ignore ?></h1>
	<?php if ( $plan ) : ?>
	<p class="ein2" style="margin: 28px 0 0; max-width: 760px; font-size: 21px; line-height: 1.5"><?php echo $eigen ? 'Aus deiner Merkliste: was an diesem Wochenende offen hat, in einer Reihenfolge mit kurzen Wegen. Feste Termine stehen oben.' : 'Jemand hat diesen Plan mit dir geteilt. Er zeigt, was an diesem Wochenende offen hat, in einer Reihenfolge mit kurzen Wegen.'; ?></p>
	<?php endif; ?>
</section>
</div>

<div class="wrap" style="padding-top: 56px; padding-bottom: 144px">
<?php if ( $token && ! $plan ) : ?>
	<p style="font-size: 21px; line-height: 1.5; max-width: 680px">Dieser Link gilt nicht mehr. Vielleicht hat die Person ihn zurückgezogen. Was gerade läuft, findest du in den <a href="<?php echo esc_url( home_url( '/ausstellungen/' ) ); ?>" style="text-decoration: underline">Ausstellungen</a> und im <a href="<?php echo esc_url( home_url( '/kalender/' ) ); ?>" style="text-decoration: underline">Kalender</a>.</p>
<?php elseif ( ! $plan ) : ?>
	<div class="in-abschnitt" style="border-top: 0">
		<h2>So geht’s</h2>
		<div class="in-text">
			<p>Merk dir Ausstellungen, Termine und Orte. Mein Wochenende macht daraus einen Plan für Samstag und Sonntag: nur, was an dem Tag offen hat, in einer Reihenfolge mit kurzen Wegen, mit Öffnungszeiten und Route. Teilen geht per Link, auch mit Leuten ohne Plus.</p>
			<p style="margin-top: 24px"><?php if ( is_user_logged_in() ) : ?><a class="kn gelb" href="<?php echo esc_url( home_url( '/plus/' ) ); ?>">Mein Wochenende gehört zu Plus</a><?php else : ?><a class="kn gelb" href="<?php echo esc_url( home_url( '/konto/?ziel=%2Fwochenende%2F' ) ); ?>">Anmelden</a> <a class="kn" href="<?php echo esc_url( home_url( '/plus/' ) ); ?>">Was Plus kann</a><?php endif; ?></p>
		</div>
	</div>
<?php else : ?>
	<?php
	$leer = true;
	foreach ( $plan['tage'] as $k => $tag ) :
		$halte = array_merge( $tag['termine'], $tag['gang'] );
		$leer  = $leer && ! $halte;
		?>
	<section class="in-abschnitt we-tag"<?php echo 'sa' !== $k ? '' : ' style="border-top: 0"'; ?>>
		<h2><?php echo esc_html( $namen[ $k ] ); ?><span class="grau we-dat"><?php echo esc_html( wp_date( 'j. F', $tag['datum']->getTimestamp() ) ); ?></span></h2>
		<div>
		<?php if ( ! $halte ) : ?>
			<p class="grau" style="margin: 0; font-size: 18px">Für diesen Tag ist nichts aus deiner Merkliste dabei.</p>
		<?php endif; ?>
		<?php if ( $tag['termine'] ) : ?>
			<p class="lbl grau" style="margin: 0 0 8px">Feste Termine</p>
			<ul class="we-liste">
			<?php foreach ( $tag['termine'] as $t ) : ?>
				<li><span class="we-nr num"><?php echo esc_html( $t['zeit'] ? str_replace( ' Uhr', '', $t['zeit'] ) : '·' ); ?></span><div><a href="<?php echo esc_url( $t['u'] ); ?>" class="we-t"><?php echo esc_html( $t['t'] ); ?></a><span class="grau"><?php echo esc_html( $t['ort'] ? $t['ort']['n'] . ( $t['ort']['stadt'] ? ', ' . $t['ort']['stadt'] : '' ) : '' ); ?></span></div></li>
			<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<?php if ( $tag['gang'] ) : ?>
			<p class="lbl grau" style="margin: <?php echo $tag['termine'] ? '32px' : '0'; ?> 0 8px">Rundgang</p>
			<ol class="we-liste">
			<?php
			foreach ( $tag['gang'] as $i => $g ) :
				$anders = array_diff( array_keys( $g['offen'] ), array( $k ) );
				?>
				<li>
					<span class="we-nr num"><?php echo (int) $i + 1; ?></span>
					<div>
						<a href="<?php echo esc_url( $g['u'] ); ?>" class="we-t"><?php echo esc_html( $g['t'] ); ?></a>
						<span class="grau"><?php echo esc_html( ( $g['ausst'] ? $g['ort']['n'] . ', ' : '' ) . $g['ort']['stadt'] . ' · ' . $zeit( $g['offen'][ $k ] ) ); ?></span>
						<?php if ( $eigen ) : ?>
						<span class="we-knoepfe"><?php foreach ( $anders as $a ) { echo $knopf( $g['key'], $a, 'Auf ' . $namen[ $a ] ); } echo $knopf( $g['key'], 'weg', 'Herausnehmen' ); // phpcs:ignore ?></span>
						<?php endif; ?>
						<?php if ( isset( $tag['gang'][ $i + 1 ] ) && sw_we_weg( $g['ort'], $tag['gang'][ $i + 1 ]['ort'] ) ) : ?>
						<span class="we-weg grau"><?php echo esc_html( 'Weiter: ' . sw_we_weg( $g['ort'], $tag['gang'][ $i + 1 ]['ort'] ) ); ?></span>
						<?php endif; ?>
					</div>
				</li>
			<?php endforeach; ?>
			</ol>
			<?php
			$pkt = array_values( array_filter( array_map( function ( $g ) {
				return $g['ort']['lat'] ? $g['ort']['lat'] . ',' . $g['ort']['lng'] : '';
			}, $tag['gang'] ) ) );
			if ( count( $pkt ) >= 2 ) :
				$url = 'https://www.google.com/maps/dir/?api=1&origin=' . rawurlencode( $pkt[0] ) . '&destination=' . rawurlencode( end( $pkt ) ) . ( count( $pkt ) > 2 ? '&waypoints=' . rawurlencode( implode( '|', array_slice( $pkt, 1, -1 ) ) ) : '' ) . '&travelmode=walking';
				?>
			<p style="margin: 20px 0 0"><a class="kn" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener">Route in Google Maps</a></p>
			<?php endif; ?>
		<?php endif; ?>
		</div>
	</section>
	<?php endforeach; ?>

	<?php if ( $leer && $eigen ) : ?>
	<p style="margin: 32px 0 0; font-size: 19px; line-height: 1.5; max-width: 680px">Merk dir zuerst ein paar Ausstellungen, Termine oder Orte, dann entsteht hier dein Plan. <a href="<?php echo esc_url( home_url( '/ausstellungen/' ) ); ?>" style="text-decoration: underline">Zu den Ausstellungen</a></p>
	<?php endif; ?>

	<?php if ( $eigen && $plan['rest'] ) : ?>
	<section class="in-abschnitt">
		<h2>Passt diesmal nicht</h2>
		<div>
			<ul class="we-liste we-rest">
			<?php foreach ( $plan['rest'] as $r ) : ?>
				<li><span class="we-nr">–</span><div><a href="<?php echo esc_url( $r['u'] ); ?>" class="we-t"><?php echo esc_html( $r['t'] ); ?></a><span class="grau"><?php echo esc_html( $r['grund'] ); ?></span><?php if ( ! empty( $r['weg'] ) ) : ?><span class="we-knoepfe"><?php echo $knopf( $r['key'], '', 'Wieder aufnehmen' ); // phpcs:ignore ?></span><?php endif; ?></div></li>
			<?php endforeach; ?>
			</ul>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( $eigen ) : ?>
	<section class="in-abschnitt">
		<h2>Teilen</h2>
		<div>
			<?php $tk = get_user_meta( $uid, 'sw_we_token', true ); ?>
			<?php if ( $tk ) : ?>
			<p style="margin: 0 0 14px; font-size: 18px; line-height: 1.5">Wer diesen Link hat, sieht deinen aktuellen Plan, ohne Anmeldung und ohne Plus. Deine E-Mail-Adresse steht nicht darin.</p>
			<p class="we-link"><input class="feld" type="text" readonly value="<?php echo esc_attr( home_url( '/wochenende/?p=' . $tk ) ); ?>" onclick="this.select()" aria-label="Link zum Plan"></p>
			<form method="post" style="margin-top: 14px"><?php wp_nonce_field( 'sw_we' ); ?><button class="kn" name="teilen" value="weg">Link zurückziehen</button></form>
			<?php else : ?>
			<p style="margin: 0 0 14px; font-size: 18px; line-height: 1.5">Leg einen Link an, um den Plan mit Freund*innen zu teilen. Sie brauchen kein Konto.</p>
			<form method="post"><?php wp_nonce_field( 'sw_we' ); ?><button class="kn gelb" name="teilen" value="neu">Link zum Teilen anlegen</button></form>
			<?php endif; ?>
		</div>
	</section>
	<?php endif; ?>
	<p class="grau" style="margin: 48px 0 0; font-size: 15px; line-height: 1.5; max-width: 760px">Öffnungszeiten und Wege ohne Gewähr. Feiertage und Sonderzeiten kennen wir nicht immer, bitte prüf sie vor dem Besuch beim Haus.</p>
<?php endif; ?>
</div>
<?php
get_footer();
