<?php

namespace Chhaap;

class Motifs {

	private $key;
	private $spot;
	private $dice;
	private $x;
	private $y;
	private $w;
	private $h;
	private $unit;
	private $bleeds;

	public function __construct( Plate $key, Plate $spot, Dice $dice, array $area, $bleeds ) {
		$this->key    = $key;
		$this->spot   = $spot;
		$this->dice   = $dice;
		$this->bleeds = $bleeds;

		list( $this->x, $this->y, $this->w, $this->h ) = $area;

		$this->unit = min( $this->w, $this->h ) / 100;
	}

	public function draw( $motif ) {
		if ( method_exists( $this, $motif ) ) {
			$this->$motif();
		}
	}

	private function kites() {
		$u      = $this->unit;
		$right  = $this->dice->flip();
		$side   = $right ? 1 : -1;
		$hero_x = $this->x + $this->w * ( $right ? 0.36 : 0.64 );
		$hero_y = $this->y + $this->h * 0.44;
		$hand   = array( $this->x + $this->w * ( $right ? 1.02 : -0.02 ), $this->y + $this->h );

		$this->spot->circle( $this->x + $this->w * ( $right ? 0.74 : 0.26 ), $this->y + $this->h * 0.36, $u * 36 );

		$flock = array(
			array( $hero_x, $hero_y, $u * 37, -$side * $this->dice->between( 8, 24 ) ),
			array( $this->x + $this->w * ( $right ? 0.84 : 0.16 ), $this->y + $this->h * 0.23, $u * 17, $side * $this->dice->between( 10, 30 ) ),
			array( $this->x + $this->w * ( $right ? 0.72 : 0.28 ), $this->y + $this->h * 0.68, $u * 12, $side * $this->dice->between( -20, 10 ) ),
		);

		foreach ( $flock as $i => $kite ) {
			list( $x, $y, $size, $tilt ) = $kite;

			$thread = array();
			for ( $t = 0; $t <= 1.001; $t += 0.05 ) {
				$sag      = sin( $t * M_PI ) * $this->h * ( 0.12 - $i * 0.03 );
				$thread[] = array( $x + ( $hand[0] - $x ) * $t, $y + ( $hand[1] - $y ) * $t + $sag );
			}
			$this->key->ribbon( $thread, $u * 0.55 );
			$this->kite( $x, $y, $size, $tilt );
		}
	}

	private function kite( $x, $y, $s, $tilt ) {
		$left  = array( array( array( 0, -$s ), array( -$s * 0.86, 0 ), array( 0, $s ) ) );
		$right = array( array( array( 0, -$s ), array( $s * 0.86, 0 ), array( 0, $s ) ) );
		$fin   = array( array( array( 0, $s * 0.86 ), array( -$s * 0.26, $s * 1.3 ), array( $s * 0.26, $s * 1.3 ) ) );

		$bow = array();
		for ( $a = 0; $a <= 1.001; $a += 0.1 ) {
			$bow[] = array( ( $a * 2 - 1 ) * $s * 0.86, -sin( $a * M_PI ) * $s * 0.42 );
		}

		$badge = Plate::round( 0, $s * 0.06, $s * 0.2 );

		$edge = array( $right[0][0], $left[0][1], $left[0][2] );

		$this->spot->path( Plate::place( $left, $x, $y, 1, $tilt ) );
		$this->key->ribbon( Plate::place( array( $edge ), $x, $y, 1, $tilt )[0], $s * 0.025 );
		$this->key->path( Plate::place( array( $right[0], $badge ), $x, $y, 1, $tilt ) );
		$this->key->path( Plate::place( $fin, $x, $y, 1, $tilt ) );
		$this->key->ribbon( Plate::place( array( $bow ), $x, $y, 1, $tilt )[0], $s * 0.025 );
	}

