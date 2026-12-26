<?php

namespace Chhaap;

class Plate {

	public $ink;
	public $shapes = array();

	public function __construct( $ink ) {
		$this->ink = $ink;
	}

	public function path( array $contours ) {
		if ( $contours ) {
			$this->shapes[] = array( 'path', $contours );
		}
	}

	public function polygon( array $points ) {
		$this->path( array( $points ) );
	}

	public function rect( $x, $y, $w, $h ) {
		$this->polygon( array( array( $x, $y ), array( $x + $w, $y ), array( $x + $w, $y + $h ), array( $x, $y + $h ) ) );
	}

	public function circle( $x, $y, $r ) {
		$this->shapes[] = array( 'circle', $x, $y, $r );
	}

	public function ring( $x, $y, $r, $thickness ) {
		$this->path( array( self::round( $x, $y, $r ), self::round( $x, $y, $r - $thickness ) ) );
	}

	public function line( $x1, $y1, $x2, $y2, $thickness ) {
		$this->ribbon( array( array( $x1, $y1 ), array( $x2, $y2 ) ), $thickness );
	}

	public function ribbon( array $points, $thickness ) {
		$left  = array();
		$right = array();
		$last  = count( $points ) - 1;

		foreach ( $points as $i => $point ) {
			$from   = $points[ max( 0, $i - 1 ) ];
			$to     = $points[ min( $last, $i + 1 ) ];
			$dx     = $to[0] - $from[0];
			$dy     = $to[1] - $from[1];
			$length = hypot( $dx, $dy );
			$length = $length ? $length : 1;
			$nx     = -$dy / $length * $thickness / 2;
			$ny     = $dx / $length * $thickness / 2;

			$left[] = array( $point[0] + $nx, $point[1] + $ny );
			array_unshift( $right, array( $point[0] - $nx, $point[1] - $ny ) );
		}

		$this->polygon( array_merge( $left, $right ) );
	}

	public function halftone( $x, $y, $w, $h, $cell, callable $density ) {
		$row = 0;
		for ( $cy = $y + $cell / 2; $cy < $y + $h; $cy += $cell * 0.5 ) {
			$shift = $row % 2 ? $cell / 2 : 0;
			for ( $cx = $x + $cell / 2 + $shift; $cx < $x + $w; $cx += $cell ) {
				$r = $density( ( $cx - $x ) / $w, ( $cy - $y ) / $h ) * $cell * 0.5;
				if ( $r > $cell * 0.06 ) {
					$this->circle( $cx, $cy, $r );
				}
			}
			++$row;
		}
	}

	public static function round( $x, $y, $r, $from = 0.0, $to = 360.0 ) {
		$points = array();
		$steps  = max( 8, (int) ceil( abs( $to - $from ) / 5 ) );
		for ( $i = 0; $i <= $steps; $i++ ) {
			$angle    = deg2rad( $from + ( $to - $from ) * $i / $steps );
			$points[] = array( $x + cos( $angle ) * $r, $y + sin( $angle ) * $r );
		}
		return $points;
	}

	public static function place( array $contours, $x, $y, $scale = 1.0, $degrees = 0.0 ) {
		$sin = sin( deg2rad( $degrees ) ) * $scale;
		$cos = cos( deg2rad( $degrees ) ) * $scale;

		foreach ( $contours as &$contour ) {
			foreach ( $contour as &$node ) {
				$moved = array();
				for ( $i = 0; $i < count( $node ); $i += 2 ) {
					$moved[] = $x + $node[ $i ] * $cos - $node[ $i + 1 ] * $sin;
					$moved[] = $y + $node[ $i ] * $sin + $node[ $i + 1 ] * $cos;
				}
				$node = $moved;
			}
			unset( $node );
		}
		unset( $contour );

		return $contours;
	}
}
