<?php

namespace Chhaap;

class Typesetter {

	const CAP_HEIGHT = 0.639;
	const MAX_LINES  = 5;
	const MAX_WORDS  = 16;

	public static function set( $title, $width, $height ) {
		$title = self::clean( $title );
		if ( '' === $title || ! Typeface::get( 'regular' )->supports( $title ) ) {
			return null;
		}

		$words = explode( ' ', $title );
		if ( count( $words ) > self::MAX_WORDS ) {
			$words = array_slice( $words, 0, self::MAX_WORDS );

			$words[ self::MAX_WORDS - 1 ] .= '…';
		}

		$gap   = $width * 0.024;
		$best  = null;

		for ( $count = 1; $count <= min( self::MAX_LINES, count( $words ) ); $count++ ) {
			$lines = self::break_words( $words, $count );
			$sizes = array();
			foreach ( $lines as $line ) {
				$options = array();
				foreach ( array( 'narrow', 'regular', 'wide' ) as $face ) {
					$options[ $face ] = $width / Typeface::get( $face )->width( $line );
				}
				$sizes[] = $options;
			}

			foreach ( self::combinations( $count ) as $faces ) {
				$heights = array();
				foreach ( $faces as $i => $face ) {
					$heights[] = $sizes[ $i ][ $face ] * self::CAP_HEIGHT;
				}

				$gaps  = self::gaps( $lines, $heights, $gap );
				$total = array_sum( $heights ) + array_sum( $gaps );
				$scale = min( 1, $height / $total );
				$even  = min( $heights ) / max( $heights );
				$score = ( $total * $scale / $height ) * pow( $scale, 3 ) * ( 0.75 + 0.25 * $even );

				if ( null === $best || $score > $best['score'] ) {
					$best = compact( 'score', 'lines', 'faces', 'heights', 'gaps', 'scale', 'total' );
				}
			}
		}

		$set = array(
			'height' => $best['total'] * $best['scale'],
			'lines'  => array(),
		);

		$y = 0;
		foreach ( $best['lines'] as $i => $text ) {
			$cap            = $best['heights'][ $i ] * $best['scale'];
			$y             += $cap;
			$set['lines'][] = array(
				'text'     => $text,
				'face'     => $best['faces'][ $i ],
				'size'     => $cap / self::CAP_HEIGHT,
				'baseline' => $y,
			);
			$y             += ( $best['gaps'][ $i ] ?? 0 ) * $best['scale'];
		}

		return $set;
	}

	private static function clean( $title ) {
		$face  = Typeface::get( 'regular' );
		$title = preg_replace_callback(
			'/[^\p{L}\p{M}\p{N}\s]/u',
			function ( $symbol ) use ( $face ) {
				return $face->supports( $symbol[0] ) ? $symbol[0] : '';
			},
			mb_strtoupper( $title )
		);

		return trim( preg_replace( '/\s+/u', ' ', $title ) );
	}

	private static function gaps( $lines, $heights, $gap ) {
		$gaps = array();

		for ( $i = 1; $i < count( $lines ); $i++ ) {
			$tail   = preg_match( '/[,;Q]/', $lines[ $i - 1 ] ) ? $heights[ $i - 1 ] * 0.16 : 0;
			$accent = preg_match( '/[À-ÖØ-ÞĀ-Ž]/u', $lines[ $i ] ) ? $heights[ $i ] * 0.26 : 0;
			$gaps[] = $gap + $tail + $accent;
		}

		return $gaps;
	}

	private static function break_words( $words, $count ) {
		if ( 1 === $count ) {
			return array( implode( ' ', $words ) );
		}

		$face  = Typeface::get( 'regular' );
		$best  = null;
		$worst = INF;

		for ( $i = 1; $i <= count( $words ) - $count + 1; $i++ ) {
			$head   = implode( ' ', array_slice( $words, 0, $i ) );
			$lines  = array_merge( array( $head ), self::break_words( array_slice( $words, $i ), $count - 1 ) );
			$widest = max( array_map( array( $face, 'width' ), $lines ) );
			if ( $widest < $worst ) {
				$worst = $widest;
				$best  = $lines;
			}
		}

		return $best;
	}

	private static function combinations( $count ) {
		$sets = array( array() );
		for ( $i = 0; $i < $count; $i++ ) {
			$next = array();
			foreach ( $sets as $set ) {
				foreach ( array( 'narrow', 'regular', 'wide' ) as $face ) {
					$next[] = array_merge( $set, array( $face ) );
				}
			}
			$sets = $next;
		}
		return $sets;
	}
}
