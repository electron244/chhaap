<?php

namespace Chhaap;

$post_id = (int) ( $block->context['postId'] ?? get_the_ID() );
if ( ! has_poster( $post_id ) ) {
	return;
}

$format = isset( config( 'formats' )[ $attributes['format'] ] ) ? $attributes['format'] : 'portrait';
$size   = config( 'formats' )[ $format ];
$title  = html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' );
$image  = sprintf(
	'<img src="%s" alt="%s" width="%d" height="%d" decoding="async" style="view-transition-name:%s">',
	esc_url( Store::image( $post_id, $format, 'svg' )['url'] ),
	esc_attr( $attributes['linked'] ? $title : sprintf( __( 'Poster for %s', 'chhaap-press' ), $title ) ),
	$size['width'],
	$size['height'],
	esc_attr( transition_name( $post_id ) )
);

if ( $attributes['linked'] ) {
	$image = sprintf( '<a href="%s">%s</a>', esc_url( get_permalink( $post_id ) ), $image );
}

printf( '<figure %s>%s</figure>', get_block_wrapper_attributes(), $image );