	private function garba() {
		$cx    = $this->x + $this->w / 2;
		$cy    = $this->y + $this->h / 2;
		$r     = min( $this->w, $this->h ) / 2;
		$folds = $this->dice->pick( array( 8, 10, 12 ) );
		$spin  = $this->dice->between( 0, 360 / $folds );

		if ( $this->w > $this->h * 1.12 ) {
			foreach ( array( -1, 1 ) as $side ) {
				$this->wheel( $cx + $side * $r * 2.06, $cy, $r, $folds, $spin );
			}
		}
		$this->wheel( $cx, $cy, $r, $folds, $spin );
	}

	private function wheel( $cx, $cy, $r, $folds, $spin ) {
		$this->spot->circle( $cx, $cy, $r * 0.66 );
		$this->key->ring( $cx, $cy, $r * 0.7, $r * 0.025 );

		$petal = $this->petal( $r * 0.3, $r * 0.13 );
		$small = $this->petal( $r * 0.24, $r * 0.1 );

		for ( $i = 0; $i < $folds * 2; $i++ ) {
			$turn = $spin + $i * 180 / $folds;
			$a    = deg2rad( $turn );
			$this->spot->path( Plate::place( $petal, $cx + cos( $a ) * $r * 0.72, $cy + sin( $a ) * $r * 0.72, 0.92, $turn ) );
			$this->key->circle( $cx + cos( $a + M_PI / $folds / 2 ) * $r * 0.94, $cy + sin( $a + M_PI / $folds / 2 ) * $r * 0.94, $r * 0.028 );
		}

		for ( $i = 0; $i < $folds; $i++ ) {
			$turn = $spin + $i * 360 / $folds;
			$a    = deg2rad( $turn );
			$this->key->path( Plate::place( $petal, $cx + cos( $a ) * $r * 0.34, $cy + sin( $a ) * $r * 0.34, 1, $turn ) );

			$b = $a + M_PI / $folds;
			$this->key->circle( $cx + cos( $b ) * $r * 0.52, $cy + sin( $b ) * $r * 0.52, $r * 0.035 );
			$this->key->path( Plate::place( $small, $cx + cos( $b ) * $r * 0.12, $cy + sin( $b ) * $r * 0.12, 0.8, rad2deg( $b ) ) );
		}
	}

	private function petal( $length, $width ) {
		return array(
			array(
				array( 0, 0 ),
				array( $length * 0.2, -$width, $length * 0.62, -$width * 0.86 ),
				array( $length * 0.9, -$width * 0.7, $length, 0 ),
				array( $length * 0.9, $width * 0.7, $length * 0.62, $width * 0.86 ),
				array( $length * 0.2, $width, 0, 0 ),
			),
		);
	}

	private function stepwell() {
		$levels = $this->dice->pick( array( 4, 5 ) );
		$rise   = $this->h / $levels;
		$inset  = $this->w / 2 / ( $levels + 0.6 );
		$steps  = 4;

		$pool   = min( $inset * 1.7, $this->h * 0.36 );

		$this->spot->circle( $this->x + $this->w / 2, $this->y + $this->h - $pool, $pool );

		for ( $level = 0; $level < $levels; $level++ ) {
			$top   = $this->y + $level * $rise;
			$left  = $this->x + $level * $inset;
			$right = $this->x + $this->w - $level * $inset;
			$bays  = max( 1, $levels - $level );
			$bay   = ( $right - $left ) / $bays;

			$this->key->rect( $left, $top, $right - $left, $rise * 0.09 );

			for ( $b = 0; $b < $bays; $b++ ) {
				$x     = $left + $b * $bay;
				$tread = $bay / 2 / $steps;
				$riser = $rise * 0.91 / $steps;
				$dark  = array();
				$light = array();

				for ( $s = 0; $s < $steps; $s++ ) {
					$dark[] = array( $x + $s * $tread, $top + $rise * 0.09 + $s * $riser );
					$dark[] = array( $x + $s * $tread, $top + $rise * 0.09 + ( $s + 1 ) * $riser );

					$light[] = array( $x + $bay - $s * $tread, $top + $rise * 0.09 + $s * $riser );
					$light[] = array( $x + $bay - $s * $tread, $top + $rise * 0.09 + ( $s + 1 ) * $riser );
				}

				$dark[]  = array( $x + $bay / 2, $top + $rise );
				$dark[]  = array( $x + $bay / 2, $top + $rise * 0.09 );
				$light[] = array( $x + $bay / 2, $top + $rise );
				$light[] = array( $x + $bay / 2, $top + $rise * 0.09 );

				$this->key->polygon( $dark );
				$this->spot->polygon( $light );
			}
		}
	}

