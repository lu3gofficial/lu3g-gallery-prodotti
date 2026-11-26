<?php
/**
 * Dipendenze: Elementor (versione minima) e JetEngine.
 *
 * Il controllo gira su plugins_loaded (priorità 20), quando entrambi hanno già caricato il proprio codice.
 * Se qualcosa manca, il plugin mostra un avviso agli amministratori e si ferma.
 *
 * @package LU3G_Gallery_Prodotti
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LU3G_GP_Dependencies {

	/** Elementor attivo e abbastanza recente? */
	public static function elementor_ok() {
		return did_action( 'elementor/loaded' ) && defined( 'ELEMENTOR_VERSION' ) && version_compare( ELEMENTOR_VERSION, LU3G_GP_MIN_ELEMENTOR, '>=' );
	}

	/** JetEngine attivo? */
	public static function jetengine_ok() {
		return function_exists( 'jet_engine' ) || class_exists( 'Jet_Engine' );
	}

	public static function ok() {
		return self::elementor_ok() && self::jetengine_ok();
	}

	/** Messaggi da mostrare, uno per dipendenza mancante. */
	public static function missing() {
		$out = array();
		if ( ! did_action( 'elementor/loaded' ) ) {
			$out[] = __( 'LU3G Gallery Prodotti richiede Elementor attivo.', 'lu3g-gallery-prodotti' );
		} elseif ( ! self::elementor_ok() ) {
			/* translators: %s: versione minima di Elementor */
			$out[] = sprintf( __( 'LU3G Gallery Prodotti richiede Elementor %s o successivo: aggiorna Elementor.', 'lu3g-gallery-prodotti' ), LU3G_GP_MIN_ELEMENTOR );
		}
		if ( ! self::jetengine_ok() ) {
			$out[] = __( 'LU3G Gallery Prodotti richiede JetEngine attivo: le immagini arrivano da un suo campo Gallery.', 'lu3g-gallery-prodotti' );
		}
		return $out;
	}

	public static function notices() {
		add_action( 'admin_notices', array( __CLASS__, 'print_notices' ) );
		add_action( 'network_admin_notices', array( __CLASS__, 'print_notices' ) );
	}

	public static function print_notices() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		foreach ( self::missing() as $msg ) {
			printf( '<div class="notice notice-warning"><p>%s</p></div>', esc_html( $msg ) );
		}
	}
}
