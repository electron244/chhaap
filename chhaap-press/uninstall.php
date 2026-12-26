<?php

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_post_meta_by_key( 'chhaap_design' );

$uploads = wp_upload_dir( null, false );
$folder  = trailingslashit( $uploads['basedir'] ) . 'chhaap/';

if ( is_dir( $folder ) ) {
	array_map( 'wp_delete_file', glob( $folder . '*' ) );
	rmdir( $folder );
}