	private function monsoon() {
		$u     = $this->unit;
		$cx    = $this->x + $this->w * $this->dice->between( 0.42, 0.58 );
		$cy    = $this->y + $this->h * 0.56;
		$r     = min( $this->w * 0.4, $this->h * 0.47 );
		$tilt  = $this->dice->pick( array( -14, 14 ) );
		$slant = tan( deg2rad( $tilt ) );
		$above = $this->bleeds ? $this->h * 0.1 : 0;

		$this->spot->halftone(
			$this->x - $this->w * 0.1,
			$this->y - $above,
			$this->w * 1.2,
			$this->h * 0.52 + $above,
			$u * 5,
			function ( $across, $down ) {
				return 1.02 * ( 1 - $down );
			}
		);

		for ( $i = 0; $i < 54; $i++ ) {
			$x      = $this->x + $this->w * ( $i + $this->dice->roll() ) / 54;
			$length = $this->h * $this->dice->between( 0.12, 0.3 );
			$top    = $this->y - $above + $this->h * $this->dice->between( 0.02, 0.76 );
			if ( abs( $x - $cx ) < $r * 1.08 && $top + $length > $cy - $r * 1.08 ) {
				$length = min( $length, $cy - $r * 1.08 - $top );
			}
			if ( $length > $this->h * 0.04 ) {
				$this->key->line( $x, $top, $x - $slant * $length, $top + $length, $u * 1.1 );
			}
		}

		$ribs = array( -1, -0.62, -0.22, 0.22, 0.62, 1 );
		for ( $i = 0; $i < 5; $i++ ) {
			$panel = array( array( 0, -$r ) );
			for ( $a = 0; $a <= 90; $a += 6 ) {
				$panel[] = array( $ribs[ $i ] * $r * sin( deg2rad( $a ) ), -$r * cos( deg2rad( $a ) ) );
			}
			$middle  = ( $ribs[ $i ] + $ribs[ $i + 1 ] ) / 2 * $r;
			$panel[] = array( $middle, -$r * 0.2, $ribs[ $i + 1 ] * $r, 0 );
			for ( $a = 84; $a >= 0; $a -= 6 ) {
				$panel[] = array( $ribs[ $i + 1 ] * $r * sin( deg2rad( $a ) ), -$r * cos( deg2rad( $a ) ) );
			}
			$plate = $i % 2 ? $this->spot : $this->key;
			$plate->path( Plate::place( array( $panel ), $cx, $cy, 1, $tilt ) );
		}

		$pole = array( array( 0, -$r * 1.1 ), array( 0, -$r * 0.98 ) );
		$this->key->ribbon( Plate::place( array( $pole ), $cx, $cy, 1, $tilt )[0], $u * 2 );

		$hook = array( array( 0, -$r * 0.1 ), array( 0, $r * 0.62 ) );
		for ( $a = 0; $a <= 180; $a += 15 ) {
			$hook[] = array( $r * 0.12 - cos( deg2rad( $a ) ) * $r * 0.12, $r * 0.66 + sin( deg2rad( $a ) ) * $r * 0.12 );
		}
		$this->key->ribbon( Plate::place( array( $hook ), $cx, $cy, 1, $tilt )[0], $u * 2.4 );
	}

