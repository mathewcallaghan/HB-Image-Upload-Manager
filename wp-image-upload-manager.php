<?php
/**
 * Plugin Name:       WP Image Upload Manager
 * Description:       Automatically resizes high-resolution photo uploads on your server to save disk space, with easy controls in Settings &gt; Media to manage original photo sizes and web display limits.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Mathew Callaghan
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-image-upload-manager
 *
 * @package WP_Image_Upload_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WP_IUM_VERSION', '1.0.0' );
define( 'WP_IUM_PATH', plugin_dir_path( __FILE__ ) );
define( 'WP_IUM_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Bootstraps plugin components on plugins_loaded.
 *
 * @return void
 */
function wp_ium_init() {
	require_once WP_IUM_PATH . 'includes/class-wp-ium-scaler.php';
	WP_IUM_Scaler::get_instance();

	if ( is_admin() ) {
		require_once WP_IUM_PATH . 'includes/class-wp-ium-admin.php';
		WP_IUM_Admin::get_instance();
	}
}
add_action( 'plugins_loaded', 'wp_ium_init' );

/**
 * Adds a Settings shortcut link on the Plugins list table.
 *
 * @param array<string, string> $links Existing plugin action links.
 * @return array<string, string>
 */
function wp_ium_plugin_action_links( $links ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return $links;
	}

	$settings_link = sprintf(
		'<a href="%1$s">%2$s</a>',
		esc_url( admin_url( 'options-media.php' ) ),
		esc_html__( 'Settings', 'wp-image-upload-manager' )
	);

	array_unshift( $links, $settings_link );

	return $links;
}
add_filter( 'plugin_action_links_' . WP_IUM_BASENAME, 'wp_ium_plugin_action_links' );
