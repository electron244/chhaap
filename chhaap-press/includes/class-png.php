<?php

namespace Chhaap;

class Png {

	const OVERSAMPLE = 2;

	public static function available() {
		return function_exists( 'imagecreatetruecolor' ) && defined( 'IMG_EFFECT_MULTIPLY' );
	}

	public static function render( Poster $poster ) {
		wp_raise_memory_limit( 'image' );

		$sheet = self::press( $poster, $poster->paper, $poster->spot );
		$proof = self::press( $poster, '#ffffff', $poster->key );

		imagelayereffect( $sheet, IMG_EFFECT_MULTIPLY );
		imagecopy( $sheet, $proof, 0, 0, 0, 0, $poster->width, $poster->height );

		ob_start();
		imagepng( $sheet, null, 7 );
		return ob_get_clean();
	}

	private static function press( Poster $poster, $ground, Plate $plate ) {
		$width  = $poster->width * self::OVERSAMPLE;
		$height = $poster->height * self::OVERSAMPLE;
		$large  = imagecreatetruecolor( $width, $height );
		$ink    = self::color( $large, $plate->ink );

		imagefill( $large, 0, 0, self::color( $large, $ground ) );

		foreach ( $plate->shapes as $shape ) {
			$contours = 'circle' === $shape[0] ? array( Plate::round( $shape[1], $shape[2], $shape[3] ) ) : $shape[1];
			self::fill( $large, $contours, $ink );
		}

		$small = imagecreatetruecolor( $poster->width, $poster->height );
		imagecopyresampled( $small, $large, 0, 0, 0, 0, $poster->width, $poster->height, $width, $height );

		return $small;
	}

	private static function fill( $image, array $contours, $ink ) {
		$bottom    = imagesy( $image ) - 1;
		$crossings = array();

		foreach ( $contours as $contour ) {
			$points = self::flatten( $contour );
			$from   = end( $points );

			foreach ( $points as $to ) {
				list( $upper, $lower ) = $from[1] < $to[1] ? array( $from, $to ) : array( $to, $from );
				$from                  = $to;

				$first = max( 0, (int) ceil( $upper[1] - 0.5 ) );
				$last  = min( $bottom, (int) ceil( $lower[1] - 0.5 ) - 1 );
				if ( $first > $last ) {
					continue;
				}

				$slope = ( $lower[0] - $upper[0] ) / ( $lower[1] - $upper[1] );
				$x     = $upper[0] + ( $first + 0.5 - $upper[1] ) * $slope;
				for ( $row = $first; $row <= $last; $row++ ) {
					$crossings[ $row ][] = $x;
					$x                  += $slope;
				}
			}
		}

		foreach ( $crossings as $row => $xs ) {
			sort( $xs );
			for ( $i = 0; $i + 1 < count( $xs ); $i += 2 ) {
				$left  = (int) round( $xs[ $i ] );
				$right = (int) round( $xs[ $i + 1 ] ) - 1;
				if ( $left <= $right ) {
					imageline( $image, $left, $row, $right, $row, $ink );
				}
			}
		}
	}

	private static function flatten( array $contour ) {
		$k      = self::OVERSAMPLE;
		$pen    = $contour[0];
		$points = array( array( $pen[0] * $k, $pen[1] * $k ) );

		foreach ( array_slice( $contour, 1 ) as $node ) {
			if ( 2 === count( $node ) ) {
				$points[] = array( $node[0] * $k, $node[1] * $k );
				$pen      = $node;
				continue;
			}

			for ( $i = 1; $i <= 8; $i++ ) {
				$t        = $i / 8;
				$s        = 1 - $t;
				$points[] = array(
					( $s * $s * $pen[0] + 2 * $s * $t * $node[0] + $t * $t * $node[2] ) * $k,
					( $s * $s * $pen[1] + 2 * $s * $t * $node[1] + $t * $t * $node[3] ) * $k,
				);
			}
			$pen = array( $node[2], $node[3] );
		}

		return $points;
	}

	private static function color( $image, $hex ) {
		list( $r, $g, $b ) = sscanf( $hex, '#%02x%02x%02x' );
		return imagecolorallocate( $image, $r, $g, $b );
	}
}