	private function sun() {
		$corner = $this->dice->pick( array( 0, 0.5, 1 ) );
		$cx     = $this->x + $this->w * $corner;
		$cy     = $this->y + $this->h;
		$reach  = min( $this->h, 0.5 === $corner ? $this->w * 0.6 : $this->w );
		$r      = $reach * ( 0.5 === $corner ? 0.45 : 0.54 );
		$rays   = $this->dice->pick( array( 11, 13, 15 ) );
		$from   = 0.0 === (float) $corner ? -90 : -180;
		$span   = 0.5 === $corner ? 180 : 90;
		$rays   = 0.5 === $corner ? $rays : (int) ceil( $rays / 1.6 );
		$slice  = $span / ( $rays * 2 - 1 );

		for ( $i = 0; $i < $rays; $i++ ) {
			$a     = $from + $i * 2 * $slice;
			$outer = $reach * ( $i % 2 ? 0.86 : 1 );
			$wedge = array_merge(
				Plate::round( $cx, $cy, $outer, $a, $a + $slice ),
				Plate::round( $cx, $cy, $r * 1.14, $a + $slice, $a )
			);
			$this->key->polygon( $wedge );
		}

		$disc   = Plate::round( $cx, $cy, $r, $from, $from + $span );
		$disc[] = array( $cx, $cy );
		$this->spot->polygon( $disc );

		$cell = $r / 9;
		for ( $ring = 1; $ring <= 8; $ring++ ) {
			$dots = max( 1, (int) round( deg2rad( $span ) * $ring ) );
			for ( $i = 0; $i < $dots; $i++ ) {
				$a = deg2rad( $from + $span * ( $i + 0.5 ) / $dots );
				$this->key->circle( $cx + cos( $a ) * $cell * $ring, $cy + sin( $a ) * $cell * $ring, $cell * 0.42 * ( 1 - $ring / 10 ) );
			}
		}
	}

	private function chai() {
		$wide    = $this->w / $this->h;
		$columns = $wide > 1.5 ? 4 : ( $wide > 0.8 ? 3 : 2 );
		$rows    = max( 1, (int) round( $columns / $wide / 1.35 ) );
		$cell_w  = $this->w / $columns;
		$cell_h  = $this->h / $rows;
		$scale   = min( $cell_w / 76, $cell_h / 104 );
		$special = (int) floor( $this->dice->roll() * $columns * $rows );

		for ( $i = 0; $i < $columns * $rows; $i++ ) {
			$cx    = $this->x + ( $i % $columns + 0.5 ) * $cell_w;
			$floor = $this->y + ( floor( $i / $columns ) + 1 ) * $cell_h - ( $cell_h - $scale * 104 ) / 2;
			$this->glass( $cx, $floor, $scale, $i === $special );
		}
	}

	private function glass( $x, $floor, $s, $special ) {
		$top    = 30;
		$bottom = 22;
		$tall   = 74;
		$level  = $special ? 0.9 : $this->dice->between( 0.55, 0.8 );
		$edge   = $bottom + ( $top - $bottom ) * $level;

		$tea   = array( array( array( -$bottom, -4 ), array( -$edge, -$tall * $level ), array( $edge, -$tall * $level ), array( $bottom, -4 ) ) );
		$glass = array(
			array( array( -$top, -$tall ), array( $top, -$tall ), array( $bottom + 2, 0 ), array( -$bottom - 2, 0 ) ),
			array( array( -$top + 3.4, -$tall + 3 ), array( $top - 3.4, -$tall + 3 ), array( $bottom - 1.4, -7 ), array( -$bottom + 1.4, -7 ) ),
		);

		if ( $special ) {
			$this->key->path( Plate::place( $tea, $x, $floor, $s ) );
		} else {
			$this->spot->path( Plate::place( $tea, $x, $floor, $s ) );
		}
		$this->key->path( Plate::place( $glass, $x, $floor, $s ) );

		foreach ( array( -0.5, 0, 0.5 ) as $rib ) {
			$plate = $special ? $this->spot : $this->key;
			$from  = array( $x + $rib * $bottom * 1.1 * $s, $floor - 7 * $s );
			$to    = array( $x + $rib * $top * 0.98 * $s, $floor - $tall * 0.62 * $s );
			$plate->line( $from[0], $from[1], $to[0], $to[1], 2.2 * $s );
		}

		foreach ( $special ? array( -12, 0, 12 ) : array( 0 ) as $offset ) {
			$steam = array();
			for ( $t = 0; $t <= 1.001; $t += 0.1 ) {
				$steam[] = array( $x + ( $offset + sin( $t * M_PI * 2 ) * 3.6 ) * $s, $floor - ( $tall + 6 + $t * 20 ) * $s );
			}
			$this->spot->ribbon( $steam, 3 * $s );
		}
	}

