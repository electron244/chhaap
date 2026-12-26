<?php

namespace Chhaap\Theme;

function setup() {
	add_editor_style( 'assets/css/theme.css' );
}
add_action( 'after_setup_theme', __NAMESPACE__ . '\setup' );

function enqueue_assets() {
	$version = wp_get_theme()->get( 'Version' );

	wp_enqueue_style( 'chhaap-theme', get_theme_file_uri( 'assets/css/theme.css' ), array(), $version );
	wp_enqueue_script_module( 'chhaap-motion', get_theme_file_uri( 'assets/js/motion.js' ), array(), $version );
}
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_assets' );

function ask_for_plugin() {
	if ( defined( 'CHHAAP_VERSION' ) || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	wp_admin_notice(
		__( 'The Chhaap theme needs the Chhaap Press plugin to print its posters. Activate it from the Plugins screen.', 'chhaap' ),
		array( 'type' => 'warning' )
	);
}
add_action( 'admin_notices', __NAMESPACE__ . '\ask_for_plugin' );
