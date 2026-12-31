<?php
/**
 * Newsletter-Anmeldung (Dirk 31.12.2026: live schalten).
 * Formular im Fuß -> POST /wp-json/sehenswert/v1/newsletter -> Brevo doubleOptinConfirmation (Vorlage 1).
 * Der API-Schlüssel bleibt auf dem Server: Konstante SEHENSWERT_BREVO_KEY in wp-config.php
 * oder Option sw_brevo_key (Einstellungen > Newsletter, wird nie wieder angezeigt).
 * Ohne Schlüssel bleibt das Formular im Wartezustand.
 */

defined( 'ABSPATH' ) || exit;

const SW_NL_LISTE    = 3;          // Brevo-Liste „Newsletter SEHENSWERT“
const SW_NL_VORLAGE  = 1;          // Bestätigungsmail (Double-Opt-in)
const SW_NL_APP_ATTR = 'APP_INFO'; // boolesches Attribut fürs App-Häkchen
const SW_PLUS_VORLAGE = 5;         // Bestätigungsmail Warteliste Plus (Double-Opt-in)

/** Brevo-Liste „Warteliste SEHENSWERT Plus“ (Option sw_plus_liste, 0 = noch nicht angelegt). */
function sw_plus_liste() {
	return (int) get_option( 'sw_plus_liste', 0 );
}

/** API-Schlüssel (nur serverseitig). */
function sw_nl_schluessel() {
	if ( defined( 'SEHENSWERT_BREVO_KEY' ) && SEHENSWERT_BREVO_KEY ) {
		return SEHENSWERT_BREVO_KEY;
	}
	return (string) get_option( 'sw_brevo_key', '' );
}

/** Ist die Anmeldung freigeschaltet? */
function sw_nl_bereit() {
	return '' !== sw_nl_schluessel();
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'sehenswert/v1', '/newsletter', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'sw_nl_anmelden',
	) );
} );

function sw_nl_anmelden( WP_REST_Request $req ) {
	$p     = $req->get_json_params();
	$email = sanitize_email( isset( $p['email'] ) ? $p['email'] : '' );
	$app   = ! empty( $p['app'] );
	$plus  = isset( $p['ziel'] ) && 'plus' === $p['ziel'];

	// Bot-Schutz: verstecktes Feld leer, nicht schneller als 2 Sekunden. Bots bekommen trotzdem "ok".
	if ( ! empty( $p['website'] ) || ( isset( $p['dauer'] ) && intval( $p['dauer'] ) < 2000 ) ) {
		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}
	if ( ! is_email( $email ) ) {
		return new WP_REST_Response( array( 'message' => 'Bitte prüfe die E-Mail-Adresse.' ), 400 );
	}
	// Höchstens 5 Versuche pro IP und Stunde (IP nur gehasht, kurz gespeichert).
	$ip_key = 'sw_nl_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '' );
	$zahl   = intval( get_transient( $ip_key ) );
	if ( $zahl >= 5 ) {
		return new WP_REST_Response( array( 'message' => 'Zu viele Versuche. Bitte versuch es später noch einmal.' ), 429 );
	}
	set_transient( $ip_key, $zahl + 1, HOUR_IN_SECONDS );

	if ( ! sw_nl_bereit() || ( $plus && ! sw_plus_liste() ) ) {
		return new WP_REST_Response( array( 'message' => 'Die Anmeldung ist gerade nicht möglich.' ), 503 );
	}
	$body = $plus ? array(
		'email'          => $email,
		'includeListIds' => array( sw_plus_liste() ),
		'templateId'     => SW_PLUS_VORLAGE,
		'redirectionUrl' => home_url( '/plus/?dabei=1' ),
	) : array(
		'email'          => $email,
		'includeListIds' => array( SW_NL_LISTE ),
		'templateId'     => SW_NL_VORLAGE,
		'redirectionUrl' => home_url( '/newsletter/bestaetigt/' ),
		'attributes'     => array( SW_NL_APP_ATTR => $app ),
	);
	$r = wp_remote_post( 'https://api.brevo.com/v3/contacts/doubleOptinConfirmation', array(
		'timeout' => 12,
		'headers' => array( 'api-key' => sw_nl_schluessel(), 'Content-Type' => 'application/json', 'Accept' => 'application/json' ),
		'body'    => wp_json_encode( $body ),
	) );
	if ( is_wp_error( $r ) ) {
		update_option( 'sw_nl_letzter_fehler', wp_date( 'd.m.Y H:i' ) . ' Verbindung: ' . $r->get_error_message(), false );
		return new WP_REST_Response( array( 'message' => 'Keine Verbindung zum Versanddienst. Bitte versuch es später noch einmal.' ), 502 );
	}
	$code = (int) wp_remote_retrieve_response_code( $r );
	$text = (string) wp_remote_retrieve_body( $r );
	// Schon eingetragene Adressen ebenfalls als Erfolg melden (keine Auskunft, wer angemeldet ist).
	if ( ( $code >= 200 && $code < 300 ) || ( 400 === $code && false !== stripos( $text, 'duplicate' ) ) ) {
		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}
	update_option( 'sw_nl_letzter_fehler', wp_date( 'd.m.Y H:i' ) . ' Brevo ' . $code . ': ' . substr( $text, 0, 300 ), false );
	return new WP_REST_Response( array( 'message' => 'Das hat nicht geklappt. Bitte versuch es später noch einmal.' ), 502 );
}

