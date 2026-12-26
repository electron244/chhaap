<?php

namespace Chhaap;

class Typeface {

	private static $loaded = array();

	private $data;
	private $tables = array();
	private $em;
	private $long_offsets;
	private $metric_count;
	private $map    = array();
	private $kerns  = array();
	private $glyphs = array();

	public static function get( $name ) {
		if ( ! isset( self::$loaded[ $name ] ) ) {
			self::$loaded[ $name ] = new self( CHHAAP_DIR . "fonts/anek-{$name}.ttf" );
		}
		return self::$loaded[ $name ];
	}

	private function __construct( $file ) {
		$this->data = file_get_contents( $file );

		$count = $this->u16( 4 );
		for ( $i = 0; $i < $count; $i++ ) {
			$entry                                          = 12 + $i * 16;
			$this->tables[ substr( $this->data, $entry, 4 ) ] = $this->u32( $entry + 8 );
		}

		$this->em           = $this->u16( $this->tables['head'] + 18 );
		$this->long_offsets = 1 === $this->u16( $this->tables['head'] + 50 );
		$this->metric_count = $this->u16( $this->tables['hhea'] + 34 );

		$this->read_characters();
		$this->read_kerning();
	}

	public function supports( $text ) {
		foreach ( mb_str_split( $text ) as $char ) {
			if ( ! isset( $this->map[ mb_ord( $char ) ] ) ) {
				return false;
			}
		}
		return true;
	}

	public function width( $text ) {
		$total    = 0;
		$previous = null;

		foreach ( $this->glyph_ids( $text ) as $id ) {
			$total   += $this->advance( $id ) + $this->kern( $previous, $id );
			$previous = $id;
		}

		return $total / $this->em;
	}

	public function outline( $text, $x, $baseline, $size ) {
		$scale    = $size / $this->em;
		$pen      = 0;
		$previous = null;
		$contours = array();

		foreach ( $this->glyph_ids( $text ) as $id ) {
			$pen += $this->kern( $previous, $id );
			foreach ( $this->glyph( $id ) as $contour ) {
				foreach ( $contour as &$node ) {
					for ( $i = 0; $i < count( $node ); $i += 2 ) {
						$node[ $i ]     = $x + ( $pen + $node[ $i ] ) * $scale;
						$node[ $i + 1 ] = $baseline - $node[ $i + 1 ] * $scale;
					}
				}
				unset( $node );
				$contours[] = $contour;
			}
			$pen     += $this->advance( $id );
			$previous = $id;
		}

		return $contours;
	}

	private function glyph_ids( $text ) {
		$ids = array();
		foreach ( mb_str_split( $text ) as $char ) {
			$code = mb_ord( $char );
			if ( isset( $this->map[ $code ] ) ) {
				$ids[] = $this->map[ $code ];
			}
		}
		return $ids;
	}

	private function kern( $left, $right ) {
		return null === $left ? 0 : ( $this->kerns[ $left << 16 | $right ] ?? 0 );
	}

	private function advance( $id ) {
		return $this->u16( $this->tables['hmtx'] + min( $id, $this->metric_count - 1 ) * 4 );
	}

	private function glyph( $id ) {
		if ( ! isset( $this->glyphs[ $id ] ) ) {
			$this->glyphs[ $id ] = $this->read_glyph( $id );
		}
		return $this->glyphs[ $id ];
	}

	private function read_glyph( $id ) {
		$loca = $this->tables['loca'];
		if ( $this->long_offsets ) {
			$start = $this->u32( $loca + $id * 4 );
			$end   = $this->u32( $loca + $id * 4 + 4 );
		} else {
			$start = $this->u16( $loca + $id * 2 ) * 2;
			$end   = $this->u16( $loca + $id * 2 + 2 ) * 2;
		}

		if ( $start === $end ) {
			return array();
		}

		$at    = $this->tables['glyf'] + $start;
		$count = $this->i16( $at );

		return $count < 0 ? $this->read_compound( $at + 10 ) : $this->read_simple( $at + 10, $count );
	}

	private function read_simple( $at, $count ) {
		$ends = array();
		for ( $i = 0; $i < $count; $i++ ) {
			$ends[] = $this->u16( $at + $i * 2 );
		}

		$at    += $count * 2;
		$at    += 2 + $this->u16( $at );
		$total  = end( $ends ) + 1;
		$flags  = array();

		while ( count( $flags ) < $total ) {
			$flag    = ord( $this->data[ $at++ ] );
			$flags[] = $flag;
			if ( $flag & 8 ) {
				$repeat = ord( $this->data[ $at++ ] );
				while ( $repeat-- ) {
					$flags[] = $flag;
				}
			}
		}

		$xs = $this->read_axis( $flags, $at, 2, 16 );
		$ys = $this->read_axis( $flags, $at, 4, 32 );

		$contours = array();
		$first    = 0;
		foreach ( $ends as $last ) {
			$points = array();
			for ( $i = $first; $i <= $last; $i++ ) {
				$points[] = array( $xs[ $i ], $ys[ $i ], (bool) ( $flags[ $i ] & 1 ) );
			}
			if ( count( $points ) > 2 ) {
				$contours[] = $this->trace( $points );
			}
			$first = $last + 1;
		}

		return $contours;
	}

