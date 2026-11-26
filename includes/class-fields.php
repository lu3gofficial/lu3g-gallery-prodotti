<?php
/**
 * Elenco dei campi Gallery registrati in JetEngine, per la select del widget.
 *
 * Fonti lette (tutte con controlli difensivi: le API interne di JetEngine cambiano tra le versioni):
 * - jet_engine()->meta_boxes->get_registered_fields(): campi dei tipi di contenuto (CPT), delle meta box
 *   per post, tassonomie e utenti;
 * - jet_engine()->options_pages->registered_pages: campi delle pagine opzioni.
 * Si tengono solo i campi di tipo "gallery" di primo livello (i sottocampi dei repeater non si leggono come gallery).
 * Il filtro "lu3g_gp_gallery_fields" permette di aggiungere o togliere voci.
 *
 * @package LU3G_Gallery_Prodotti
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LU3G_GP_Fields {

	/** @var array|null Risultato già calcolato nella richiesta. */
	private static $cache = null;

	/**
	 * Campi Gallery trovati.
	 *
	 * @return array<string,array{name:string,label:string,where:string,page:string}> Chiave = nome del campo (o pagina::campo).
	 */
	public static function all() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}
		$out = array();
		if ( function_exists( 'jet_engine' ) ) {
			$je = jet_engine();

			// Meta box e CPT: array oggetto => elenco di campi.
			if ( isset( $je->meta_boxes ) && is_object( $je->meta_boxes ) && method_exists( $je->meta_boxes, 'get_registered_fields' ) ) {
				foreach ( (array) $je->meta_boxes->get_registered_fields() as $object => $fields ) {
					foreach ( (array) $fields as $field ) {
						self::collect( $out, $field, (string) $object, '' );
					}
				}
			}

			// Pagine opzioni: slug => oggetto pagina (con ->page['fields'] o ->meta_box).
			if ( isset( $je->options_pages ) && is_object( $je->options_pages ) && ! empty( $je->options_pages->registered_pages ) ) {
				foreach ( (array) $je->options_pages->registered_pages as $slug => $page ) {
					$args   = is_object( $page ) && isset( $page->page ) ? (array) $page->page : array();
					$fields = $args['fields'] ?? ( is_object( $page ) && isset( $page->meta_box ) ? (array) $page->meta_box : array() );
					$label  = $args['labels']['name'] ?? $slug;
					foreach ( (array) $fields as $field ) {
						self::collect( $out, $field, (string) $label, (string) $slug );
					}
				}
			}
		}
		self::$cache = (array) apply_filters( 'lu3g_gp_gallery_fields', $out );
		return self::$cache;
	}

	/** Aggiunge il campo all'elenco se è di tipo gallery. */
	private static function collect( array &$out, $field, $where, $page ) {
		$field = (array) $field;
		$type  = $field['type'] ?? '';
		$name  = isset( $field['name'] ) ? sanitize_key( $field['name'] ) : '';
		if ( 'gallery' !== $type || '' === $name ) {
			return;
		}
		$key = '' === $page ? $name : $page . '::' . $name;
		if ( isset( $out[ $key ] ) ) {
			// Stesso campo in più tipi di contenuto: una voce sola, con i posti elencati.
			if ( false === strpos( $out[ $key ]['where'], $where ) ) {
				$out[ $key ]['where'] .= ', ' . $where;
			}
			return;
		}
		$out[ $key ] = array(
			'name'  => $name,
			'label' => isset( $field['title'] ) && '' !== $field['title'] ? wp_strip_all_tags( (string) $field['title'] ) : $name,
			'where' => $where,
			'page'  => $page,
		);
	}

	/** Opzioni per la select del widget: "Etichetta (nome) — dove". */
	public static function options() {
		$opts = array( '' => __( '— Scegli un campo Gallery —', 'lu3g-gallery-prodotti' ) );
		foreach ( self::all() as $key => $f ) {
			$where        = '' !== $f['page'] ? sprintf( /* translators: %s: nome della pagina opzioni */ __( 'pagina opzioni %s', 'lu3g-gallery-prodotti' ), $f['where'] ) : $f['where'];
			$opts[ $key ] = sprintf( '%1$s (%2$s) — %3$s', $f['label'], $f['name'], $where );
		}
		return $opts;
	}

	/** Pagine opzioni di JetEngine: slug => nome. */
	public static function option_pages() {
		$out = array( '' => __( '— Scegli la pagina opzioni —', 'lu3g-gallery-prodotti' ) );
		if ( function_exists( 'jet_engine' ) ) {
			$je = jet_engine();
			if ( isset( $je->options_pages ) && is_object( $je->options_pages ) && ! empty( $je->options_pages->registered_pages ) ) {
				foreach ( (array) $je->options_pages->registered_pages as $slug => $page ) {
					$args         = is_object( $page ) && isset( $page->page ) ? (array) $page->page : array();
					$out[ $slug ] = $args['labels']['name'] ?? $slug;
				}
			}
		}
		return $out;
	}
}
