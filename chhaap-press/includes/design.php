<?php

namespace Chhaap;

const META_KEY = 'chhaap_design';

function config( $section ) {
	static $config = null;

	if ( null === $config ) {
		$config = apply_filters( 'chhaap_config', require CHHAAP_DIR . 'config.php' );
	}

	return $config[ $section ];
}

function post_types() {
	return apply_filters( 'chhaap_post_types', array( 'post' ) );
}

function match_motif( $title, $seed ) {
	$words = preg_split( '/[^\p{L}\p{N}]+/u', mb_strtolower( $title ), -1, PREG_SPLIT_NO_EMPTY );
	$best  = null;
	$score = 0;

	foreach ( config( 'motifs' ) as $name => $motif ) {
		$hits = count( array_intersect( $words, $motif['words'] ) );
		if ( $hits > $score ) {
			$best  = $name;
			$score = $hits;
		}
	}

	return $best ?? ( new Dice( $seed ) )->pick( array_keys( config( 'motifs' ) ) );
}

function resolve( array $input ) {
	$title = trim( wp_strip_all_tags( (string) ( $input['title'] ?? '' ) ) );
	$seed  = absint( $input['seed'] ?? 0 );
	$seed  = $seed ? $seed : crc32( $title );
	$dice  = new Dice( $seed + 11 );

	$chosen = array(
		'paper'  => $dice->pick( array_keys( config( 'papers' ) ) ),
		'layout' => $dice->pick( array_keys( config( 'layouts' ) ) ),
	);

	foreach ( array( 'paper', 'layout' ) as $part ) {
		$value = $input[ $part ] ?? '';
		if ( isset( config( $part . 's' )[ $value ] ) ) {
			$chosen[ $part ] = $value;
		}
	}

	$motif = $input['motif'] ?? '';
	if ( ! isset( config( 'motifs' )[ $motif ] ) ) {
		$motif = match_motif( $title, $seed );
	}

	return array(
		'title'   => $title,
		'seed'    => $seed,
		'motif'   => $motif,
		'paper'   => $chosen['paper'],
		'layout'  => $chosen['layout'],
		'imprint' => $input['imprint'] ?? apply_filters( 'chhaap_imprint', wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
		'date'    => $input['date'] ?? wp_date( 'j F Y' ),
	);
}

function design_for( $post ) {
	$post  = get_post( $post );
	$saved = array_filter( (array) get_post_meta( $post->ID, META_KEY, true ) );
	$title = html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' );

	return resolve(
		array_merge(
			array(
				'title' => $title,
				'date'  => get_the_date( 'j F Y', $post ),
			),
			$saved
		)
	);
}

function poster_url( $post, $format, $type, $download = false ) {
	$post = get_post( $post );
	$args = array( 'v' => Store::signature( design_for( $post ) ) );

	if ( $download ) {
		$args['download'] = 1;
	}

	return add_query_arg( $args, rest_url( "chhaap/v1/posters/{$post->ID}/{$format}.{$type}" ) );
}

function register_design_meta() {
	$text = array(
		'type'    => 'string',
		'default' => '',
	);

	foreach ( post_types() as $post_type ) {
		register_post_meta(
			$post_type,
			META_KEY,
			array(
				'type'              => 'object',
				'single'            => true,
				'default'           => array(),
				'auth_callback'     => function ( $allowed, $key, $post_id ) {
					return current_user_can( 'edit_post', $post_id );
				},
				'sanitize_callback' => __NAMESPACE__ . '\sanitize_design',
				'show_in_rest'      => array(
					'schema' => array(
						'type'                 => 'object',
						'additionalProperties' => false,
						'properties'           => array(
							'title'  => $text,
							'motif'  => $text,
							'paper'  => $text,
							'layout' => $text,
							'seed'   => array(
								'type'    => 'integer',
								'default' => 0,
							),
						),
					),
				),
			)
		);
	}
}
add_action( 'init', __NAMESPACE__ . '\register_design_meta' );

function sanitize_design( $design ) {
	$design = (array) $design;
	$clean  = array(
		'title' => mb_substr( sanitize_text_field( $design['title'] ?? '' ), 0, 90 ),
		'seed'  => absint( $design['seed'] ?? 0 ),
	);

	foreach ( array( 'motif', 'paper', 'layout' ) as $part ) {
		$value          = $design[ $part ] ?? '';
		$clean[ $part ] = isset( config( $part . 's' )[ $value ] ) ? $value : '';
	}

	return $clean;
}
