<?php
/**
 * Uninstall handler for WP Image Upload Manager.
 *
 * Removes plugin options across single-site and Multisite installations.
 *
 * @package WP_Image_Upload_Manager
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$wp_ium_option_keys = array(
	'wp_ium_master_size',
	'wp_ium_master_custom_px',
	'wp_ium_threshold_size',
	'wp_ium_threshold_custom_px',
);

if ( is_multisite() ) {
	$wp_ium_batch_size = 100;
	$wp_ium_offset     = 0;

	while ( true ) {
		$wp_ium_sites = get_sites(
			array(
				'fields'  => 'ids',
				'number'  => $wp_ium_batch_size,
				'offset'  => $wp_ium_offset,
				'orderby' => 'id',
				'order'   => 'ASC',
			)
		);

		if ( empty( $wp_ium_sites ) ) {
			break;
		}

		foreach ( $wp_ium_sites as $wp_ium_site_id ) {
			switch_to_blog( (int) $wp_ium_site_id );
			try {
				foreach ( $wp_ium_option_keys as $wp_ium_key ) {
					delete_option( $wp_ium_key );
				}
			} finally {
				restore_current_blog();
			}
		}

		if ( count( $wp_ium_sites ) < $wp_ium_batch_size ) {
			break;
		}

		$wp_ium_offset += $wp_ium_batch_size;
	}
} else {
	foreach ( $wp_ium_option_keys as $wp_ium_key ) {
		delete_option( $wp_ium_key );
	}
}
