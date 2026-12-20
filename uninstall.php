<?php
/**
 * Uninstall handler for HB Image Upload Manager.
 *
 * Removes plugin options across single-site and Multisite installations.
 *
 * @package HB_Image_Upload_Manager
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$hb_ium_option_keys = array(
	'hb_ium_master_size',
	'hb_ium_master_custom_px',
	'hb_ium_threshold_size',
	'hb_ium_threshold_custom_px',
);

if ( is_multisite() ) {
	$hb_ium_batch_size = 100;
	$hb_ium_offset     = 0;

	while ( true ) {
		$hb_ium_sites = get_sites(
			array(
				'fields'  => 'ids',
				'number'  => $hb_ium_batch_size,
				'offset'  => $hb_ium_offset,
				'orderby' => 'id',
				'order'   => 'ASC',
			)
		);

		if ( empty( $hb_ium_sites ) ) {
			break;
		}

		foreach ( $hb_ium_sites as $hb_ium_site_id ) {
			switch_to_blog( (int) $hb_ium_site_id );
			try {
				foreach ( $hb_ium_option_keys as $hb_ium_key ) {
					delete_option( $hb_ium_key );
				}
			} finally {
				restore_current_blog();
			}
		}

		if ( count( $hb_ium_sites ) < $hb_ium_batch_size ) {
			break;
		}

		$hb_ium_offset += $hb_ium_batch_size;
	}
} else {
	foreach ( $hb_ium_option_keys as $hb_ium_key ) {
		delete_option( $hb_ium_key );
	}
}
