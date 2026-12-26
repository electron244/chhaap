<?php
/**
 * Plugin Name:       Chhaap Press
 * Description:       Reads each post title and prints a two-ink poster for it, in every size social media asks for.
 * Version:           1.0.0
 * Requires at least: 6.7
 * Requires PHP:      8.0
 * Author:            Zala Sidharth Sinh
 * Author URI:        https://github.com/electron244
 * License:           GPL-2.0-or-later
 * Text Domain:       chhaap-press
 */

namespace Chhaap;

defined( 'ABSPATH' ) || exit;

define( 'CHHAAP_VERSION', '1.0.0' );
define( 'CHHAAP_DIR', plugin_dir_path( __FILE__ ) );
define( 'CHHAAP_URL', plugin_dir_url( __FILE__ ) );

foreach ( array( 'dice', 'plate', 'typeface', 'typesetter', 'motifs', 'poster', 'svg', 'png', 'store' ) as $class ) {
	require CHHAAP_DIR . "includes/class-{$class}.php";
}

require CHHAAP_DIR . 'includes/design.php';
require CHHAAP_DIR . 'includes/rest.php';
require CHHAAP_DIR . 'includes/blocks.php';
require CHHAAP_DIR . 'includes/social.php';

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require CHHAAP_DIR . 'includes/class-command.php';
	\WP_CLI::add_command( 'chhaap', Command::class );
}
