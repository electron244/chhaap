<?php

namespace Chhaap;

use WP_CLI;
use WP_CLI\Utils;

class Command {

	public function print( $args, $assoc_args ) {
		$type    = Utils\get_flag_value( $assoc_args, 'type', 'png' );
		$formats = array_keys( config( 'formats' ) );

		if ( ! in_array( $type, array( 'png', 'svg' ), true ) ) {
			WP_CLI::error( 'Type has to be png or svg.' );
		}

		$ids = get_posts(
			array(
				'post_type'   => post_types(),
				'post_status' => 'publish',
				'numberposts' => -1,
				'fields'      => 'ids',
			)
		);

		$progress = Utils\make_progress_bar( 'Printing posters', count( $ids ) * count( $formats ) );
		foreach ( $ids as $id ) {
			foreach ( $formats as $format ) {
				Store::image( $id, $format, $type );
				$progress->tick();
			}
		}
		$progress->finish();

		WP_CLI::success( sprintf( 'Printed %d posts in %d sizes.', count( $ids ), count( $formats ) ) );
	}
}
