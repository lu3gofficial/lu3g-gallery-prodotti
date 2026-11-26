<?php
/**
 * Integrazione con Elementor: categoria "LU3G", registrazione di CSS/JS e del widget.
 *
 * @package LU3G_Gallery_Prodotti
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LU3G_GP_Plugin {

	/** @var LU3G_GP_Plugin|null */
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );

		// Asset solo registrati: il widget li dichiara in get_style_depends / get_script_depends,
		// così Elementor li carica soltanto nelle pagine (o nei Listing Grid, nei popup…) in cui il widget c'è.
		add_action( 'elementor/frontend/after_register_styles', array( $this, 'register_styles' ) );
		add_action( 'elementor/frontend/after_register_scripts', array( $this, 'register_scripts' ) );
	}

	/**
	 * Categoria "LU3G" nel pannello dei widget, condivisa con gli altri plugin LU3G: si aggiunge solo se manca.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Gestore degli elementi.
	 */
	public function register_category( $elements_manager ) {
		$categories = method_exists( $elements_manager, 'get_categories' ) ? $elements_manager->get_categories() : array();
		if ( ! isset( $categories['lu3g'] ) ) {
			$elements_manager->add_category(
				'lu3g',
				array(
					'title' => 'LU3G',
					'icon'  => 'fa fa-plug',
				)
			);
		}
	}

	/**
	 * @param \Elementor\Widgets_Manager $widgets_manager Gestore dei widget.
	 */
	public function register_widgets( $widgets_manager ) {
		require_once LU3G_GP_PATH . 'includes/widgets/class-gallery-widget.php';
		$widgets_manager->register( new LU3G_GP_Gallery_Widget() );
	}

	public function register_styles() {
		wp_register_style( 'lu3g-gp-gallery', LU3G_GP_URL . 'assets/css/gallery.css', array(), LU3G_GP_VERSION );
		wp_register_style( 'lu3g-gp-lightbox', LU3G_GP_URL . 'assets/css/lightbox.css', array(), LU3G_GP_VERSION );
	}

	/**
	 * La lightbox è un file a parte, caricato come dipendenza della gallery: un solo script per la pagina,
	 * condiviso da tutti i widget.
	 */
	public function register_scripts() {
		wp_register_script( 'lu3g-gp-lightbox', LU3G_GP_URL . 'assets/js/lightbox.js', array(), LU3G_GP_VERSION, true );
		wp_register_script( 'lu3g-gp-gallery', LU3G_GP_URL . 'assets/js/gallery.js', array( 'elementor-frontend', 'lu3g-gp-lightbox' ), LU3G_GP_VERSION, true );
		wp_localize_script(
			'lu3g-gp-lightbox',
			'lu3gGpL10n',
			array(
				'close'   => __( 'Chiudi', 'lu3g-gallery-prodotti' ),
				'prev'    => __( 'Immagine precedente', 'lu3g-gallery-prodotti' ),
				'next'    => __( 'Immagine successiva', 'lu3g-gallery-prodotti' ),
				'dialog'  => __( 'Galleria immagini', 'lu3g-gallery-prodotti' ),
				/* translators: 1: immagine attuale, 2: totale */
				'counter' => __( '%1$s di %2$s', 'lu3g-gallery-prodotti' ),
				'pause'   => __( 'Metti in pausa lo scorrimento', 'lu3g-gallery-prodotti' ),
				'play'    => __( 'Riprendi lo scorrimento', 'lu3g-gallery-prodotti' ),
			)
		);
	}
}
