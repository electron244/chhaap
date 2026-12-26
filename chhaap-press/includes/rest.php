<?php

namespace Chhaap;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

function register_routes() {
	register_rest_route(
		'chhaap/v1',
		'/posters/(?P<id>\d+)/(?P<format>[a-z]+)\.(?P<type>svg|png)',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\serve_poster',
			'permission_callback' => __NAMESPACE__ . '\can_view_poster',
			'args'                => array(
				'format' => array(
					'type' => 'string',
					'enum' => array_keys( config( 'formats' ) ),
				),
			),
		)
	);

	register_rest_route(
		'chhaap/v1',
		'/preview',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\serve_preview',
			'permission_callback' => '__return_true',
			'args'                => array(
				'title'  => array(
					'type'      => 'string',
					'maxLength' => 200,
					'default'   => '',
				),
				'format' => array(
					'type'    => 'string',
					'enum'    => array_keys( config( 'formats' ) ),
					'default' => 'portrait',
				),
				'seed'   => array(
					'type'    => 'integer',
					'minimum' => 0,
					'default' => 0,
				),
				'motif'  => array( 'type' => 'string' ),
				'paper'  => array( 'type' => 'string' ),
				'layout' => array( 'type' => 'string' ),
			),
		)
	);
}
add_action( 'rest_api_init', __NAMESPACE__ . '\register_routes' );

function can_view_poster( WP_REST_Request $request ) {
	$post = get_post( (int) $request['id'] );

	if ( ! $post || ! in_array( $post->post_type, post_types(), true ) ) {
		return new WP_Error( 'chhaap_no_poster', __( 'There is no poster for this post.', 'chhaap-press' ), array( 'status' => 404 ) );
	}

	return is_post_publicly_viewable( $post ) || current_user_can( 'read_post', $post->ID );
}

function serve_poster( WP_REST_Request $request ) {
	if ( 'png' === $request['type'] && ! Png::available() ) {
		return new WP_Error( 'chhaap_no_gd', __( 'PNG posters need the GD extension. Ask your host to turn it on, or download the SVG.', 'chhaap-press' ), array( 'status' => 501 ) );
	}

	$image    = Store::image( (int) $request['id'], $request['format'], $request['type'] );
	$body     = $image['body'] ?? file_get_contents( $image['path'] );
	$filename = '';

	if ( $request['download'] ) {
		$filename = get_post_field( 'post_name', (int) $request['id'] ) . "-{$request['format']}.{$request['type']}";
	}

	return picture( $body, $request['type'], $filename );
}

function serve_preview( WP_REST_Request $request ) {
	$fields = array( 'title', 'motif', 'paper', 'layout', 'seed' );
	$design = resolve( array_intersect_key( $request->get_params(), array_flip( $fields ) ) );

	return picture( Svg::render( new Poster( $design, $request['format'] ) ), 'svg' );
}

function picture( $body, $type, $filename = '' ) {
	$response = new WP_REST_Response( $body );
	$response->header( 'Content-Type', 'png' === $type ? 'image/png' : 'image/svg+xml; charset=utf-8' );
	$response->header( 'Cache-Control', 'public, max-age=86400' );
	$response->header( 'X-Chhaap', 'poster' );

	if ( $filename ) {
		$response->header( 'Content-Disposition', 'attachment; filename="' . sanitize_file_name( $filename ) . '"' );
	}

	return $response;
}

function send_picture( $served, $response ) {
	if ( $served || ! isset( $response->get_headers()['X-Chhaap'] ) ) {
		return $served;
	}

	echo $response->get_data();
	return true;
}
add_filter( 'rest_pre_serve_request', __NAMESPACE__ . '\send_picture', 10, 2 );
