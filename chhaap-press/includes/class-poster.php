<?php

namespace Chhaap;

class Poster {

	public $width;
	public $height;
	public $paper;
	public $title;
	public $key;
	public $spot;

	public function __construct( array $design, $format = 'portrait' ) {
		$size  = config( 'formats' )[ $format ];
		$stock = config( 'papers' )[ $design['paper'] ];

		$this->width  = $size['width'];
		$this->height = $size['height'];
		$this->paper  = $stock['paper'];
		$this->title  = $design['title'];
		$this->key    = new Plate( $stock['key'] );
		$this->spot   = new Plate( $stock['spot'] );

		$this->compose( $design );
	}

	private function compose( $design ) {
		$margin = min( $this->width, $this->height ) * 0.055;
		$foot   = min( $this->width, $this->height ) * 0.026;
		$x      = $margin;
		$y      = $margin;
		$w      = $this->width - $margin * 2;
		$h      = $this->height - $margin * 2.7 - $foot;

		$this->imprint( $design, $x, $this->height - $margin, $w, $foot );

		if ( $this->width > $this->height * 1.3 ) {
			$column = $w * 0.5;
			$set    = Typesetter::set( $design['title'], $column, $h );
			$art    = $set ? array( $x + $column + $margin, $y, $w - $column - $margin, $h ) : array( $x, $y, $w, $h );
			$type_y = $y + $h - ( $set ? $set['height'] : 0 );
		} else {
			$set    = Typesetter::set( $design['title'], $w, $h * 0.44 );
			$taken  = $set ? $set['height'] + $margin * 0.9 : 0;
			$above  = 'head' === $design['layout'];
			$art    = array( $x, $above ? $y + $taken : $y, $w, $h - $taken );
			$type_y = $above ? $y : $y + $h - ( $set ? $set['height'] : 0 );
		}

		$motifs = new Motifs( $this->key, $this->spot, new Dice( $design['seed'] ), $art, $art[1] <= $y );
		$motifs->draw( $design['motif'] );

		foreach ( $set ? $set['lines'] : array() as $line ) {
			$face = Typeface::get( $line['face'] );
			$this->key->path( $face->outline( $line['text'], $x, $type_y + $line['baseline'], $line['size'] ) );
		}
	}

	private function imprint( $design, $x, $baseline, $w, $size ) {
		$face  = Typeface::get( 'regular' );
		$notes = array( 'છાપ', $design['imprint'], $design['date'] );
		$notes = array_values( array_filter( $notes, array( $face, 'supports' ) ) );
		$last  = count( $notes ) - 1;

		foreach ( $notes as $i => $note ) {
			$offset = $last ? ( $w - $face->width( $note ) * $size ) * $i / $last : 0;
			$this->key->path( $face->outline( $note, $x + $offset, $baseline, $size ) );
		}
	}
}
