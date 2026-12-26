<?php

namespace Chhaap;

class Svg {

	public static function render( Poster $poster ) {
		$svg  = sprintf(
			'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %1$d %2$d" width="%1$d" height="%2$d" role="img">',
			$poster->width,
			$poster->height
		);
		$svg .= '<title>' . htmlspecialchars( $poster->title, ENT_XML1 | ENT_QUOTES, 'UTF-8' ) . '</title>';
		$svg .= sprintf( '<rect width="100%%" height="100%%" fill="%s"/>', $poster->paper );

		foreach ( array( 'spot' => 'normal', 'key' => 'multiply' ) as $name => $blend ) {
			$plate = $poster->$name;
			$svg  .= sprintf( '<g id="%s" fill="%s" fill-rule="evenodd" style="mix-blend-mode:%s">', $name, $plate->ink, $blend );
			foreach ( $plate->shapes as $shape ) {
				$svg .= self::shape( $shape );
			}
			$svg .= '</g>';
		}

		return $svg . '</svg>';
	}

	private static function shape( $shape ) {
		if ( 'circle' === $shape[0] ) {
			return sprintf( '<circle cx="%s" cy="%s" r="%s"/>', self::n( $shape[1] ), self::n( $shape[2] ), self::n( $shape[3] ) );
		}

		$d = '';
		foreach ( $shape[1] as $contour ) {
			foreach ( $contour as $i => $node ) {
				$command = 0 === $i ? 'M' : ( 4 === count( $node ) ? 'Q' : 'L' );
				$d      .= $command . implode( ' ', array_map( array( __CLASS__, 'n' ), $node ) );
			}
			$d .= 'Z';
		}

		return '<path d="' . $d . '"/>';
	}

	private static function n( $value ) {
		return (string) round( $value, 1 );
	}
}
