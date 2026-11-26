<?php
/**
 * Una immagine della gallery: tag <img> di WordPress, misure, formato e didascalia.
 *
 * - L'<img> esce da wp_get_attachment_image(): srcset, sizes, alt e lazy loading di WordPress.
 *   La prima immagine può essere caricata subito (loading="eager" + fetchpriority="high") quando è sopra la piega.
 * - Formato: dal file originale (metadati dell'allegato) si ricavano rapporto larghezza/altezza e orientamento
 *   (orizzontale, verticale, quadrata). Il CSS li usa per gestire nella stessa gallery foto 16:9, 9:16, 1:1…
 * - Immagini esterne (URL fuori dalla Libreria media): <img> semplice; il formato lo calcola il JS al caricamento.
 *
 * @package LU3G_Gallery_Prodotti
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LU3G_GP_Image {

	/** Sotto 0,9 è verticale, sopra 1,1 orizzontale, in mezzo quadrata. */
	const SQUARE_MIN = 0.9;
	const SQUARE_MAX = 1.1;

	/**
	 * Dati completi di un'immagine.
	 *
	 * @param array $item ['id'=>int] o ['url'=>string].
	 * @param array $args size, class, eager (bool), sizes (attributo), caption (fonte della didascalia).
	 * @return array|null
	 */
	public static function build( array $item, array $args ) {
		$args = wp_parse_args(
			$args,
			array(
				'size'    => 'large',
				'class'   => 'lu3g-gp__img',
				'eager'   => false,
				'sizes'   => '',
				'caption' => 'auto',
			)
		);

		if ( ! empty( $item['id'] ) ) {
			return self::from_attachment( (int) $item['id'], $args );
		}
		if ( ! empty( $item['url'] ) ) {
			return self::from_url( (string) $item['url'], $args );
		}
		return null;
	}

	private static function from_attachment( $id, array $args ) {
		$src = wp_get_attachment_image_src( $id, $args['size'] );
		if ( ! $src ) {
			return null;
		}
		$full = wp_get_attachment_image_src( $id, 'full' );
		$meta = wp_get_attachment_metadata( $id );
		$fw   = ! empty( $meta['width'] ) ? (int) $meta['width'] : (int) ( $full[1] ?? $src[1] );
		$fh   = ! empty( $meta['height'] ) ? (int) $meta['height'] : (int) ( $full[2] ?? $src[2] );

		$attr = array(
			'class'    => $args['class'],
			'decoding' => 'async',
		);
		if ( $args['eager'] ) {
			$attr['loading']       = 'eager';
			$attr['fetchpriority'] = 'high';
		} else {
			$attr['loading'] = 'lazy';
		}
		if ( '' !== $args['sizes'] ) {
			$attr['sizes'] = $args['sizes'];
		}
		$alt = trim( wp_strip_all_tags( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) );

		$data = array(
			'id'      => $id,
			'html'    => wp_get_attachment_image( $id, $args['size'], false, $attr ),
			'src'     => $src[0],
			'w'       => (int) $src[1],
			'h'       => (int) $src[2],
			'full'    => $full ? $full[0] : $src[0],
			'full_w'  => $fw,
			'full_h'  => $fh,
			'srcset'  => (string) wp_get_attachment_image_srcset( $id, 'full' ),
			'alt'     => $alt,
			'caption' => self::caption( $id, $args['caption'], $alt ),
		);
		return self::with_shape( $data, $fw, $fh );
	}

	private static function from_url( $url, array $args ) {
		$attr = sprintf(
			' class="%1$s" decoding="async" loading="%2$s"%3$s',
			esc_attr( $args['class'] . ' lu3g-gp__img--external' ),
			$args['eager'] ? 'eager' : 'lazy',
			$args['eager'] ? ' fetchpriority="high"' : ''
		);
		$data = array(
			'id'      => 0,
			'html'    => '<img src="' . esc_url( $url ) . '" alt=""' . $attr . '>',
			'src'     => $url,
			'w'       => 0,
			'h'       => 0,
			'full'    => $url,
			'full_w'  => 0,
			'full_h'  => 0,
			'srcset'  => '',
			'alt'     => '',
			'caption' => '',
		);
		return self::with_shape( $data, 0, 0 );
	}

	/** Rapporto e orientamento. Misure sconosciute: 1 (quadrata) finché il JS non legge quelle vere. */
	private static function with_shape( array $data, $w, $h ) {
		$ratio = ( $w > 0 && $h > 0 ) ? $w / $h : 1;
		if ( $ratio < self::SQUARE_MIN ) {
			$shape = 'portrait';
		} elseif ( $ratio > self::SQUARE_MAX ) {
			$shape = 'landscape';
		} else {
			$shape = 'square';
		}
		$data['ratio']   = round( $ratio, 4 );
		$data['shape']   = $shape;
		$data['unknown'] = ! ( $w > 0 && $h > 0 );
		return $data;
	}

	/**
	 * Didascalia secondo la fonte scelta.
	 * "auto": didascalia, se manca il testo alternativo (il titolo no: spesso è il nome del file, es. "IMG_1234").
	 */
	public static function caption( $id, $source, $alt = null ) {
		$alt = null === $alt ? trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) : $alt;
		switch ( $source ) {
			case 'none':
				return '';
			case 'caption':
				return trim( wp_strip_all_tags( (string) wp_get_attachment_caption( $id ) ) );
			case 'title':
				return trim( wp_strip_all_tags( get_the_title( $id ) ) );
			case 'alt':
				return $alt;
			case 'description':
				$post = get_post( $id );
				return $post ? trim( wp_strip_all_tags( (string) $post->post_content ) ) : '';
			default:
				$c = trim( wp_strip_all_tags( (string) wp_get_attachment_caption( $id ) ) );
				return '' !== $c ? $c : $alt;
		}
	}
}
