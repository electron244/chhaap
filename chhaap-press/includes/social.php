<?php

namespace Chhaap;

function print_social_tags() {
	if ( ! is_singular( post_types() ) ) {
		return;
	}

	$taken = defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' );
	if ( ! apply_filters( 'chhaap_social_tags', ! $taken ) ) {
		return;
	}

	$post = get_queried_object();
	$size = config( 'formats' )['link'];
	$tags = array(
		'og:type'         => 'article',
		'og:site_name'    => get_bloginfo( 'name' ),
		'og:title'        => get_the_title( $post ),
		'og:description'  => get_the_excerpt( $post ),
		'og:url'          => get_permalink( $post ),
		'og:image'        => poster_url( $post, 'link', 'png' ),
		'og:image:width'  => $size['width'],
		'og:image:height' => $size['height'],
		'twitter:card'    => 'summary_large_image',
	);

	foreach ( $tags as $name => $content ) {
		$attribute = str_starts_with( $name, 'og:' ) ? 'property' : 'name';
		printf( '<meta %s="%s" content="%s">' . "\n", esc_attr( $attribute ), esc_attr( $name ), esc_attr( wp_strip_all_tags( $content ) ) );
	}
}
add_action( 'wp_head', __NAMESPACE__ . '\print_social_tags' );

function print_post_colors() {
	if ( ! is_singular( post_types() ) ) {
		return;
	}

	$stock = config( 'papers' )[ design_for( get_queried_object() )['paper'] ];
	printf(
		'<style>:root{--chhaap-paper:%s;--chhaap-key:%s;--chhaap-spot:%s}</style>' . "\n",
		esc_attr( $stock['paper'] ),
		esc_attr( $stock['key'] ),
		esc_attr( $stock['spot'] )
	);
}
add_action( 'wp_head', __NAMESPACE__ . '\print_post_colors' );
