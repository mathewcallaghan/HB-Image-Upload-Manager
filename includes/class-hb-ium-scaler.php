<?php
/**
 * Image scaling and threshold engine for HB Image Upload Manager.
 *
 * Caps oversized master uploads on disk and filters big_image_size_threshold.
 *
 * @package HB_Image_Upload_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles upload downscaling and Core scaling threshold integration.
 */
class HB_IUM_Scaler {

	/**
	 * Singleton instance.
	 *
	 * @var HB_IUM_Scaler|null
	 */
	private static $instance = null;

	/**
	 * Returns the singleton instance.
	 *
	 * @return HB_IUM_Scaler
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Pre-resize image metadata and rotation state stashed by normalized file path.
	 *
	 * @var array<string, array{meta: array<string, mixed>, rotated: bool}>
	 */
	private $stashed_meta = array();

	/**
	 * Constructor. Registers Core upload and scaling hooks.
	 */
	private function __construct() {
		add_filter( 'big_image_size_threshold', array( $this, 'filter_big_image_size_threshold' ), 10, 0 );
		add_filter( 'wp_client_side_media_processing_enabled', array( $this, 'filter_client_side_media_processing' ), 10, 1 );
		add_filter( 'wp_handle_upload', array( $this, 'maybe_cap_uploaded_image' ), 10, 1 );
		add_filter( 'wp_read_image_metadata', array( $this, 'restore_stashed_image_metadata' ), 10, 2 );
	}

	/**
	 * Disables WordPress client-side media processing when Server Master Cap is active.
	 *
	 * @param bool $enabled Whether client-side media processing is enabled.
	 * @return bool
	 */
	public function filter_client_side_media_processing( $enabled ) {
		return $this->get_master_cap_px() > 0 ? false : $enabled;
	}

	/**
	 * Filters WordPress Core big_image_size_threshold based on saved settings.
	 *
	 * @return int|false Maximum pixel dimension for -scaled images, or false if disabled.
	 */
	public function filter_big_image_size_threshold() {
		$mode = (string) get_option( 'hb_ium_threshold_size', '2560' );

		if ( 'false' === $mode ) {
			return false;
		}

		if ( 'custom' === $mode ) {
			$custom = absint( get_option( 'hb_ium_threshold_custom_px', 2560 ) );
			return $custom > 0 ? max( 100, $custom ) : 2560;
		}

		if ( in_array( $mode, array( '3840', '2560', '1920' ), true ) ) {
			return (int) $mode;
		}

		return 2560;
	}

	/**
	 * Returns the configured Server Master Cap in pixels, or 0 when disabled.
	 *
	 * @return int
	 */
	private function get_master_cap_px() {
		$mode = (string) get_option( 'hb_ium_master_size', '0' );

		if ( '0' === $mode ) {
			return 0;
		}

		if ( 'custom' === $mode ) {
			$custom = absint( get_option( 'hb_ium_master_custom_px', 3840 ) );
			return $custom > 0 ? max( 100, $custom ) : 3840;
		}

		if ( in_array( $mode, array( '3840', '2560', '1920' ), true ) ) {
			return (int) $mode;
		}

		return 0;
	}

