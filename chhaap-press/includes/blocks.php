<?php

namespace Chhaap;

function register_blocks() {
	wp_register_script(
		'chhaap-editor',
		CHHAAP_URL . 'editor/editor.js',
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-core-data', 'wp-data', 'wp-editor', 'wp-element', 'wp-i18n', 'wp-plugins', 'wp-url' ),
		CHHAAP_VERSION,
		true
	);
	wp_add_inline_script( 'chhaap-editor', 'window.chhaap = ' . wp_json_encode( editor_settings() ) . ';', 'before' );

	wp_register_script_module(
		'chhaap-press-view',
		CHHAAP_URL . 'blocks/press/view.js',
		array( '@wordpress/interactivity' ),
		CHHAAP_VERSION
	);

	foreach ( array( 'poster', 'press', 'formats' ) as $block ) {
		register_block_type( CHHAAP_DIR . "blocks/{$block}" );
	}
}
add_action( 'init', __NAMESPACE__ . '\register_blocks' );

function editor_settings() {
	return array(
		'preview'   => rest_url( 'chhaap/v1/preview' ),
		'metaKey'   => META_KEY,
		'postTypes' => post_types(),
		'papers'    => config( 'papers' ),
		'motifs'    => array_map( __NAMESPACE__ . '\label_of', config( 'motifs' ) ),
		'layouts'   => config( 'layouts' ),
		'formats'   => array_map( __NAMESPACE__ . '\label_of', config( 'formats' ) ),
	);
}

function label_of( $item ) {
	return $item['label'];
}

function has_poster( $post_id ) {
	return $post_id && in_array( get_post_type( $post_id ), post_types(), true );
}

function transition_name( $post_id ) {
	static $used = array();

	if ( isset( $used[ $post_id ] ) ) {
		return 'none';
	}

	$used[ $post_id ] = true;
	return "poster-{$post_id}";
}
