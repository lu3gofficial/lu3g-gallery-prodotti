<?php
/**
 * Widget Elementor "Gallery Prodotti" (categoria LU3G).
 *
 * Immagini da un campo Gallery di JetEngine, in quattro layout: griglia, masonry, carosello (Swiper di Elementor),
 * immagine principale + miniature. Foto di formati diversi (16:9, 9:16, 1:1…) gestite per ogni layout con
 * l'opzione "Formati misti". Animazioni d'entrata e hover solo con transform/opacity, lightbox leggera propria.
 *
 * Regole LU3G rispettate qui:
 * - niente get_settings() in get_style_depends()/get_script_depends() sul widget "modello" (errore fatale nell'editor);
 * - nessun content_template(): render() usa wp_get_attachment_image(), Elementor ridisegna dal server;
 * - ID dei controlli tutti diversi (Elementor sovrascrive in silenzio i doppioni);
 * - nessun elemento con la classe "elementor".
 *
 * @package LU3G_Gallery_Prodotti
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

class LU3G_GP_Gallery_Widget extends Widget_Base {

	/** @var int Contatore delle istanze nella pagina: nei Listing Grid lo stesso widget si ripete. */
	private static $instances = 0;

	public function get_name() {
		return 'lu3g-gallery-prodotti';
	}

	public function get_title() {
		return esc_html__( 'Gallery Prodotti LU3G', 'lu3g-gallery-prodotti' );
	}

	public function get_icon() {
		return 'eicon-gallery-justified';
	}

	public function get_categories() {
		return array( 'lu3g' );
	}

	public function get_keywords() {
		return array( 'gallery', 'galleria', 'prodotto', 'jetengine', 'immagini', 'carosello', 'masonry', 'lightbox', 'lu3g' );
	}

	/**
	 * CSS caricato solo dove c'è il widget. Quello di Swiper (handle di Elementor "swiper" ed "e-swiper") solo per
	 * il carosello. Nell'editor si carica tutto senza leggere le impostazioni (il widget "modello" non ha dati).
	 */
	public function get_style_depends() {
		$deps = array( 'lu3g-gp-gallery', 'lu3g-gp-lightbox' );
		if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			$deps[] = 'swiper';
			$deps[] = 'e-swiper';
		} elseif ( ! ( method_exists( $this, 'is_type_instance' ) && $this->is_type_instance() ) && 'carousel' === $this->get_settings( 'layout' ) ) {
			$deps[] = 'swiper';
			$deps[] = 'e-swiper';
		}
		return $deps;
	}

	public function get_script_depends() {
		return array( 'lu3g-gp-lightbox', 'lu3g-gp-gallery' );
	}

	/** Le impostazioni cambiano il markup: niente cache dell'output di Elementor (dentro i listing cambia il post). */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/* ------------------------------------------------------------------ Opzioni condivise */

	private function ratios() {
		return array(
			'1 / 1'  => '1:1 ' . esc_html__( '(quadrata)', 'lu3g-gallery-prodotti' ),
			'4 / 3'  => '4:3',
			'3 / 2'  => '3:2',
			'16 / 9' => '16:9',
			'3 / 4'  => '3:4',
			'2 / 3'  => '2:3',
			'4 / 5'  => '4:5',
			'9 / 16' => '9:16',
		);
	}

	private function positions() {
		return array(
			'center center' => esc_html__( 'Centro', 'lu3g-gallery-prodotti' ),
			'center top'    => esc_html__( 'In alto', 'lu3g-gallery-prodotti' ),
			'center bottom' => esc_html__( 'In basso', 'lu3g-gallery-prodotti' ),
			'left center'   => esc_html__( 'A sinistra', 'lu3g-gallery-prodotti' ),
			'right center'  => esc_html__( 'A destra', 'lu3g-gallery-prodotti' ),
		);
	}

	private function cond_layout( $layout ) {
		return array( 'layout' => $layout );
	}

	/* ------------------------------------------------------------------ Controlli */

	protected function register_controls() {
		$this->controls_source();
		$this->controls_layout();
		$this->controls_images();
		$this->controls_animation();
		$this->controls_lightbox();
		$this->style_images();
		$this->style_hover();
		$this->style_captions();
		$this->style_nav();
		$this->style_thumbs();
		$this->style_lightbox();
	}

	private function controls_source() {
		$this->start_controls_section( 'section_source', array( 'label' => esc_html__( 'Sorgente', 'lu3g-gallery-prodotti' ) ) );

		$fields = LU3G_GP_Fields::options();
		$this->add_control(
			'source_field',
			array(
				'label'       => esc_html__( 'Campo Gallery di JetEngine', 'lu3g-gallery-prodotti' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => $fields,
				'default'     => '',
				'label_block' => true,
			)
		);
		$this->add_control(
			'source_field_custom',
			array(
				'label'       => esc_html__( 'Oppure scrivi il nome del meta field', 'lu3g-gallery-prodotti' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'galleria_prodotto',
				'description' => esc_html__( 'Se compilato vale questo. Per una pagina opzioni puoi scrivere pagina::campo.', 'lu3g-gallery-prodotti' ),
				'label_block' => true,
				'ai'          => array( 'active' => false ),
			)
		);
		if ( count( $fields ) < 2 ) {
			$this->add_control(
				'source_fields_none',
				array(
					'type'            => Controls_Manager::RAW_HTML,
					'raw'             => esc_html__( 'Non ho trovato campi Gallery in JetEngine: scrivi il nome del campo qui sopra.', 'lu3g-gallery-prodotti' ),
					'content_classes' => 'elementor-panel-alert elementor-panel-alert-warning',
				)
			);
		}
		$this->add_control(
			'source_context',
			array(
				'label'   => esc_html__( 'Prendi le immagini da', 'lu3g-gallery-prodotti' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'current',
				'options' => array(
					'current' => esc_html__( 'Post corrente (anche nei Listing Grid)', 'lu3g-gallery-prodotti' ),
					'post'    => esc_html__( 'Un post specifico (ID)', 'lu3g-gallery-prodotti' ),
					'option'  => esc_html__( 'Pagina opzioni di JetEngine', 'lu3g-gallery-prodotti' ),
				),
			)
		);
		$this->add_control(
			'source_post_id',
			array(
				'label'     => esc_html__( 'ID del post', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'condition' => array( 'source_context' => 'post' ),
			)
		);
		$this->add_control(
			'source_option_page',
			array(
				'label'     => esc_html__( 'Pagina opzioni', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::SELECT,
				'options'   => LU3G_GP_Fields::option_pages(),
				'default'   => '',
				'condition' => array( 'source_context' => 'option' ),
			)
		);
		$this->add_control(
			'empty_behavior',
			array(
				'label'     => esc_html__( 'Se il campo è vuoto', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'hide',
				'separator' => 'before',
				'options'   => array(
					'hide'        => esc_html__( 'Nascondi il widget', 'lu3g-gallery-prodotti' ),
					'featured'    => esc_html__( "Mostra l'immagine in evidenza", 'lu3g-gallery-prodotti' ),
					'placeholder' => esc_html__( 'Mostra un segnaposto (solo nell\'editor)', 'lu3g-gallery-prodotti' ),
				),
			)
		);
		$this->add_control(
			'max_images',
			array(
				'label'       => esc_html__( 'Numero massimo di immagini', 'lu3g-gallery-prodotti' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'default'     => 0,
				'description' => esc_html__( '0 = tutte.', 'lu3g-gallery-prodotti' ),
			)
		);
		$this->add_control(
			'order',
			array(
				'label'   => esc_html__( 'Ordine', 'lu3g-gallery-prodotti' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'default',
				'options' => array(
					'default' => esc_html__( 'Come nel backend', 'lu3g-gallery-prodotti' ),
					'random'  => esc_html__( 'Casuale', 'lu3g-gallery-prodotti' ),
				),
			)
		);
		$this->add_control(
			'skip_first',
			array(
				'label'        => esc_html__( 'Escludi la prima immagine', 'lu3g-gallery-prodotti' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'description'  => esc_html__( 'Utile se la prima è già mostrata come immagine in evidenza.', 'lu3g-gallery-prodotti' ),
			)
		);
		$this->end_controls_section();
	}

	private function controls_layout() {
		$this->start_controls_section( 'section_layout', array( 'label' => esc_html__( 'Layout', 'lu3g-gallery-prodotti' ) ) );

		$this->add_control(
			'layout',
			array(
				'label'   => esc_html__( 'Layout', 'lu3g-gallery-prodotti' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'grid',
				'options' => array(
					'grid'     => esc_html__( 'Griglia', 'lu3g-gallery-prodotti' ),
					'masonry'  => esc_html__( 'Masonry', 'lu3g-gallery-prodotti' ),
					'carousel' => esc_html__( 'Carosello / slider', 'lu3g-gallery-prodotti' ),
					'product'  => esc_html__( 'Immagine principale + miniature', 'lu3g-gallery-prodotti' ),
				),
			)
		);

		// Griglia.
		$this->add_responsive_control(
			'grid_columns',
			array(
				'label'          => esc_html__( 'Colonne', 'lu3g-gallery-prodotti' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 8,
				'default'        => 3,
				'tablet_default' => 2,
				'mobile_default' => 2,
				'selectors'      => array( '{{WRAPPER}} .lu3g-gp' => '--gp-cols: {{VALUE}};' ),
				'condition'      => array( 'layout' => array( 'grid', 'masonry' ) ),
			)
		);
		$this->add_control(
			'grid_mix',
			array(
				'label'       => esc_html__( 'Formati misti (16:9, 9:16…)', 'lu3g-gallery-prodotti' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'crop',
				'options'     => array(
					'crop'    => esc_html__( 'Ritaglia tutte alla stessa proporzione', 'lu3g-gallery-prodotti' ),
					'contain' => esc_html__( 'Mostrale intere nello stesso riquadro', 'lu3g-gallery-prodotti' ),
					'span'    => esc_html__( 'Verticali su due righe, orizzontali su due colonne', 'lu3g-gallery-prodotti' ),
				),
				'description' => esc_html__( 'Con "due righe / due colonne" le celle si incastrano da sole, senza buchi.', 'lu3g-gallery-prodotti' ),
				'condition'   => $this->cond_layout( 'grid' ),
			)
		);
		$this->add_control(
			'masonry_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Il masonry tiene la proporzione originale di ogni foto e le dispone per righe, nella colonna più corta.', 'lu3g-gallery-prodotti' ),
				'content_classes' => 'elementor-descriptor',
				'condition'       => $this->cond_layout( 'masonry' ),
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => esc_html__( 'Spazio tra le immagini', 'lu3g-gallery-prodotti' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 12 ),
				'selectors'  => array( '{{WRAPPER}} .lu3g-gp' => '--gp-gap: {{SIZE}}{{UNIT}};' ),
			)
		);

		// Carosello.
		$this->add_control(
			'carousel_mode',
			array(
				'label'     => esc_html__( 'Formati misti (16:9, 9:16…)', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'height',
				'separator' => 'before',
				'options'   => array(
					'height' => esc_html__( 'Stessa altezza, larghezza secondo la foto', 'lu3g-gallery-prodotti' ),
					'ratio'  => esc_html__( 'Stessa proporzione per tutte le slide', 'lu3g-gallery-prodotti' ),
				),
				'condition' => $this->cond_layout( 'carousel' ),
			)
		);
		$this->add_responsive_control(
			'carousel_height',
			array(
				'label'          => esc_html__( 'Altezza delle slide', 'lu3g-gallery-prodotti' ),
				'type'           => Controls_Manager::SLIDER,
				'size_units'     => array( 'px', 'vh', 'em' ),
				'range'          => array(
					'px' => array( 'min' => 120, 'max' => 900 ),
					'vh' => array( 'min' => 10, 'max' => 100 ),
				),
				'default'        => array( 'unit' => 'px', 'size' => 420 ),
				'tablet_default' => array( 'unit' => 'px', 'size' => 340 ),
				'mobile_default' => array( 'unit' => 'px', 'size' => 260 ),
				'selectors'      => array( '{{WRAPPER}} .lu3g-gp' => '--gp-h: {{SIZE}}{{UNIT}};' ),
				'condition'      => array(
					'layout'        => 'carousel',
					'carousel_mode' => 'height',
				),
			)
		);
		$this->add_responsive_control(
			'carousel_spv',
			array(
				'label'          => esc_html__( 'Slide visibili', 'lu3g-gallery-prodotti' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 8,
				'default'        => 3,
				'tablet_default' => 2,
				'mobile_default' => 1,
				'selectors'      => array( '{{WRAPPER}} .lu3g-gp' => '--gp-spv: {{VALUE}};' ),
				'condition'      => array(
					'layout'        => 'carousel',
					'carousel_mode' => 'ratio',
				),
			)
		);
		$this->add_control(
			'carousel_fit',
			array(
				'label'     => esc_html__( 'Foto nella slide', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'cover',
				'options'   => array(
					'cover'   => esc_html__( 'Ritagliata per riempire', 'lu3g-gallery-prodotti' ),
					'contain' => esc_html__( 'Intera, con lo sfondo ai lati', 'lu3g-gallery-prodotti' ),
				),
				'condition' => array(
					'layout'        => 'carousel',
					'carousel_mode' => 'ratio',
				),
			)
		);
		$this->add_control(
			'carousel_arrows',
			array(
				'label'        => esc_html__( 'Frecce', 'lu3g-gallery-prodotti' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => $this->cond_layout( 'carousel' ),
			)
		);
		$this->add_control(
			'carousel_dots',
			array(
				'label'        => esc_html__( 'Puntini', 'lu3g-gallery-prodotti' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => $this->cond_layout( 'carousel' ),
			)
		);
		$this->add_control(
			'carousel_loop',
			array(
				'label'        => esc_html__( 'Ciclo continuo', 'lu3g-gallery-prodotti' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => $this->cond_layout( 'carousel' ),
			)
		);
		$this->add_control(
			'carousel_autoplay',
			array(
				'label'        => esc_html__( 'Scorrimento automatico', 'lu3g-gallery-prodotti' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'description'  => esc_html__( 'Si ferma al passaggio del mouse e col focus; compare un tasto pausa.', 'lu3g-gallery-prodotti' ),
				'condition'    => $this->cond_layout( 'carousel' ),
			)
		);
		$this->add_control(
			'carousel_interval',
			array(
				'label'     => esc_html__( 'Intervallo (ms)', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1000,
				'step'      => 500,
				'default'   => 4000,
				'condition' => array(
					'layout'            => 'carousel',
					'carousel_autoplay' => 'yes',
				),
			)
		);
		$this->add_control(
			'carousel_speed',
			array(
				'label'     => esc_html__( 'Durata della transizione (ms)', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 100,
				'step'      => 50,
				'default'   => 600,
				'condition' => $this->cond_layout( 'carousel' ),
			)
		);

		// Immagine principale + miniature.
		$this->add_control(
			'product_mode',
			array(
				'label'     => esc_html__( 'Formati misti (16:9, 9:16…)', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'frame',
				'separator' => 'before',
				'options'   => array(
					'frame' => esc_html__( 'Riquadro fisso, foto intera', 'lu3g-gallery-prodotti' ),
					'adapt' => esc_html__( 'Il riquadro si adatta alla foto', 'lu3g-gallery-prodotti' ),
					'crop'  => esc_html__( 'Riquadro fisso, foto ritagliata', 'lu3g-gallery-prodotti' ),
				),
				'description' => esc_html__( 'Con il riquadro fisso una foto verticale non allunga la pagina.', 'lu3g-gallery-prodotti' ),
				'condition' => $this->cond_layout( 'product' ),
			)
		);
		$this->add_responsive_control(
			'product_ratio',
			array(
				'label'     => esc_html__( 'Proporzione del riquadro', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '1 / 1',
				'options'   => $this->ratios(),
				'selectors' => array( '{{WRAPPER}} .lu3g-gp' => '--gp-stage: {{VALUE}};' ),
				'condition' => array(
					'layout'        => 'product',
					'product_mode!' => 'adapt',
				),
			)
		);
		$this->add_control(
			'product_bg',
			array(
				'label'     => esc_html__( 'Spazio intorno alla foto', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'blur',
				'options'   => array(
					'blur'  => esc_html__( 'La foto stessa, sfocata (niente bande ai lati)', 'lu3g-gallery-prodotti' ),
					'color' => esc_html__( 'Colore di sfondo (tab Stile)', 'lu3g-gallery-prodotti' ),
				),
				'condition' => array(
					'layout'       => 'product',
					'product_mode' => 'frame',
				),
			)
		);
		$this->add_control(
			'thumbs_position',
			array(
				'label'       => esc_html__( 'Miniature', 'lu3g-gallery-prodotti' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'bottom',
				'options'     => array(
					'bottom' => esc_html__( 'Sotto', 'lu3g-gallery-prodotti' ),
					'left'   => esc_html__( 'A sinistra', 'lu3g-gallery-prodotti' ),
					'right'  => esc_html__( 'A destra', 'lu3g-gallery-prodotti' ),
					'none'   => esc_html__( 'Nessuna', 'lu3g-gallery-prodotti' ),
				),
				'description' => esc_html__( 'Di lato da tablet in su; su mobile vanno sotto. Per la scheda prodotto classica (foto grande e miniature grandi accanto): "A destra" + Stile → Miniature, larghezza in % e proporzione 3:4.', 'lu3g-gallery-prodotti' ),
				'condition'   => $this->cond_layout( 'product' ),
			)
		);
		$this->add_control(
			'thumbs_arrows',
			array(
				'label'        => esc_html__( 'Frecce sulle miniature', 'lu3g-gallery-prodotti' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'description'  => esc_html__( 'Passano alla foto precedente/successiva; la colonna delle miniature segue.', 'lu3g-gallery-prodotti' ),
				'condition'    => array(
					'layout'           => 'product',
					'thumbs_position!' => 'none',
				),
			)
		);
		$this->add_control(
			'product_transition',
			array(
				'label'     => esc_html__( 'Passaggio tra le immagini', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'fade',
				'options'   => array(
					'fade'  => esc_html__( 'Dissolvenza', 'lu3g-gallery-prodotti' ),
					'slide' => esc_html__( 'Scorrimento', 'lu3g-gallery-prodotti' ),
					'zoom'  => esc_html__( 'Dissolvenza con zoom', 'lu3g-gallery-prodotti' ),
				),
				'condition' => $this->cond_layout( 'product' ),
			)
		);
		$this->add_control(
			'product_speed',
			array(
				'label'     => esc_html__( 'Durata del passaggio (ms)', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 100,
				'step'      => 50,
				'default'   => 450,
				'selectors' => array( '{{WRAPPER}} .lu3g-gp' => '--gp-speed: {{VALUE}}ms;' ),
				'condition' => $this->cond_layout( 'product' ),
			)
		);
		$this->add_control(
			'product_arrows',
			array(
				'label'        => esc_html__( 'Frecce sulla foto principale', 'lu3g-gallery-prodotti' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => $this->cond_layout( 'product' ),
			)
		);
		$this->add_control(
			'product_counter',
			array(
				'label'        => esc_html__( 'Contatore (2 / 6)', 'lu3g-gallery-prodotti' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'condition'    => $this->cond_layout( 'product' ),
			)
		);
		$this->end_controls_section();
	}

	private function controls_images() {
		$this->start_controls_section( 'section_images', array( 'label' => esc_html__( 'Immagini', 'lu3g-gallery-prodotti' ) ) );

		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'    => 'image',
				'default' => 'large',
				'exclude' => array( 'custom' ),
			)
		);
		$this->add_group_control(
			Group_Control_Image_Size::get_type(),
			array(
				'name'      => 'thumb',
				'label'     => esc_html__( 'Misura delle miniature', 'lu3g-gallery-prodotti' ),
				'default'   => 'thumbnail',
				'exclude'   => array( 'custom' ),
				'condition' => $this->cond_layout( 'product' ),
			)
		);
		$this->add_responsive_control(
			'ratio',
			array(
				'label'      => esc_html__( 'Proporzione', 'lu3g-gallery-prodotti' ),
				'type'       => Controls_Manager::SELECT,
				'default'    => '1 / 1',
				'options'    => $this->ratios(),
				'selectors'  => array( '{{WRAPPER}} .lu3g-gp' => '--gp-box: {{VALUE}};' ),
				'conditions' => array(
					'relation' => 'or',
					'terms'    => array(
						array(
							'terms' => array(
								array(
									'name'  => 'layout',
									'value' => 'grid',
								),
								array(
									'name'     => 'grid_mix',
									'operator' => 'in',
									'value'    => array( 'crop', 'contain' ),
								),
							),
						),
						array(
							'terms' => array(
								array(
									'name'  => 'layout',
									'value' => 'carousel',
								),
								array(
									'name'  => 'carousel_mode',
									'value' => 'ratio',
								),
							),
						),
					),
				),
			)
		);
		$this->add_responsive_control(
			'object_position',
			array(
				'label'       => esc_html__( 'Punto da tenere quando si ritaglia', 'lu3g-gallery-prodotti' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'center center',
				'options'     => $this->positions(),
				'selectors'   => array( '{{WRAPPER}} .lu3g-gp' => '--gp-pos: {{VALUE}};' ),
				'description' => esc_html__( 'Per i prodotti fotografati dall\'alto o dal basso.', 'lu3g-gallery-prodotti' ),
			)
		);
		$this->add_control(
			'first_eager',
			array(
				'label'        => esc_html__( 'Prima immagine senza lazy load', 'lu3g-gallery-prodotti' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'description'  => esc_html__( 'Attivalo se la gallery è in cima alla pagina (sopra la piega): la prima foto si carica subito.', 'lu3g-gallery-prodotti' ),
			)
		);
		$this->add_control(
			'caption_display',
			array(
				'label'     => esc_html__( 'Didascalia', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'none',
				'separator' => 'before',
				'options'   => array(
					'none'    => esc_html__( 'Nessuna', 'lu3g-gallery-prodotti' ),
					'below'   => esc_html__( 'Sotto la foto', 'lu3g-gallery-prodotti' ),
					'overlay' => esc_html__( 'Sopra la foto, in basso', 'lu3g-gallery-prodotti' ),
					'hover'   => esc_html__( 'Sopra la foto, al passaggio del mouse', 'lu3g-gallery-prodotti' ),
				),
			)
		);
		$this->add_control(
			'caption_source',
			array(
				'label'       => esc_html__( 'Testo della didascalia', 'lu3g-gallery-prodotti' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'auto',
				'options'     => array(
					'auto'        => esc_html__( 'Didascalia, se manca il testo alternativo', 'lu3g-gallery-prodotti' ),
					'caption'     => esc_html__( 'Didascalia', 'lu3g-gallery-prodotti' ),
					'title'       => esc_html__( 'Titolo', 'lu3g-gallery-prodotti' ),
					'alt'         => esc_html__( 'Testo alternativo', 'lu3g-gallery-prodotti' ),
					'description' => esc_html__( 'Descrizione', 'lu3g-gallery-prodotti' ),
				),
				'description' => esc_html__( 'Vale anche per la lightbox. Sono i campi dell\'immagine nella Libreria media.', 'lu3g-gallery-prodotti' ),
			)
		);
		$this->end_controls_section();
	}

	private function controls_animation() {
		$this->start_controls_section( 'section_animation', array( 'label' => esc_html__( 'Animazioni', 'lu3g-gallery-prodotti' ) ) );

		$this->add_control(
			'entrance',
			array(
				'label'   => esc_html__( 'Entrata allo scroll', 'lu3g-gallery-prodotti' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'fade-up',
				'options' => array(
					'none'    => esc_html__( 'Nessuna', 'lu3g-gallery-prodotti' ),
					'fade'    => esc_html__( 'Dissolvenza', 'lu3g-gallery-prodotti' ),
					'fade-up' => esc_html__( 'Dissolvenza dal basso', 'lu3g-gallery-prodotti' ),
					'zoom'    => esc_html__( 'Zoom', 'lu3g-gallery-prodotti' ),
				),
			)
		);
		$this->add_control(
			'entrance_duration',
			array(
				'label'     => esc_html__( 'Durata (ms)', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 100,
				'step'      => 50,
				'default'   => 700,
				'selectors' => array( '{{WRAPPER}} .lu3g-gp' => '--gp-enter-dur: {{VALUE}}ms;' ),
				'condition' => array( 'entrance!' => 'none' ),
			)
		);
		$this->add_control(
			'entrance_stagger',
			array(
				'label'       => esc_html__( 'Cascata: ritardo tra una foto e l\'altra (ms)', 'lu3g-gallery-prodotti' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'step'        => 10,
				'default'     => 90,
				'condition'   => array( 'entrance!' => 'none' ),
			)
		);
		$this->add_control(
			'entrance_delay',
			array(
				'label'     => esc_html__( 'Ritardo iniziale (ms)', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 0,
				'step'      => 50,
				'default'   => 0,
				'condition' => array( 'entrance!' => 'none' ),
			)
		);
		$this->add_control(
			'hover_heading',
			array(
				'label'     => esc_html__( 'Al passaggio del mouse', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);
		$this->add_control(
			'hover_zoom',
			array(
				'label'        => esc_html__( 'Zoom', 'lu3g-gallery-prodotti' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->add_control(
			'hover_overlay',
			array(
				'label'        => esc_html__( 'Overlay colorato con icona', 'lu3g-gallery-prodotti' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'overlay_icon',
			array(
				'label'     => esc_html__( 'Icona', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'zoom',
				'options'   => array(
					'zoom'   => esc_html__( 'Lente', 'lu3g-gallery-prodotti' ),
					'plus'   => esc_html__( 'Più', 'lu3g-gallery-prodotti' ),
					'expand' => esc_html__( 'Espandi', 'lu3g-gallery-prodotti' ),
					'none'   => esc_html__( 'Nessuna', 'lu3g-gallery-prodotti' ),
				),
				'condition' => array( 'hover_overlay' => 'yes' ),
			)
		);
		$this->add_control(
			'hover_gray',
			array(
				'label'        => esc_html__( 'Da bianco e nero a colori', 'lu3g-gallery-prodotti' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);
		$this->add_control(
			'motion_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Con "Riduci movimento" attivo sul dispositivo del visitatore le animazioni non partono e le foto compaiono subito.', 'lu3g-gallery-prodotti' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->end_controls_section();
	}

	private function controls_lightbox() {
		$this->start_controls_section( 'section_lightbox', array( 'label' => esc_html__( 'Lightbox', 'lu3g-gallery-prodotti' ) ) );
		$this->add_control(
			'lightbox',
			array(
				'label'        => esc_html__( 'Apri le foto a schermo intero', 'lu3g-gallery-prodotti' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => esc_html__( 'Lightbox di LU3G: tastiera (frecce, Esc), swipe su mobile. Quella di Elementor sulle foto del widget viene spenta.', 'lu3g-gallery-prodotti' ),
			)
		);
		$this->add_control(
			'lightbox_caption',
			array(
				'label'        => esc_html__( 'Didascalia nella lightbox', 'lu3g-gallery-prodotti' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'lightbox' => 'yes' ),
			)
		);
		$this->add_control(
			'lightbox_counter',
			array(
				'label'        => esc_html__( 'Contatore', 'lu3g-gallery-prodotti' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array( 'lightbox' => 'yes' ),
			)
		);
		$this->end_controls_section();
	}

	/* ------------------------------------------------------------------ Tab Stile */

	private function style_images() {
		$this->start_controls_section(
			'section_style_images',
			array(
				'label' => esc_html__( 'Immagini', 'lu3g-gallery-prodotti' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'img_radius',
			array(
				'label'      => esc_html__( 'Arrotondamento', 'lu3g-gallery-prodotti' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lu3g-gp' => '--gp-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'img_border',
				'selector' => '{{WRAPPER}} .lu3g-gp__media',
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'img_shadow',
				'selector' => '{{WRAPPER}} .lu3g-gp__media',
			)
		);
		$this->add_control(
			'img_bg',
			array(
				'label'       => esc_html__( 'Sfondo dietro le foto intere', 'lu3g-gallery-prodotti' ),
				'type'        => Controls_Manager::COLOR,
				'description' => esc_html__( 'Si vede ai lati quando una foto è mostrata intera in un riquadro di proporzione diversa.', 'lu3g-gallery-prodotti' ),
				'selectors'   => array( '{{WRAPPER}} .lu3g-gp' => '--gp-bg: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	private function style_hover() {
		$this->start_controls_section(
			'section_style_hover',
			array(
				'label' => esc_html__( 'Hover e overlay', 'lu3g-gallery-prodotti' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'hover_scale',
			array(
				'label'     => esc_html__( 'Quanto ingrandire', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min'  => 1,
						'max'  => 1.4,
						'step' => 0.01,
					),
				),
				'default'   => array( 'size' => 1.06 ),
				'selectors' => array( '{{WRAPPER}} .lu3g-gp' => '--gp-zoom: {{SIZE}};' ),
				'condition' => array( 'hover_zoom' => 'yes' ),
			)
		);
		$this->add_control(
			'overlay_color',
			array(
				'label'     => esc_html__( 'Colore overlay', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lu3g-gp' => '--gp-ov: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'overlay_icon_color',
			array(
				'label'     => esc_html__( 'Colore icona', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lu3g-gp' => '--gp-ov-icon: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'overlay_icon_size',
			array(
				'label'     => esc_html__( 'Dimensione icona', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 16, 'max' => 96 ) ),
				'selectors' => array( '{{WRAPPER}} .lu3g-gp' => '--gp-ov-size: {{SIZE}}px;' ),
			)
		);
		$this->end_controls_section();
	}

	private function style_captions() {
		$this->start_controls_section(
			'section_style_captions',
			array(
				'label'     => esc_html__( 'Didascalie', 'lu3g-gallery-prodotti' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'caption_display!' => 'none' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'caption_typo',
				'selector' => '{{WRAPPER}} .lu3g-gp__caption',
			)
		);
		$this->add_control(
			'caption_color',
			array(
				'label'     => esc_html__( 'Colore testo', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lu3g-gp' => '--gp-cap-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'caption_bg',
			array(
				'label'     => esc_html__( 'Sfondo', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lu3g-gp' => '--gp-cap-bg: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'caption_align',
			array(
				'label'     => esc_html__( 'Allineamento', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array(
						'title' => esc_html__( 'Sinistra', 'lu3g-gallery-prodotti' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => esc_html__( 'Centro', 'lu3g-gallery-prodotti' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => esc_html__( 'Destra', 'lu3g-gallery-prodotti' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array( '{{WRAPPER}} .lu3g-gp__caption' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'caption_padding',
			array(
				'label'      => esc_html__( 'Spaziatura interna', 'lu3g-gallery-prodotti' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array( '{{WRAPPER}} .lu3g-gp__caption' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	private function style_nav() {
		$this->start_controls_section(
			'section_style_nav',
			array(
				'label'     => esc_html__( 'Frecce e puntini', 'lu3g-gallery-prodotti' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'layout' => array( 'carousel', 'product' ) ),
			)
		);
		$this->add_control(
			'arrow_size',
			array(
				'label'     => esc_html__( 'Dimensione frecce', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 24, 'max' => 80 ) ),
				'selectors' => array( '{{WRAPPER}} .lu3g-gp' => '--gp-arrow: {{SIZE}}px;' ),
			)
		);
		$this->start_controls_tabs( 'arrow_tabs' );
		$this->start_controls_tab( 'arrow_tab_normal', array( 'label' => esc_html__( 'Normale', 'lu3g-gallery-prodotti' ) ) );
		$this->add_control(
			'arrow_color',
			array(
				'label'     => esc_html__( 'Colore freccia', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lu3g-gp' => '--gp-arrow-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'arrow_bg',
			array(
				'label'     => esc_html__( 'Sfondo freccia', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lu3g-gp' => '--gp-arrow-bg: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();
		$this->start_controls_tab( 'arrow_tab_hover', array( 'label' => esc_html__( 'Hover', 'lu3g-gallery-prodotti' ) ) );
		$this->add_control(
			'arrow_color_hover',
			array(
				'label'     => esc_html__( 'Colore freccia', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lu3g-gp' => '--gp-arrow-color-h: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'arrow_bg_hover',
			array(
				'label'     => esc_html__( 'Sfondo freccia', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lu3g-gp' => '--gp-arrow-bg-h: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->add_control(
			'dot_color',
			array(
				'label'     => esc_html__( 'Colore puntini', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .lu3g-gp' => '--gp-dot: {{VALUE}};' ),
				'condition' => array( 'layout' => 'carousel' ),
			)
		);
		$this->add_control(
			'dot_active_color',
			array(
				'label'     => esc_html__( 'Colore puntino attivo', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lu3g-gp' => '--gp-dot-active: {{VALUE}};' ),
				'condition' => array( 'layout' => 'carousel' ),
			)
		);
		$this->add_control(
			'dot_size',
			array(
				'label'     => esc_html__( 'Dimensione puntini', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 4, 'max' => 20 ) ),
				'selectors' => array( '{{WRAPPER}} .lu3g-gp' => '--gp-dot-size: {{SIZE}}px;' ),
				'condition' => array( 'layout' => 'carousel' ),
			)
		);
		$this->end_controls_section();
	}

	private function style_thumbs() {
		$this->start_controls_section(
			'section_style_thumbs',
			array(
				'label'     => esc_html__( 'Miniature', 'lu3g-gallery-prodotti' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array(
					'layout'           => 'product',
					'thumbs_position!' => 'none',
				),
			)
		);
		$this->add_responsive_control(
			'thumb_width',
			array(
				'label'       => esc_html__( 'Larghezza', 'lu3g-gallery-prodotti' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( 'px', '%' ),
				'range'       => array(
					'px' => array( 'min' => 40, 'max' => 400 ),
					'%'  => array( 'min' => 8, 'max' => 40 ),
				),
				'description' => esc_html__( 'Miniature di lato: larghezza della colonna (in % rispetto al widget). Sotto: larghezza di ogni miniatura.', 'lu3g-gallery-prodotti' ),
				'selectors'   => array( '{{WRAPPER}} .lu3g-gp' => '--gp-thumb: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'thumb_ratio',
			array(
				'label'     => esc_html__( 'Proporzione delle miniature', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '1 / 1',
				'options'   => $this->ratios(),
				'selectors' => array( '{{WRAPPER}} .lu3g-gp' => '--gp-thumb-ratio: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'thumb_gap',
			array(
				'label'     => esc_html__( 'Spazio tra le miniature', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors' => array( '{{WRAPPER}} .lu3g-gp' => '--gp-thumb-gap: {{SIZE}}px;' ),
			)
		);
		$this->add_control(
			'thumb_radius',
			array(
				'label'     => esc_html__( 'Arrotondamento', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors' => array( '{{WRAPPER}} .lu3g-gp' => '--gp-thumb-radius: {{SIZE}}px;' ),
			)
		);
		$this->add_control(
			'thumb_opacity',
			array(
				'label'     => esc_html__( 'Opacità delle miniature non attive', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min'  => 0.2,
						'max'  => 1,
						'step' => 0.05,
					),
				),
				'selectors' => array( '{{WRAPPER}} .lu3g-gp' => '--gp-thumb-op: {{SIZE}};' ),
			)
		);
		$this->add_control(
			'thumb_active_color',
			array(
				'label'     => esc_html__( 'Bordo della miniatura attiva', 'lu3g-gallery-prodotti' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .lu3g-gp' => '--gp-thumb-active: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	private function style_lightbox() {
		$this->start_controls_section(
			'section_style_lightbox',
			array(
				'label'     => esc_html__( 'Lightbox', 'lu3g-gallery-prodotti' ),
				'tab'       => Controls_Manager::TAB_STYLE,
				'condition' => array( 'lightbox' => 'yes' ),
			)
		);
		// La lightbox vive fuori dal widget (in fondo alla pagina): i colori passano dal JS, non dai selettori.
		$this->add_control(
			'lb_bg',
			array(
				'label' => esc_html__( 'Sfondo', 'lu3g-gallery-prodotti' ),
				'type'  => Controls_Manager::COLOR,
				'alpha' => true,
			)
		);
		$this->add_control(
			'lb_color',
			array(
				'label' => esc_html__( 'Testi e pulsanti', 'lu3g-gallery-prodotti' ),
				'type'  => Controls_Manager::COLOR,
			)
		);
		$this->end_controls_section();
	}

	/* ------------------------------------------------------------------ Output */

	protected function render() {
		$s      = $this->get_settings_for_display();
		$editor = \Elementor\Plugin::$instance->editor->is_edit_mode();
		$res    = LU3G_GP_Source::resolve( $s );
		$layout = in_array( $s['layout'] ?? 'grid', array( 'grid', 'masonry', 'carousel', 'product' ), true ) ? $s['layout'] : 'grid';

		$images  = array();
		$caption = sanitize_key( $s['caption_source'] ?? 'auto' );
		foreach ( $res['items'] as $i => $item ) {
			$img = LU3G_GP_Image::build(
				$item,
				array(
					'size'    => $s['image_size'] ?? 'large',
					'eager'   => 0 === $i && 'yes' === ( $s['first_eager'] ?? '' ),
					'caption' => $caption,
				)
			);
			if ( $img ) {
				$images[] = $img;
			}
		}

		if ( ! $images ) {
			$this->render_empty( $res, $s, $editor, $layout );
			return;
		}
		$this->render_gallery( $images, $s, $layout, $editor );
	}

	/** Campo non scelto o vuoto: niente sul sito, un avviso (e se richiesto un segnaposto) nell'editor. */
	private function render_empty( array $res, array $s, $editor, $layout ) {
		if ( ! $editor ) {
			// Il contenitore di Elementor resta (margini compresi): il CSS lo nasconde grazie a questo segnale.
			echo '<div class="lu3g-gp-empty" hidden></div>';
			return;
		}
		if ( 'no_field' === $res['state'] ) {
			$msg = esc_html__( 'Gallery Prodotti LU3G: scegli il campo Gallery di JetEngine (Contenuto → Sorgente).', 'lu3g-gallery-prodotti' );
		} else {
			/* translators: %s: nome del campo */
			$msg = sprintf( esc_html__( 'Gallery Prodotti LU3G: il campo "%s" è vuoto per questo contenuto.', 'lu3g-gallery-prodotti' ), esc_html( $res['field'] ) );
			if ( 'hide' === ( $s['empty_behavior'] ?? 'hide' ) ) {
				$msg .= ' ' . esc_html__( 'Sul sito il widget non si vedrà.', 'lu3g-gallery-prodotti' );
			}
		}
		echo '<div class="lu3g-gp-notice">' . $msg . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- già escapato

		if ( 'placeholder' === ( $s['empty_behavior'] ?? '' ) || 'no_field' === $res['state'] ) {
			$this->render_gallery( $this->placeholders(), $s, $layout, true );
		}
	}

	/** Segnaposto solo per l'editor: sei immagini SVG di formati diversi, per vedere come si comporta il layout. */
	private function placeholders() {
		$out = array();
		foreach ( array( array( 16, 9 ), array( 9, 16 ), array( 1, 1 ), array( 4, 3 ), array( 3, 4 ), array( 16, 9 ) ) as $i => $r ) {
			$w     = $r[0] * 60;
			$h     = $r[1] * 60;
			$label = $r[0] . ':' . $r[1];
			$svg   = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '"><rect width="100%" height="100%" fill="#e7e4dc"/><text x="50%" y="50%" fill="#8a857a" font-family="sans-serif" font-size="' . (int) ( min( $w, $h ) / 5 ) . '" text-anchor="middle" dominant-baseline="middle">' . $label . '</text></svg>';
			$src   = 'data:image/svg+xml;charset=utf-8,' . rawurlencode( $svg );
			$ratio = $w / $h;
			$out[] = array(
				'id'      => 0,
				'html'    => '<img class="lu3g-gp__img" src="' . esc_attr( $src ) . '" width="' . $w . '" height="' . $h . '" alt="">',
				'src'     => $src,
				'w'       => $w,
				'h'       => $h,
				'full'    => $src,
				'full_w'  => $w,
				'full_h'  => $h,
				'srcset'  => '',
				'alt'     => '',
				/* translators: %s: proporzione */
				'caption' => sprintf( esc_html__( 'Segnaposto %s', 'lu3g-gallery-prodotti' ), $label ),
				'ratio'   => round( $ratio, 4 ),
				'shape'   => $ratio < 0.9 ? 'portrait' : ( $ratio > 1.1 ? 'landscape' : 'square' ),
				'unknown' => false,
			);
		}
		return $out;
	}

	/** Configurazione letta dal JS (data-lu3g-gp): ogni widget porta la sua, niente variabili globali. */
	private function js_config( array $s, $layout, $count ) {
		$num = function ( $v, $def ) {
			$n = absint( $v );
			return $n > 0 ? $n : $def;
		};
		$cfg = array(
			'layout'   => $layout,
			'count'    => $count,
			'enter'    => array(
				'type'    => sanitize_key( $s['entrance'] ?? 'fade-up' ),
				'stagger' => absint( $s['entrance_stagger'] ?? 90 ),
				'delay'   => absint( $s['entrance_delay'] ?? 0 ),
			),
			'lightbox' => 'yes' === ( $s['lightbox'] ?? '' ) ? array(
				'caption' => 'yes' === ( $s['lightbox_caption'] ?? '' ),
				'counter' => 'yes' === ( $s['lightbox_counter'] ?? '' ),
				'bg'      => sanitize_text_field( $s['lb_bg'] ?? '' ),
				'color'   => sanitize_text_field( $s['lb_color'] ?? '' ),
			) : false,
		);
		if ( 'carousel' === $layout ) {
			$spv           = $num( $s['carousel_spv'] ?? 3, 3 );
			$spv_t         = $num( $s['carousel_spv_tablet'] ?? 0, min( $spv, 2 ) );
			$spv_m         = $num( $s['carousel_spv_mobile'] ?? 0, 1 );
			$cfg['slider'] = array(
				'mode'     => 'ratio' === ( $s['carousel_mode'] ?? 'height' ) ? 'ratio' : 'height',
				'spv'      => array( $spv_m, $spv_t, $spv ),
				'arrows'   => 'yes' === ( $s['carousel_arrows'] ?? '' ),
				'dots'     => 'yes' === ( $s['carousel_dots'] ?? '' ),
				'loop'     => 'yes' === ( $s['carousel_loop'] ?? '' ),
				'autoplay' => 'yes' === ( $s['carousel_autoplay'] ?? '' ) ? $num( $s['carousel_interval'] ?? 4000, 4000 ) : 0,
				'speed'    => $num( $s['carousel_speed'] ?? 600, 600 ),
			);
		}
		if ( 'product' === $layout ) {
			$cfg['product'] = array(
				'mode'       => sanitize_key( $s['product_mode'] ?? 'frame' ),
				'transition' => sanitize_key( $s['product_transition'] ?? 'fade' ),
			);
		}
		return $cfg;
	}

	private function render_gallery( array $images, array $s, $layout, $editor ) {
		$count = count( $images );
		$id    = 'lu3g-gp-' . $this->get_id() . '-' . ( ++self::$instances );
		$mix   = 'grid' === $layout ? ( $s['grid_mix'] ?? 'crop' ) : ( 'carousel' === $layout ? ( $s['carousel_mode'] ?? 'height' ) : ( 'product' === $layout ? ( $s['product_mode'] ?? 'frame' ) : 'natural' ) );
		$fit   = 'cover';
		if ( ( 'grid' === $layout && 'contain' === $mix ) || ( 'carousel' === $layout && 'ratio' === $mix && 'contain' === ( $s['carousel_fit'] ?? 'cover' ) ) || ( 'product' === $layout && 'crop' !== $mix ) ) {
			$fit = 'contain';
		}
		$classes = array(
			'lu3g-gp',
			'lu3g-gp--' . $layout,
			'lu3g-gp--mix-' . sanitize_html_class( $mix ),
			'lu3g-gp--fit-' . $fit,
			'lu3g-gp--enter-' . sanitize_html_class( $s['entrance'] ?? 'fade-up' ),
			'lu3g-gp--cap-' . sanitize_html_class( $s['caption_display'] ?? 'none' ),
		);
		foreach ( array( 'hover_zoom' => 'h-zoom', 'hover_overlay' => 'h-overlay', 'hover_gray' => 'h-gray' ) as $key => $class ) {
			if ( 'yes' === ( $s[ $key ] ?? '' ) ) {
				$classes[] = 'lu3g-gp--' . $class;
			}
		}
		if ( 'product' === $layout ) {
			$classes[] = 'lu3g-gp--thumbs-' . sanitize_html_class( $s['thumbs_position'] ?? 'bottom' );
			$classes[] = 'lu3g-gp--tr-' . sanitize_html_class( $s['product_transition'] ?? 'fade' );
			if ( 'frame' === $mix && 'blur' === ( $s['product_bg'] ?? 'blur' ) ) {
				$classes[] = 'lu3g-gp--bg-blur';
			}
		}
		if ( 'yes' === ( $s['lightbox'] ?? '' ) ) {
			$classes[] = 'lu3g-gp--lightbox';
		}

		printf(
			'<div id="%1$s" class="%2$s" data-lu3g-gp="%3$s" role="region" aria-label="%4$s">',
			esc_attr( $id ),
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( wp_json_encode( $this->js_config( $s, $layout, $count ) ) ),
			esc_attr__( 'Galleria immagini', 'lu3g-gallery-prodotti' )
		);

		switch ( $layout ) {
			case 'carousel':
				$this->render_carousel( $images, $s );
				break;
			case 'product':
				$this->render_product( $images, $s );
				break;
			default:
				echo '<div class="lu3g-gp__grid">';
				foreach ( $images as $i => $img ) {
					$this->render_item( $img, $i, $count, $s );
				}
				echo '</div>';
		}
		echo '</div>';
	}

	/** Una foto: <figure> con il formato, link per la lightbox (o semplice contenitore), overlay e didascalia. */
	private function render_item( array $img, $index, $count, array $s, $tag = 'figure', $extra_class = '' ) {
		$lightbox = 'yes' === ( $s['lightbox'] ?? '' );
		$display  = $s['caption_display'] ?? 'none';
		if ( 'below' === $display && false !== strpos( $extra_class, 'lu3g-gp__frame' ) ) {
			$display = 'overlay'; // nel riquadro della foto principale non c'è un "sotto": la didascalia va sopra, in basso
		}
		$classes  = 'lu3g-gp__item is-' . $img['shape'] . ( $img['unknown'] ? ' is-unknown' : '' ) . ( $extra_class ? ' ' . $extra_class : '' );

		printf(
			'<%1$s class="%2$s" style="--gp-r:%3$s" data-gp-index="%4$d">',
			tag_escape( $tag ),
			esc_attr( $classes ),
			esc_attr( (string) $img['ratio'] ),
			(int) $index
		);

		if ( $lightbox ) {
			$label = sprintf(
				/* translators: 1: numero dell'immagine, 2: totale */
				__( 'Apri l\'immagine %1$d di %2$d', 'lu3g-gallery-prodotti' ),
				$index + 1,
				$count
			);
			if ( '' !== $img['alt'] ) {
				$label .= ': ' . $img['alt'];
			}
			printf(
				'<a class="lu3g-gp__media" href="%1$s" data-elementor-open-lightbox="no" data-gp-full="%1$s" data-gp-srcset="%2$s" data-gp-w="%3$d" data-gp-h="%4$d" data-gp-caption="%5$s" data-gp-alt="%6$s" aria-label="%7$s">',
				esc_url( $img['full'] ),
				esc_attr( $img['srcset'] ),
				(int) $img['full_w'],
				(int) $img['full_h'],
				esc_attr( $img['caption'] ),
				esc_attr( $img['alt'] ),
				esc_attr( $label )
			);
		} else {
			echo '<div class="lu3g-gp__media">';
		}
		echo $img['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- da wp_get_attachment_image() o costruito con esc_*
		if ( 'yes' === ( $s['hover_overlay'] ?? '' ) ) {
			echo '<span class="lu3g-gp__overlay" aria-hidden="true">' . $this->icon( $s['overlay_icon'] ?? 'zoom' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fisso
		}
		if ( in_array( $display, array( 'overlay', 'hover' ), true ) && '' !== $img['caption'] ) {
			echo '<span class="lu3g-gp__caption">' . esc_html( $img['caption'] ) . '</span>';
		}
		echo $lightbox ? '</a>' : '</div>';
		if ( 'below' === $display && '' !== $img['caption'] && 'figure' === $tag ) {
			echo '<figcaption class="lu3g-gp__caption">' . esc_html( $img['caption'] ) . '</figcaption>';
		}
		echo '</' . tag_escape( $tag ) . '>';
	}

	private function render_carousel( array $images, array $s ) {
		$count = count( $images );
		echo '<div class="lu3g-gp__carousel">';
		echo '<div class="lu3g-gp__swiper ' . esc_attr( $this->swiper_class() ) . '"><div class="swiper-wrapper">';
		foreach ( $images as $i => $img ) {
			echo '<div class="swiper-slide lu3g-gp__slide">';
			$this->render_item( $img, $i, $count, $s );
			echo '</div>';
		}
		echo '</div></div>';
		if ( 'yes' === ( $s['carousel_arrows'] ?? '' ) && $count > 1 ) {
			echo $this->arrows(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup fisso
		}
		if ( 'yes' === ( $s['carousel_dots'] ?? '' ) && $count > 1 ) {
			echo '<div class="lu3g-gp__dots"></div>';
		}
		if ( 'yes' === ( $s['carousel_autoplay'] ?? '' ) && $count > 1 ) {
			printf(
				'<button type="button" class="lu3g-gp__pause" aria-pressed="false" aria-label="%s"><span aria-hidden="true"></span></button>',
				esc_attr__( 'Metti in pausa lo scorrimento', 'lu3g-gallery-prodotti' )
			);
		}
		echo '</div>';
	}

	private function render_product( array $images, array $s ) {
		$count = count( $images );
		$blur  = 'frame' === ( $s['product_mode'] ?? 'frame' ) && 'blur' === ( $s['product_bg'] ?? 'blur' );
		echo '<div class="lu3g-gp__product">';
		printf( '<div class="lu3g-gp__stage" style="--gp-cur:%s">', esc_attr( (string) $images[0]['ratio'] ) );
		foreach ( $images as $i => $img ) {
			$extra = 0 === $i ? 'is-active' : '';
			if ( $blur ) {
				// Sfondo sfocato: la stessa foto (misura piccola), dietro quella intera.
				printf( '<div class="lu3g-gp__blur%2$s" style="background-image:url(\'%1$s\')" aria-hidden="true"></div>', esc_url( $img['src'] ), 0 === $i ? ' is-active' : '' );
			}
			$this->render_item( $img, $i, $count, $s, 'figure', 'lu3g-gp__frame ' . $extra );
		}
		if ( 'yes' === ( $s['product_arrows'] ?? '' ) && $count > 1 ) {
			echo $this->arrows(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup fisso
		}
		if ( 'yes' === ( $s['product_counter'] ?? '' ) && $count > 1 ) {
			printf( '<span class="lu3g-gp__count" aria-live="polite"><span data-gp-current>1</span> / %d</span>', (int) $count );
		}
		echo '</div>';

		if ( 'none' !== ( $s['thumbs_position'] ?? 'bottom' ) && $count > 1 ) {
			echo '<div class="lu3g-gp__thumbs-wrap">';
			printf( '<div class="lu3g-gp__thumbs" role="group" aria-label="%s">', esc_attr__( 'Miniature', 'lu3g-gallery-prodotti' ) );
			foreach ( $images as $i => $img ) {
				$thumb = $img['id'] ? wp_get_attachment_image(
					$img['id'],
					$s['thumb_size'] ?? 'thumbnail',
					false,
					array(
						'class'    => 'lu3g-gp__thumb-img',
						'loading'  => $i < 6 ? 'eager' : 'lazy',
						'decoding' => 'async',
						'alt'      => '',
					)
				) : '<img class="lu3g-gp__thumb-img" src="' . esc_url( $img['src'] ) . '" alt="" loading="lazy" decoding="async">';
				printf(
					'<button type="button" class="lu3g-gp__thumb%1$s" data-gp-go="%2$d" aria-label="%3$s"%4$s>%5$s</button>',
					0 === $i ? ' is-active' : '',
					(int) $i,
					/* translators: 1: numero, 2: totale */
					esc_attr( sprintf( __( 'Mostra l\'immagine %1$d di %2$d', 'lu3g-gallery-prodotti' ), $i + 1, $count ) ),
					0 === $i ? ' aria-current="true"' : '',
					$thumb // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- da wp_get_attachment_image() o costruito con esc_url
				);
			}
			echo '</div>';
			if ( 'yes' === ( $s['thumbs_arrows'] ?? '' ) ) {
				echo str_replace( 'lu3g-gp__arrow ', 'lu3g-gp__arrow lu3g-gp__arrow--thumbs ', $this->arrows() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup fisso
			}
			echo '</div>';
		}
		echo '</div>';
	}

	private function arrows() {
		$svg = '<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		return sprintf(
			'<button type="button" class="lu3g-gp__arrow lu3g-gp__arrow--prev" aria-label="%1$s">%3$s</button><button type="button" class="lu3g-gp__arrow lu3g-gp__arrow--next" aria-label="%2$s">%3$s</button>',
			esc_attr__( 'Immagine precedente', 'lu3g-gallery-prodotti' ),
			esc_attr__( 'Immagine successiva', 'lu3g-gallery-prodotti' ),
			$svg
		);
	}

	private function icon( $name ) {
		$paths = array(
			'zoom'   => '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5M11 8v6M8 11h6"/>',
			'plus'   => '<path d="M12 5v14M5 12h14"/>',
			'expand' => '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
		);
		if ( ! isset( $paths[ $name ] ) ) {
			return '';
		}
		return '<svg class="lu3g-gp__icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false">' . $paths[ $name ] . '</svg>';
	}

	/**
	 * Classe del contenitore di Swiper: "swiper" con Swiper 8 (funzione e_swiper_latest attiva o già diventata
	 * la norma), "swiper-container" con Swiper 5. Il JS la corregge con elementorFrontend.config.swiperClass.
	 */
	private function swiper_class() {
		$experiments = \Elementor\Plugin::$instance->experiments ?? null;
		if ( $experiments && method_exists( $experiments, 'get_features' ) && $experiments->get_features( 'e_swiper_latest' ) ) {
			return $experiments->is_feature_active( 'e_swiper_latest' ) ? 'swiper' : 'swiper-container';
		}
		return ( defined( 'ELEMENTOR_VERSION' ) && version_compare( ELEMENTOR_VERSION, '3.11.0', '<' ) ) ? 'swiper-container' : 'swiper';
	}
}