	/**
	 * Downscales oversized uploaded images in place before sub-size generation.
	 *
	 * @param array<string, mixed> $upload Upload data array from _wp_handle_upload().
	 * @return array<string, mixed>
	 */
	public function maybe_cap_uploaded_image( $upload ) {
		if ( ! is_array( $upload ) || ! empty( $upload['error'] ) || empty( $upload['file'] ) || empty( $upload['type'] ) ) {
			return $upload;
		}

		$file = $upload['file'];
		if ( ! file_exists( $file ) || ! is_readable( $file ) ) {
			return $upload;
		}

		$cap_px = $this->get_master_cap_px();
		if ( $cap_px <= 0 ) {
			return $upload;
		}

		$allowed_mimes = array(
			'image/jpeg',
			'image/png',
			'image/webp',
			'image/avif',
			'image/gif',
		);

		if ( ! in_array( $upload['type'], $allowed_mimes, true ) ) {
			return $upload;
		}

		$size = wp_getimagesize( $file );
		if ( ! is_array( $size ) || empty( $size[0] ) || empty( $size[1] ) ) {
			return $upload;
		}

		if ( max( (int) $size[0], (int) $size[1] ) <= $cap_px ) {
			return $upload;
		}

		if ( 'image/gif' === $upload['type'] && $this->is_animated_gif( $file ) ) {
			return $upload;
		}

		if ( 'image/webp' === $upload['type'] && $this->is_animated_webp( $file ) ) {
			return $upload;
		}

		if ( 'image/avif' === $upload['type'] && $this->is_animated_avif( $file ) ) {
			return $upload;
		}

		clearstatcache( true, $file );
		$orig_size = filesize( $file );
		$orig_size = ( false !== $orig_size && $orig_size > 0 ) ? $orig_size : 0;

		wp_raise_memory_limit( 'image' );

		if ( ! function_exists( 'wp_read_image_metadata' ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}

		$pre_meta = function_exists( 'wp_read_image_metadata' ) ? wp_read_image_metadata( $file ) : false;

		$quality_cb = static function ( $quality ) {
			return max( 90, (int) $quality );
		};

		add_filter( 'wp_editor_set_quality', $quality_cb, PHP_INT_MAX );
		add_filter( 'jpeg_quality', $quality_cb, PHP_INT_MAX );
		try {
			$editor = wp_get_image_editor( $file, array( 'mime_type' => $upload['type'] ) );
			if ( is_wp_error( $editor ) || ! $editor->supports_mime_type( $upload['type'] ) ) {
				return $upload;
			}

			$rotated = $editor->maybe_exif_rotate();
			if ( is_wp_error( $rotated ) ) {
				return $upload;
			}

			add_filter( 'image_strip_meta', '__return_false', PHP_INT_MAX );
			try {
				$resized = $editor->resize( $cap_px, $cap_px, false );
			} finally {
				remove_filter( 'image_strip_meta', '__return_false', PHP_INT_MAX );
			}

			if ( is_wp_error( $resized ) ) {
				return $upload;
			}

			$dir      = dirname( $file );
			$tmp_name = wp_unique_filename( $dir, 'hb-ium-tmp-' . strtolower( wp_basename( $file ) ) );
			$tmp_path = trailingslashit( $dir ) . $tmp_name;

			add_filter( 'image_editor_output_format', '__return_empty_array', PHP_INT_MAX );
			try {
				$saved = $editor->save( $tmp_path, $upload['type'] );
			} finally {
				remove_filter( 'image_editor_output_format', '__return_empty_array', PHP_INT_MAX );
			}
		} finally {
			remove_filter( 'wp_editor_set_quality', $quality_cb, PHP_INT_MAX );
			remove_filter( 'jpeg_quality', $quality_cb, PHP_INT_MAX );
		}

		if ( is_wp_error( $saved ) || empty( $saved['path'] ) || ! file_exists( $saved['path'] ) ) {
			if ( file_exists( $tmp_path ) ) {
				wp_delete_file( $tmp_path );
			}
			return $upload;
		}

		$saved_path = $saved['path'];
		clearstatcache( true, $saved_path );
		$saved_size = filesize( $saved_path );

		if ( false === $saved_size || $saved_size <= 0 ) {
			wp_delete_file( $saved_path );
			if ( $saved_path !== $tmp_path && file_exists( $tmp_path ) ) {
				wp_delete_file( $tmp_path );
			}
			return $upload;
		}

		// If forcing >= 90 quality bloated a lossy upload, retry once at Core's format default.
		$lossy_mimes = array( 'image/jpeg', 'image/webp', 'image/avif' );
		if ( $orig_size > 0 && $saved_size >= $orig_size && in_array( $upload['type'], $lossy_mimes, true ) ) {
			if ( ! is_wp_error( $editor->set_quality() ) ) {
				$fallback_tmp_name = wp_unique_filename( $dir, 'hb-ium-tmp-q-' . strtolower( wp_basename( $file ) ) );
				$fallback_tmp_path = trailingslashit( $dir ) . $fallback_tmp_name;

				add_filter( 'image_editor_output_format', '__return_empty_array', PHP_INT_MAX );
				try {
					$fallback_saved = $editor->save( $fallback_tmp_path, $upload['type'] );
				} finally {
					remove_filter( 'image_editor_output_format', '__return_empty_array', PHP_INT_MAX );
				}

				$fallback_path = ( ! is_wp_error( $fallback_saved ) && ! empty( $fallback_saved['path'] ) )
					? $fallback_saved['path']
					: '';
				$fallback_size = false;

				if ( '' !== $fallback_path && file_exists( $fallback_path ) ) {
					clearstatcache( true, $fallback_path );
					$fallback_size = filesize( $fallback_path );
				}

				if ( false !== $fallback_size && $fallback_size > 0 && $fallback_size < $saved_size ) {
					wp_delete_file( $saved_path );
					if ( $saved_path !== $tmp_path && file_exists( $tmp_path ) ) {
						wp_delete_file( $tmp_path );
					}

					$saved_path = $fallback_path;
					$tmp_path   = $fallback_tmp_path;
				} else {
					if ( '' !== $fallback_path && file_exists( $fallback_path ) ) {
						wp_delete_file( $fallback_path );
					}
					if ( $fallback_path !== $fallback_tmp_path && file_exists( $fallback_tmp_path ) ) {
						wp_delete_file( $fallback_tmp_path );
					}
				}
			}
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Atomic in-place replacement of the uploaded master file in the same directory.
		$moved = rename( $saved_path, $file );
		if ( ! $moved ) {
			wp_delete_file( $saved_path );
			if ( $saved_path !== $tmp_path && file_exists( $tmp_path ) ) {
				wp_delete_file( $tmp_path );
			}
			return $upload;
		}

		if ( $saved_path !== $tmp_path && file_exists( $tmp_path ) ) {
			wp_delete_file( $tmp_path );
		}

		clearstatcache( true, $file );

		$was_rotated = ( true === $rotated );
		if ( is_array( $pre_meta ) ) {
			if ( $was_rotated && ! empty( $pre_meta['orientation'] ) && (int) $pre_meta['orientation'] > 1 ) {
				$pre_meta['orientation'] = '1';
			}

			$this->stashed_meta[ wp_normalize_path( $file ) ] = array(
				'meta'    => $pre_meta,
				'rotated' => $was_rotated,
			);
		} elseif ( $was_rotated ) {
			$this->stashed_meta[ wp_normalize_path( $file ) ] = array(
				'meta'    => array(),
				'rotated' => true,
			);
		}

		return $upload;
	}

	/**
	 * Restores stashed EXIF/IPTC metadata when Core reads attachment metadata after capping.
	 *
	 * @param array<string, mixed>|false $meta Extracted image metadata.
	 * @param string                     $file Path to the image file.
	 * @return array<string, mixed>|false
	 */
	public function restore_stashed_image_metadata( $meta, $file ) {
		if ( ! is_string( $file ) || '' === $file ) {
			return $meta;
		}

		$key = wp_normalize_path( $file );
		if ( ! isset( $this->stashed_meta[ $key ] ) ) {
			return $meta;
		}

		$entry   = $this->stashed_meta[ $key ];
		$stashed = isset( $entry['meta'] ) && is_array( $entry['meta'] ) ? $entry['meta'] : array();
		$rotated = ! empty( $entry['rotated'] );

		if ( ! is_array( $meta ) ) {
			if ( empty( $stashed ) ) {
				return $meta;
			}

			if ( $rotated ) {
				$stashed['orientation'] = '1';
			}

			return $stashed;
		}

		foreach ( $stashed as $field => $value ) {
			$is_empty_target = ! isset( $meta[ $field ] )
				|| '' === $meta[ $field ]
				|| '0' === $meta[ $field ]
				|| 0 === $meta[ $field ]
				|| array() === $meta[ $field ];

			$has_stashed_value = '' !== $value
				&& '0' !== $value
				&& 0 !== $value
				&& array() !== $value;

			if ( $is_empty_target && $has_stashed_value ) {
				$meta[ $field ] = $value;
			}
		}

		if ( $rotated ) {
			$meta['orientation'] = '1';
		}

		return $meta;
	}

	/**
	 * Checks whether a GIF file contains multiple animated frames.
	 *
	 * Streams in 64 KB chunks to avoid loading large files into memory.
	 *
	 * @param string $file Absolute path to the GIF file.
	 * @return bool
	 */
	private function is_animated_gif( $file ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming partial binary header checks without loading full files into memory.
		$handle = fopen( $file, 'rb' );
		if ( false === $handle ) {
			return true;
		}

		$frames = 0;
		$tail   = '';
		$marker = "\x21\xF9\x04";

		try {
			while ( ! feof( $handle ) && $frames < 2 ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Bounded 64 KB streaming read.
				$chunk = fread( $handle, 65536 );
				if ( false === $chunk || '' === $chunk ) {
					break;
				}

				$buffer = $tail . $chunk;
				$len    = strlen( $buffer );
				$offset = 0;

				while ( $frames < 2 ) {
					$pos = strpos( $buffer, $marker, $offset );
					if ( false === $pos ) {
						break;
					}

					if ( $pos + 8 > $len ) {
						break;
					}

					if ( "\x00" === $buffer[ $pos + 7 ] ) {
						++$frames;
					}

					$offset = $pos + 8;
				}

				$tail_start = max( $offset, $len - 10 );
				$tail       = substr( $buffer, $tail_start );
			}
		} finally {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing read-only stream handle.
			fclose( $handle );
		}

		return $frames >= 2;
	}

	/**
	 * Checks whether a WebP file has the VP8X animation flag (bit 0x02) set.
	 *
	 * @param string $file Absolute path to the WebP file.
	 * @return bool
	 */
	private function is_animated_webp( $file ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Reading 24-byte RIFF/VP8X header only.
		$handle = fopen( $file, 'rb' );
		if ( false === $handle ) {
			return true;
		}

		try {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Bounded 24-byte header read.
			$bytes = fread( $handle, 24 );
		} finally {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing read-only header handle.
			fclose( $handle );
		}

		if ( false === $bytes || strlen( $bytes ) < 21 ) {
			return false;
		}

		if ( 'RIFF' !== substr( $bytes, 0, 4 ) || 'WEBP' !== substr( $bytes, 8, 4 ) ) {
			return false;
		}

		if ( 'VP8X' !== substr( $bytes, 12, 4 ) ) {
			return false;
		}

		return 0 !== ( ord( $bytes[20] ) & 0x02 );
	}

	/**
	 * Checks whether an AVIF file declares the animated sequence (avis) brand.
	 *
	 * @param string $file Absolute path to the AVIF file.
	 * @return bool
	 */
	private function is_animated_avif( $file ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Reading 128-byte ISO BMFF ftyp box header only.
		$handle = fopen( $file, 'rb' );
		if ( false === $handle ) {
			return true;
		}

		try {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Bounded 128-byte header read.
			$bytes = fread( $handle, 128 );
		} finally {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing read-only header handle.
			fclose( $handle );
		}

		if ( false === $bytes || strlen( $bytes ) < 16 || 'ftyp' !== substr( $bytes, 4, 4 ) ) {
			return false;
		}

		if ( 'avis' === substr( $bytes, 8, 4 ) ) {
			return true;
		}

		$unpacked = unpack( 'Nsize', substr( $bytes, 0, 4 ) );
		$box_size = isset( $unpacked['size'] ) ? (int) $unpacked['size'] : 0;
		$ftyp_end = min( strlen( $bytes ), max( 16, $box_size ) );

		for ( $offset = 16; $offset + 4 <= $ftyp_end; $offset += 4 ) {
			if ( 'avis' === substr( $bytes, $offset, 4 ) ) {
				return true;
			}
		}

		return false;
	}
}
