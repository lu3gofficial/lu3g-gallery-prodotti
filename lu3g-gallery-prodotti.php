<?php
/**
 * Plugin Name:       LU3G Gallery Prodotti
 * Plugin URI:        https://github.com/lu3gofficial/lu3g-gallery-prodotti
 * Description:       Widget Elementor che mostra una gallery animata dalle immagini di un campo Gallery di JetEngine: griglia, masonry, carosello o immagine principale con miniature, lightbox leggera, foto di formati diversi.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  elementor
 * Author:            LU3G Agenzia Web
 * Author URI:        https://lu3g.it
 * License:           GPL-2.0-or-later
 * Text Domain:       lu3g-gallery-prodotti
 * Domain Path:       /languages
 * Update URI:        https://github.com/lu3gofficial/lu3g-gallery-prodotti
 *
 * @package LU3G_Gallery_Prodotti
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LU3G_GP_VERSION', '1.0.0' );
define( 'LU3G_GP_FILE', __FILE__ );
define( 'LU3G_GP_PATH', plugin_dir_path( __FILE__ ) );
define( 'LU3G_GP_URL', plugin_dir_url( __FILE__ ) );

/** Versione minima di Elementor: da qui esiste l'hook elementor/widgets/register. */
define( 'LU3G_GP_MIN_ELEMENTOR', '3.5.0' );

/**
 * Aggiornamenti automatici dalle release GitHub (file generato da lu3gofficial/lu3g-updater, non modificarlo a mano).
 * Fuori dal controllo delle dipendenze: il plugin si aggiorna anche dove Elementor o JetEngine sono spenti.
 */
require_once LU3G_GP_PATH . 'includes/class-updater.php';
LU3G_GP_Updater::init( __FILE__ );

require_once LU3G_GP_PATH . 'includes/class-dependencies.php';

/**
 * Traduzioni del plugin (cartella languages/).
 */
function lu3g_gp_load_textdomain() {
	load_plugin_textdomain( 'lu3g-gallery-prodotti', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'lu3g_gp_load_textdomain' );

/**
 * Avvio dopo il caricamento dei plugin: se manca Elementor o JetEngine compare un avviso in bacheca
 * e non si carica nient'altro (nessun widget, nessun CSS o JS).
 */
function lu3g_gp_boot() {
	if ( ! LU3G_GP_Dependencies::ok() ) {
		LU3G_GP_Dependencies::notices();
		return;
	}

	require_once LU3G_GP_PATH . 'includes/class-fields.php';
	require_once LU3G_GP_PATH . 'includes/class-source.php';
	require_once LU3G_GP_PATH . 'includes/class-image.php';
	require_once LU3G_GP_PATH . 'includes/class-plugin.php';
	LU3G_GP_Plugin::instance();
}
add_action( 'plugins_loaded', 'lu3g_gp_boot', 20 );