	private function read_axis( $flags, &$at, $short, $same ) {
		$value  = 0;
		$values = array();

		foreach ( $flags as $flag ) {
			if ( $flag & $short ) {
				$step   = ord( $this->data[ $at++ ] );
				$value += $flag & $same ? $step : -$step;
			} elseif ( ! ( $flag & $same ) ) {
				$value += $this->i16( $at );
				$at    += 2;
			}
			$values[] = $value;
		}

		return $values;
	}

	private function trace( $points ) {
		if ( ! $points[0][2] ) {
			$last = end( $points );
			if ( $last[2] ) {
				array_unshift( $points, array_pop( $points ) );
			} else {
				array_unshift( $points, array( ( $points[0][0] + $last[0] ) / 2, ( $points[0][1] + $last[1] ) / 2, true ) );
			}
		}

		$nodes    = array( array( $points[0][0], $points[0][1] ) );
		$points[] = $points[0];
		$handle   = null;

		foreach ( array_slice( $points, 1 ) as $point ) {
			list( $x, $y, $on ) = $point;

			if ( $on ) {
				$nodes[] = $handle ? array( $handle[0], $handle[1], $x, $y ) : array( $x, $y );
				$handle  = null;
				continue;
			}

			if ( $handle ) {
				$nodes[] = array( $handle[0], $handle[1], ( $handle[0] + $x ) / 2, ( $handle[1] + $y ) / 2 );
			}
			$handle = array( $x, $y );
		}

		return $nodes;
	}

	private function read_compound( $at ) {
		$contours = array();

		do {
			$flags = $this->u16( $at );
			$id    = $this->u16( $at + 2 );
			$at   += 4;

			if ( $flags & 1 ) {
				$dx  = $this->i16( $at );
				$dy  = $this->i16( $at + 2 );
				$at += 4;
			} else {
				$dx  = $this->i8( $at );
				$dy  = $this->i8( $at + 1 );
				$at += 2;
			}

			$a = 1;
			$b = 0;
			$c = 0;
			$d = 1;

			if ( $flags & 8 ) {
				$a   = $this->i16( $at ) / 16384;
				$d   = $a;
				$at += 2;
			} elseif ( $flags & 64 ) {
				$a   = $this->i16( $at ) / 16384;
				$d   = $this->i16( $at + 2 ) / 16384;
				$at += 4;
			} elseif ( $flags & 128 ) {
				$a   = $this->i16( $at ) / 16384;
				$b   = $this->i16( $at + 2 ) / 16384;
				$c   = $this->i16( $at + 4 ) / 16384;
				$d   = $this->i16( $at + 6 ) / 16384;
				$at += 8;
			}

			foreach ( $this->glyph( $id ) as $contour ) {
				foreach ( $contour as &$node ) {
					for ( $i = 0; $i < count( $node ); $i += 2 ) {
						$x              = $node[ $i ];
						$y              = $node[ $i + 1 ];
						$node[ $i ]     = $a * $x + $c * $y + $dx;
						$node[ $i + 1 ] = $b * $x + $d * $y + $dy;
					}
				}
				unset( $node );
				$contours[] = $contour;
			}
		} while ( $flags & 32 );

		return $contours;
	}

	private function read_characters() {
		$cmap   = $this->tables['cmap'];
		$count  = $this->u16( $cmap + 2 );
		$offset = null;

		for ( $i = 0; $i < $count; $i++ ) {
			$candidate = $cmap + $this->u32( $cmap + 8 + $i * 8 );
			if ( 4 === $this->u16( $candidate ) ) {
				$offset = $candidate;
			}
		}

		$segments = $this->u16( $offset + 6 ) / 2;
		$ends     = $offset + 14;
		$starts   = $ends + $segments * 2 + 2;
		$deltas   = $starts + $segments * 2;
		$ranges   = $deltas + $segments * 2;

		for ( $s = 0; $s < $segments; $s++ ) {
			$end   = $this->u16( $ends + $s * 2 );
			$start = $this->u16( $starts + $s * 2 );
			$delta = $this->u16( $deltas + $s * 2 );
			$range = $this->u16( $ranges + $s * 2 );

			for ( $code = $start; $code <= $end && $code < 0xffff; $code++ ) {
				$id = $code;
				if ( $range ) {
					$id = $this->u16( $ranges + $s * 2 + $range + ( $code - $start ) * 2 );
					if ( ! $id ) {
						continue;
					}
				}
				$this->map[ $code ] = ( $id + $delta ) & 0xffff;
			}
		}
	}

	private function read_kerning() {
		if ( ! isset( $this->tables['kern'] ) ) {
			return;
		}

		$at    = $this->tables['kern'] + 4;
		$pairs = $this->u16( $at + 6 );
		$at   += 14;

		for ( $i = 0; $i < $pairs; $i++ ) {
			$this->kerns[ $this->u32( $at + $i * 6 ) ] = $this->i16( $at + $i * 6 + 4 );
		}
	}

	private function u16( $at ) {
		return ord( $this->data[ $at ] ) << 8 | ord( $this->data[ $at + 1 ] );
	}

	private function u32( $at ) {
		return $this->u16( $at ) << 16 | $this->u16( $at + 2 );
	}

	private function i16( $at ) {
		$value = $this->u16( $at );
		return $value > 32767 ? $value - 65536 : $value;
	}

	private function i8( $at ) {
		$value = ord( $this->data[ $at ] );
		return $value > 127 ? $value - 256 : $value;
	}
}