	private function mango() {
		$wide    = $this->w / $this->h;
		$columns = $wide > 1.5 ? 4 : 3;
		$rows    = max( 1, (int) round( $columns / $wide ) );
		$cell_w  = $this->w / $columns;
		$cell_h  = $this->h / $rows;
		$scale   = min( $cell_w, $cell_h ) / 100;
		$lean    = $this->dice->between( -14, 14 );

		for ( $row = 0; $row < $rows; $row++ ) {
			for ( $column = 0; $column < $columns; $column++ ) {
				$x    = $this->x + ( $column + 0.5 ) * $cell_w;
				$y    = $this->y + ( $row + 0.5 ) * $cell_h;
				$odd  = ( $row + $column ) % 2;
				$turn = $lean + ( $odd ? 180 : 0 );
				$this->fruit( $x, $y, $scale * 0.9, $turn, $odd );
			}
		}
	}

	private function fruit( $x, $y, $s, $turn, $dark ) {
		$body = array(
			array(
				array( -2, -34 ),
				array( 30, -42, 38, -8 ),
				array( 42, 26, 6, 38 ),
				array( -16, 44, -40, 34 ),
				array( -26, 28, -30, 12 ),
				array( -36, -28, -2, -34 ),
			),
			array(
				array( 27, -8 ),
				array( 24, -24, 10, -26 ),
				array( 18, -16, 19, -5 ),
				array( 19, 8, 12, 17 ),
				array( 28, 8, 27, -8 ),
			),
		);
		$leaf = array( array( array( -2, -34 ), array( 4, -60, 38, -52 ), array( 26, -32, -2, -34 ) ) );

		$flesh = $dark ? $this->key : $this->spot;
		$green = $dark ? $this->spot : $this->key;

		$flesh->path( Plate::place( $body, $x, $y, $s, $turn ) );
		$green->path( Plate::place( $leaf, $x, $y, $s, $turn ) );
	}

	private function jali() {
		$columns = $this->dice->pick( array( 3, 4 ) );
		$cell    = $this->w / $columns;
		$rows    = max( 1, (int) round( $this->h / $cell ) );
		if ( $rows * $cell > $this->h * 1.02 ) {
			$cell    = $this->h / $rows;
			$columns = max( 1, (int) floor( $this->w / $cell + 0.05 ) );
		}
		$left = $this->x + ( $this->w - $columns * $cell ) / 2;
		$top  = $this->y + ( $this->h - $rows * $cell ) / 2;
		$flip = $this->dice->flip() ? 1 : 0;

		for ( $row = 0; $row < $rows; $row++ ) {
			for ( $column = 0; $column < $columns; $column++ ) {
				$x = $left + ( $column + 0.5 ) * $cell;
				$y = $top + ( $row + 0.5 ) * $cell;

				if ( ( $row + $column + $flip ) % 2 ) {
					$this->spot->path( array( $this->star( $x, $y, $cell * 0.5, $cell * 0.37, 8 ), Plate::round( $x, $y, $cell * 0.15 ) ) );
					$this->key->ring( $x, $y, $cell * 0.24, $cell * 0.05 );
				} else {
					$square = array( array( $x - $cell / 2, $y - $cell / 2 ), array( $x + $cell / 2, $y - $cell / 2 ), array( $x + $cell / 2, $y + $cell / 2 ), array( $x - $cell / 2, $y + $cell / 2 ) );
					$this->key->path( array( $square, $this->star( $x, $y, $cell * 0.46, $cell * 0.34, 8 ) ) );
					$this->spot->circle( $x, $y, $cell * 0.17 );
				}
			}
		}
	}

	private function star( $x, $y, $outer, $inner, $tips ) {
		$points = array();
		for ( $i = 0; $i < $tips * 2; $i++ ) {
			$r        = $i % 2 ? $inner : $outer;
			$angle    = M_PI * $i / $tips;
			$points[] = array( $x + cos( $angle ) * $r, $y + sin( $angle ) * $r );
		}
		return $points;
	}
}