// Einstellungen > Newsletter: Schlüssel eintragen, Stand sehen.
add_action( 'admin_menu', function () {
	add_options_page( 'Newsletter', 'Newsletter', 'manage_options', 'sw-newsletter', 'sw_nl_einstellungen' );
} );

function sw_nl_einstellungen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$meldung = '';
	if ( isset( $_POST['sw_nl_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sw_nl_nonce'] ) ), 'sw_nl' ) ) {
		if ( ! empty( $_POST['sw_nl_loeschen'] ) ) {
			delete_option( 'sw_brevo_key' );
			$meldung = 'Schlüssel gelöscht. Das Formular ist wieder im Wartezustand.';
		} else {
			$k = trim( sanitize_text_field( wp_unslash( $_POST['sw_brevo_key'] ?? '' ) ) );
			if ( $k ) {
				$t = wp_remote_get( 'https://api.brevo.com/v3/account', array( 'timeout' => 12, 'headers' => array( 'api-key' => $k, 'Accept' => 'application/json' ) ) );
				$c = is_wp_error( $t ) ? 0 : (int) wp_remote_retrieve_response_code( $t );
				if ( 200 === $c ) {
					update_option( 'sw_brevo_key', $k, false );
					$meldung = 'Schlüssel geprüft und gespeichert. Die Anmeldung ist jetzt live.';
				} else {
					$meldung = 'Brevo hat den Schlüssel nicht angenommen (Antwort ' . $c . '). Nichts gespeichert. Falls Brevo eine Mail wegen einer unbekannten IP-Adresse geschickt hat: dort die IP freigeben und noch einmal speichern.';
				}
			}
		}
	}
	$fehler = (string) get_option( 'sw_nl_letzter_fehler', '' );
	?>
	<div class="wrap">
		<h1>Newsletter</h1>
		<?php if ( $meldung ) : ?><div class="notice notice-info"><p><?php echo esc_html( $meldung ); ?></p></div><?php endif; ?>
		<p>Status: <strong><?php echo sw_nl_bereit() ? 'Anmeldung ist live' : 'Wartet auf den Brevo-Schlüssel'; ?></strong><?php echo defined( 'SEHENSWERT_BREVO_KEY' ) ? ' (Schlüssel aus wp-config.php)' : ''; ?></p>
		<p>Liste <?php echo (int) SW_NL_LISTE; ?> „Newsletter SEHENSWERT“, Bestätigungsmail = Vorlage <?php echo (int) SW_NL_VORLAGE; ?>, nach der Bestätigung: <?php echo esc_html( home_url( '/newsletter/bestaetigt/' ) ); ?></p>
		<form method="post">
			<?php wp_nonce_field( 'sw_nl', 'sw_nl_nonce' ); ?>
			<p><label for="sw_brevo_key">Brevo-API-Schlüssel (Brevo: Profil &gt; SMTP &amp; API &gt; API-Schlüssel)</label><br>
			<input type="password" id="sw_brevo_key" name="sw_brevo_key" class="regular-text" autocomplete="off" placeholder="<?php echo sw_nl_bereit() ? 'gespeichert, wird nicht angezeigt' : 'xkeysib-…'; ?>"></p>
			<p><button class="button button-primary">Prüfen und speichern</button>
			<?php if ( get_option( 'sw_brevo_key' ) ) : ?> <button class="button" name="sw_nl_loeschen" value="1">Schlüssel löschen</button><?php endif; ?></p>
		</form>
		<?php if ( $fehler ) : ?><p>Letzter Fehler: <code><?php echo esc_html( $fehler ); ?></code></p><?php endif; ?>
	</div>
	<?php
}
