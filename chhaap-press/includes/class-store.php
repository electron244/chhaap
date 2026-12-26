<?php

namespace Chhaap;

class Store {

	public static function signature( array $design ) {
		return substr( md5( CHHAAP_VERSION . wp_json_encode( $design ) . wp_json_encode( config( 'papers' ) ) ), 0, 10 );
	}

	public static function image( $post, $format, $type ) {
		$post   = get_post( $post );
		$design = design_for( $post );
		$name   = "{$post->ID}-{$format}-" . self::signature( $design ) . ".{$type}";
		$folder = self::folder();

		if ( $folder && is_readable( $folder['path'] . $name ) ) {
			return array(
				'body' => null,
				'path' => $folder['path'] . $name,
				'url'  => $folder['url'] . $name,
			);
		}

		$poster = new Poster( $design, $format );
		$body   = 'png' === $type ? Png::render( $poster ) : Svg::render( $poster );
		$saved  = $folder && false !== file_put_contents( $folder['path'] . $name, $body );

		return array(
			'body' => $body,
			'path' => $saved ? $folder['path'] . $name : null,
			'url'  => $saved ? $folder['url'] . $name : poster_url( $post, $format, $type ),
		);
	}

	public static function forget( $post_id ) {
		$folder = self::folder();
		if ( $folder ) {
			array_map( 'wp_delete_file', glob( $folder['path'] . (int) $post_id . '-*' ) );
		}
	}

	private static function folder() {
		$uploads = wp_upload_dir( null, false );
		$path    = trailingslashit( $uploads['basedir'] ) . 'chhaap/';

		if ( ! wp_mkdir_p( $path ) ) {
			return null;
		}

		return array(
			'path' => $path,
			'url'  => set_url_scheme( trailingslashit( $uploads['baseurl'] ) . 'chhaap/' ),
		);
	}
}

add_action( 'wp_after_insert_post', array( Store::class, 'forget' ) );
add_action( 'deleted_post', array( Store::class, 'forget' ) );
