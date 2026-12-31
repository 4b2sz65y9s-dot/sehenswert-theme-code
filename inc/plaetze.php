<?php
/**
 * Werbeplätze (Mediadaten 2027). Solange ein Platz nicht gebucht ist, zeigt er eine Eigenanzeige für SEHENSWERT Plus (Dirk 31.12.2026).
 * Alle Plätze ausblenden: Option sw_plaetze_aus = 1. Einzelne ausblenden: Option sw_plaetze_aus = array( 'quadrat', 'kalender' ).
 * Buchungen folgen später (Option sw_plaetze_buchung); jede Anzeige trägt dann „Anzeige“ und den Auftraggeber.
 */

defined( 'ABSPATH' ) || exit;

/** Ist der Platz eingeschaltet? */
function sw_platz_an( $name ) {
	$aus = get_option( 'sw_plaetze_aus', array() );
	if ( true === $aus || '1' === $aus || 1 === $aus ) {
		return false;
	}
	return ! ( is_array( $aus ) && in_array( $name, $aus, true ) );
}

/** Platz ausgeben: gebuchte Anzeige oder Eigenanzeige. */
function sw_platz( $name ) {
	if ( ! sw_platz_an( $name ) ) {
		return;
	}
	$texte = array(
		'quadrat'  => array( 'Dein Wochenende, geplant.', 'Mit SEHENSWERT Plus läuft dein Standort auf der Art Map mit, aus der Merkliste wird ein Plan, und du siehst, was gerade geöffnet hat.' ),
		'kalender' => array( 'Keine Eröffnung mehr verpassen.', 'Mit SEHENSWERT Plus folgst du Häusern und Künstler*innen und bekommst eine Mail, wenn dort etwas eröffnet.' ),
	);
	$t = $texte[ $name ] ?? $texte['quadrat'];
	?>
	<a class="platz platz-<?php echo esc_attr( $name ); ?> neg" href="<?php echo esc_url( home_url( '/plus/' ) ); ?>" data-sw-platz="<?php echo esc_attr( $name ); ?>">
		<span class="lbl grau">In eigener Sache</span>
		<span class="platz-marke sw"><?php echo sw_nob( 'Plus' ); // phpcs:ignore ?></span>
		<span class="platz-titel"><?php echo esc_html( $t[0] ); ?></span>
		<span class="platz-text grau"><?php echo esc_html( $t[1] ); ?></span>
		<span class="lbl pf">Auf die Warteliste</span>
	</a>
	<?php
}
