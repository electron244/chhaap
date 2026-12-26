<?php

namespace Chhaap;

class Dice {

	private $state;

	public function __construct( $seed ) {
		$this->state = ( abs( (int) $seed ) % 2147483646 ) + 1;
		$this->roll();
		$this->roll();
	}

	public function roll() {
		$this->state = ( $this->state * 48271 ) % 2147483647;
		return $this->state / 2147483647;
	}

	public function between( $low, $high ) {
		return $low + $this->roll() * ( $high - $low );
	}

	public function pick( array $items ) {
		$items = array_values( $items );
		return $items[ (int) floor( $this->roll() * count( $items ) ) ];
	}

	public function flip() {
		return $this->roll() < 0.5;
	}
}
