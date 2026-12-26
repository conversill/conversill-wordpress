<?php
/**
 * Plugin Name:       Conversill Comments
 * Plugin URI:        https://conversill.com/for/wordpress
 * Description:       Lightweight (<10 KB), zero-cookie, EU-native comments powered by Conversill. Replaces native WordPress comments cleanly for Classic and Block (FSE) themes.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Conversill
 * Author URI:        https://conversill.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       conversill-comments
 *
 * @package Conversill_Comments
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CONVERSILL_VERSION', '0.1.0' );
define( 'CONVERSILL_PLUGIN_FILE', __FILE__ );
define( 'CONVERSILL_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CONVERSILL_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once CONVERSILL_PLUGIN_DIR . 'includes/class-settings.php';
require_once CONVERSILL_PLUGIN_DIR . 'includes/class-native-comments.php';
require_once CONVERSILL_PLUGIN_DIR . 'includes/class-embed.php';

/**
 * Initialize Conversill Comments plugin components.
 */
function conversill_comments_init() {
	Conversill_Settings::init();
	Conversill_Native_Comments::init();
	Conversill_Embed::init();
}
add_action( 'plugins_loaded', 'conversill_comments_init' );

/**
 * Add a quick Settings link on the Plugins screen.
 *
 * @param array $links Existing plugin action links.
 * @return array Modified plugin action links.
 */
function conversill_comments_action_links( $links ) {
	$settings_url  = admin_url( 'options-general.php?page=' . Conversill_Settings::PAGE_SLUG );
	$settings_link = '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'conversill-comments' ) . '</a>';
	array_unshift( $links, $settings_link );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( CONVERSILL_PLUGIN_FILE ), 'conversill_comments_action_links' );
