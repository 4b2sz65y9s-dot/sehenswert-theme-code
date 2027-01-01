<?php
/**
 * /tagebuch/: Kunsttagebuch (Plus). Logik in inc/tagebuch.php.
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'wp_robots', 'wp_robots_no_robots' );
$plus  = is_user_logged_in() && sw_plus_aktiv();
$liste = $plus ? sw_tb_lesen( get_current_user_id() ) : array();
$jahre = array_values( array_unique( array_map( function ( $e ) {
	return substr( $e['d'], 0, 4 );
}, $liste ) ) );
$jahr  = isset( $_GET['jahr'] ) && in_array( $_GET['jahr'], $jahre, true ) ? sanitize_text_field( wp_unslash( $_GET['jahr'] ) ) : ( $jahre[0] ?? wp_date( 'Y' ) ); // phpcs:ignore
$im    = array_values( array_filter( $liste, function ( $e ) use ( $jahr ) {
	return 0 === strpos( $e['d'], $jahr );
} ) );
$haeuser = array();
$staedte = array();
foreach ( $im as $i => $e ) {
	$o             = sw_ort( get_post_meta( $e['id'], 'ort', true ) );
	$im[ $i ]['o'] = $o;
	if ( $o ) {
		$haeuser[ $o['n'] ] = ( $haeuser[ $o['n'] ] ?? 0 ) + 1;
		if ( $o['stadt'] ) {
			$staedte[ $o['stadt'] ] = 1;
		}
	}
}
arsort( $haeuser );
get_header();
?>
<div class="neg">
<section class="wrap" style="padding-top: 104px; padding-bottom: 72px">
	<p class="lbl grau" style="margin: 0 0 18px">SEHENSWERT Plus</p>
	<h1 class="sw ein" style="margin: 0; font-weight: 400; font-size: clamp(44px, 7vw, 116px); line-height: .92"><?php echo sw_nob( 'Kunsttagebuch' ); // phpcs:ignore ?></h1>
	<?php if ( $plus && $im ) : ?>
	<p class="ein2" style="margin: 36px 0 0; max-width: 900px; font-size: clamp(24px, 2.4vw, 34px); line-height: 1.3">Dein Kunstjahr <?php echo esc_html( $jahr ); ?>: <span class="num"><?php echo count( $im ); ?></span> <?php echo 1 === count( $im ) ? 'Ausstellung' : 'Ausstellungen'; ?> in <span class="num"><?php echo count( $haeuser ); ?></span> <?php echo 1 === count( $haeuser ) ? 'Haus' : 'Häusern'; ?><?php echo count( $staedte ) > 1 ? ' und <span class="num">' . count( $staedte ) . '</span> Städten' : ''; ?>.<?php if ( $haeuser && reset( $haeuser ) > 1 ) : ?> Am häufigsten: <?php echo esc_html( key( $haeuser ) ); ?> (<?php echo (int) reset( $haeuser ); ?>×).<?php endif; ?></p>
	<?php if ( count( $jahre ) > 1 ) : ?>
	<p style="margin: 24px 0 0; display: flex; gap: 8px; flex-wrap: wrap"><?php foreach ( $jahre as $j ) : ?><a class="chip" aria-pressed="<?php echo $j === $jahr ? 'true' : 'false'; ?>" href="<?php echo esc_url( add_query_arg( 'jahr', $j, home_url( '/tagebuch/' ) ) ); ?>"><?php echo esc_html( $j ); ?></a><?php endforeach; ?></p>
	<?php endif; ?>
	<?php endif; ?>
</section>
</div>

<div class="wrap" style="padding-top: 56px; padding-bottom: 144px">
<?php if ( ! $plus ) : ?>
	<div class="in-abschnitt" style="border-top: 0">
		<h2>So geht’s</h2>
		<div class="in-text">
			<p>Auf jeder Ausstellungsseite gibt es mit Plus den Knopf „Gesehen“. Hier sammelt sich, was du gesehen hast, mit Datum und deiner Notiz. Am Jahresende steht da dein persönliches Kunstjahr.</p>
			<p style="margin-top: 24px"><?php if ( is_user_logged_in() ) : ?><a class="kn gelb" href="<?php echo esc_url( home_url( '/plus/' ) ); ?>">Das Kunsttagebuch gehört zu Plus</a><?php else : ?><a class="kn gelb" href="<?php echo esc_url( home_url( '/konto/?ziel=%2Ftagebuch%2F' ) ); ?>">Anmelden</a> <a class="kn" href="<?php echo esc_url( home_url( '/plus/' ) ); ?>">Was Plus kann</a><?php endif; ?></p>
		</div>
	</div>
<?php elseif ( ! $liste ) : ?>
	<p style="margin: 0; font-size: 21px; line-height: 1.5; max-width: 700px">Noch nichts eingetragen. Drück auf einer Ausstellungsseite auf „Gesehen“, dann steht sie hier, und du kannst eine Notiz dazuschreiben.</p>
	<p style="margin: 24px 0 0"><a class="kn" href="<?php echo esc_url( home_url( '/ausstellungen/' ) ); ?>">Zu den Ausstellungen</a></p>
<?php else : ?>
	<?php
	$monat = '';
	foreach ( $im as $e ) :
		$m = wp_date( 'F', strtotime( $e['d'] . ' 12:00' ) );
		if ( $m !== $monat ) :
			if ( $monat ) {
				echo '</ul></div></section>';
			}
			$monat = $m;
			?>
	<section class="in-abschnitt"><h2><?php echo esc_html( $m ); ?></h2><div><ul class="we-liste tb-liste">
		<?php endif; ?>
		<li id="e<?php echo (int) $e['id']; ?>">
			<span class="we-nr num"><?php echo esc_html( wp_date( 'j.', strtotime( $e['d'] . ' 12:00' ) ) ); ?></span>
			<div>
				<a class="we-t" href="<?php echo esc_url( get_permalink( $e['id'] ) ); ?>"><?php echo esc_html( html_entity_decode( get_the_title( $e['id'] ), ENT_QUOTES, 'UTF-8' ) ); ?></a>
				<span class="grau"><?php echo esc_html( $e['o'] ? $e['o']['n'] . ( $e['o']['stadt'] ? ', ' . $e['o']['stadt'] : '' ) : '' ); ?></span>
				<?php if ( $e['n'] ) : ?><p class="tb-notiz"><?php echo nl2br( esc_html( $e['n'] ) ); ?></p><?php endif; ?>
				<details class="tb-edit">
					<summary class="we-k"><?php echo $e['n'] ? 'Notiz ändern' : 'Notiz schreiben'; ?></summary>
					<form method="post">
						<?php wp_nonce_field( 'sw_tb' ); ?>
						<input type="hidden" name="id" value="<?php echo (int) $e['id']; ?>">
						<label><span class="lbl grau">Gesehen am</span><input class="feld" type="date" name="d" value="<?php echo esc_attr( $e['d'] ); ?>" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>"></label>
						<label><span class="lbl grau">Notiz</span><textarea class="feld" name="n" rows="4" maxlength="2000"><?php echo esc_textarea( $e['n'] ); ?></textarea></label>
						<span class="we-knoepfe"><button type="submit" class="kn voll">Speichern</button><button type="submit" class="we-k" name="weg" value="1">Aus dem Tagebuch löschen</button></span>
					</form>
				</details>
			</div>
		</li>
	<?php endforeach; ?>
	</ul></div></section>
	<p class="grau" style="margin: 48px 0 0; font-size: 15px">Dein Tagebuch ist privat und liegt in deinem Konto. Wenn du das Konto löschst, ist es auch weg.</p>
<?php endif; ?>
</div>
<?php
get_footer();
