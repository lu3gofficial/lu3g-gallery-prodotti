<?php
/**
 * Sorgente delle immagini: legge il campo Gallery di JetEngine e restituisce un elenco pulito.
 *
 * Contesto:
 * - "current": l'oggetto corrente di JetEngine (dentro un Listing Grid è l'elemento del listing: post, termine,
 *   utente o voce di un CCT); fuori dal listing il post della pagina o del template single;
 * - "post": un post scelto per ID;
 * - "option": una pagina opzioni di JetEngine.
 *
 * Formati del campo Gallery che JetEngine può salvare (impostazione "Value format" del campo):
 * - "ID": stringa di ID separati da virgola ("12,34,56");
 * - "URL": stringa di URL separati da virgola;
 * - "Both": array di elementi { id, url } (salvato serializzato);
 * più varianti viste nei siti: array di ID, array di URL, un solo elemento { id, url }, JSON.
 * Gli URL vengono riportati all'ID dell'allegato quando l'immagine è nella Libreria media (così si hanno srcset,
 * alt e didascalie); altrimenti restano URL esterni.
 *
 * @package LU3G_Gallery_Prodotti
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LU3G_GP_Source {

	/** @var array<string,int> URL già convertiti in ID in questa richiesta. */
	private static $url_ids = array();

	/**
	 * Immagini per le impostazioni del widget.
	 *
	 * @param array $s Impostazioni del widget.
	 * @return array{items:array<int,array>,field:string,state:string,object:mixed}
	 *         state: "ok", "no_field" (nessun campo scelto), "empty" (campo vuoto), "featured" (usata l'immagine in evidenza).
	 */
	public static function resolve( array $s ) {
		list( $field, $page ) = self::field_name( $s );
		$result               = array(
			'items'  => array(),
			'field'  => $field,
			'state'  => 'ok',
			'object' => null,
		);
		if ( '' === $field ) {
			$result['state'] = 'no_field';
			return $result;
		}

		$context = $s['source_context'] ?? 'current';
		$object  = null;
		if ( 'option' === $context ) {
			$page  = '' !== $page ? $page : sanitize_key( $s['source_option_page'] ?? '' );
			$value = self::option_value( $page, $field );
		} else {
			$object           = 'post' === $context ? get_post( absint( $s['source_post_id'] ?? 0 ) ) : self::current_object();
			$result['object'] = $object;
			$value            = self::object_value( $object, $field );
		}

		/**
		 * Valore grezzo del campo, prima della lettura dei formati.
		 *
		 * @param mixed  $value   Valore salvato.
		 * @param string $field   Nome del campo.
		 * @param mixed  $object  Oggetto letto (null per le pagine opzioni).
		 * @param array  $s       Impostazioni del widget.
		 */
		$value = apply_filters( 'lu3g_gp_raw_value', $value, $field, $object, $s );
		$items = self::normalize( $value );

		if ( ! $items ) {
			$result['state'] = 'empty';
			if ( 'featured' === ( $s['empty_behavior'] ?? 'hide' ) ) {
				$thumb = self::featured_id( $object );
				if ( $thumb ) {
					$result['items'] = array( array( 'id' => $thumb ) );
					$result['state'] = 'featured';
				}
			}
			return $result;
		}

		// Opzioni: escludi la prima (quella del backend), ordine casuale, numero massimo.
		if ( 'yes' === ( $s['skip_first'] ?? '' ) ) {
			array_shift( $items );
		}
		if ( 'random' === ( $s['order'] ?? 'default' ) ) {
			shuffle( $items );
		}
		$max = absint( $s['max_images'] ?? 0 );
		if ( $max > 0 ) {
			$items = array_slice( $items, 0, $max );
		}
		$result['items'] = $items;
		if ( ! $items ) {
			$result['state'] = 'empty';
		}
		return $result;
	}

	/**
	 * Nome del campo: quello scritto a mano ha la precedenza sulla select. "pagina::campo" indica una pagina opzioni.
	 *
	 * @return array{0:string,1:string} [campo, pagina]
	 */
	public static function field_name( array $s ) {
		$raw = trim( (string) ( $s['source_field_custom'] ?? '' ) );
		if ( '' === $raw ) {
			$raw = (string) ( $s['source_field'] ?? '' );
		}
		$page = '';
		if ( false !== strpos( $raw, '::' ) ) {
			list( $page, $raw ) = explode( '::', $raw, 2 );
		}
		// I nomi dei meta di JetEngine sono minuscole, numeri, "_" e "-": sanitize_key li lascia intatti.
		return array( sanitize_key( $raw ), sanitize_key( $page ) );
	}

	/** Oggetto corrente: quello del Listing Grid di JetEngine, altrimenti il post della pagina. */
	public static function current_object() {
		if ( function_exists( 'jet_engine' ) ) {
			$je = jet_engine();
			if ( isset( $je->listings ) && is_object( $je->listings ) && isset( $je->listings->data ) && is_object( $je->listings->data ) && method_exists( $je->listings->data, 'get_current_object' ) ) {
				$obj = $je->listings->data->get_current_object();
				if ( $obj ) {
					return $obj;
				}
			}
		}
		$id = get_the_ID();
		return $id ? get_post( $id ) : get_queried_object();
	}

	/** Valore del meta per qualsiasi tipo di oggetto. */
	private static function object_value( $object, $field ) {
		if ( ! $object ) {
			return '';
		}
		if ( $object instanceof WP_Post ) {
			return get_post_meta( $object->ID, $field, true );
		}
		if ( $object instanceof WP_Term ) {
			return get_term_meta( $object->term_id, $field, true );
		}
		if ( $object instanceof WP_User ) {
			return get_user_meta( $object->ID, $field, true );
		}
		if ( $object instanceof WP_Comment ) {
			return get_comment_meta( $object->comment_ID, $field, true );
		}
		// Voci dei Custom Content Type (oggetto semplice o array con le colonne).
		if ( is_array( $object ) ) {
			return $object[ $field ] ?? '';
		}
		if ( is_object( $object ) && isset( $object->$field ) ) {
			return $object->$field;
		}
		return '';
	}

	/** Valore di un campo di una pagina opzioni (pagina salvata come un'unica opzione o come opzioni separate). */
	private static function option_value( $page, $field ) {
		if ( function_exists( 'jet_engine' ) && '' !== $page ) {
			$je = jet_engine();
			if ( isset( $je->options_pages ) && is_object( $je->options_pages ) && isset( $je->options_pages->registered_pages[ $page ] ) ) {
				$obj = $je->options_pages->registered_pages[ $page ];
				if ( is_object( $obj ) && method_exists( $obj, 'get' ) ) {
					$v = $obj->get( $field );
					if ( '' !== $v && null !== $v && false !== $v ) {
						return $v;
					}
				}
			}
		}
		if ( '' !== $page ) {
			$all = get_option( $page );
			if ( is_array( $all ) && isset( $all[ $field ] ) ) {
				return $all[ $field ];
			}
			// "Salva come opzioni separate", con o senza prefisso della pagina.
			$v = get_option( $page . '_' . $field );
			if ( false !== $v ) {
				return $v;
			}
		}
		return get_option( $field, '' );
	}

	/** Immagine in evidenza dell'oggetto (post; per i termini il "thumbnail_id" usato da WooCommerce). */
	private static function featured_id( $object ) {
		if ( $object instanceof WP_Post ) {
			return (int) get_post_thumbnail_id( $object );
		}
		if ( $object instanceof WP_Term ) {
			return (int) get_term_meta( $object->term_id, 'thumbnail_id', true );
		}
		return 0;
	}

	/**
	 * Legge tutti i formati e restituisce [ ['id'=>int] | ['url'=>string], ... ] senza doppioni.
	 *
	 * @param mixed $value Valore salvato.
	 * @return array<int,array>
	 */
	public static function normalize( $value ) {
		if ( is_string( $value ) ) {
			$value = trim( $value );
			if ( '' === $value ) {
				return array();
			}
			if ( is_serialized( $value ) ) {
				$value = maybe_unserialize( $value );
			} elseif ( '[' === $value[0] || '{' === $value[0] ) {
				$json  = json_decode( $value, true );
				$value = null !== $json ? $json : $value;
			}
		}
		if ( is_numeric( $value ) ) {
			$value = array( $value );
		} elseif ( is_string( $value ) ) {
			$value = explode( ',', $value );
		} elseif ( is_object( $value ) ) {
			$value = (array) $value;
		}
		if ( ! is_array( $value ) ) {
			return array();
		}
		// Un solo elemento { id, url } invece di un elenco.
		if ( isset( $value['id'] ) || isset( $value['url'] ) ) {
			$value = array( $value );
		}

		$items = array();
		$seen  = array();
		foreach ( $value as $entry ) {
			$item = self::entry( $entry );
			if ( ! $item ) {
				continue;
			}
			$key = isset( $item['id'] ) ? 'i' . $item['id'] : 'u' . $item['url'];
			if ( isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;
			$items[]      = $item;
		}
		return $items;
	}

	/** Un elemento: ID, URL o { id, url }. */
	private static function entry( $entry ) {
		if ( is_object( $entry ) ) {
			$entry = (array) $entry;
		}
		if ( is_array( $entry ) ) {
			$id = isset( $entry['id'] ) ? absint( $entry['id'] ) : 0;
			if ( $id && wp_attachment_is_image( $id ) ) {
				return array( 'id' => $id );
			}
			return isset( $entry['url'] ) ? self::entry( (string) $entry['url'] ) : null;
		}
		$entry = trim( (string) $entry );
		if ( '' === $entry ) {
			return null;
		}
		if ( ctype_digit( $entry ) ) {
			$id = absint( $entry );
			return $id && wp_attachment_is_image( $id ) ? array( 'id' => $id ) : null;
		}
		$url = esc_url_raw( $entry );
		if ( '' === $url || ! preg_match( '#^https?://#i', $url ) ) {
			return null;
		}
		if ( ! isset( self::$url_ids[ $url ] ) ) {
			$id = (int) attachment_url_to_postid( $url );
			// URL di una misura ridotta ("foto-300x200.jpg"): si riprova con l'originale.
			if ( ! $id && preg_match( '#-\d+x\d+(\.[a-z0-9]+)$#i', $url ) ) {
				$id = (int) attachment_url_to_postid( preg_replace( '#-\d+x\d+(\.[a-z0-9]+)$#i', '$1', $url ) );
			}
			self::$url_ids[ $url ] = $id;
		}
		return self::$url_ids[ $url ] ? array( 'id' => self::$url_ids[ $url ] ) : array( 'url' => $url );
	}
}
