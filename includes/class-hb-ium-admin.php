<?php
/**
 * Admin Settings UI for HB Image Upload Manager.
 *
 * Registers options and renders controls under Settings > Media.
 *
 * @package HB_Image_Upload_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles Settings > Media registration, sanitization, and UI rendering.
 */
class HB_IUM_Admin {

	/**
	 * Singleton instance.
	 *
	 * @var HB_IUM_Admin|null
	 */
	private static $instance = null;

	/**
	 * Returns the singleton instance.
	 *
	 * @return HB_IUM_Admin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor. Registers admin hooks.
	 */
	private function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
	}

	/**
	 * Registers plugin settings, section, and fields on the Media settings page.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'media',
			'hb_ium_master_size',
			array(
				'type'              => 'string',
				'default'           => '0',
				'show_in_rest'      => false,
				'sanitize_callback' => array( $this, 'sanitize_master_size' ),
			)
		);

		register_setting(
			'media',
			'hb_ium_master_custom_px',
			array(
				'type'              => 'integer',
				'default'           => 3840,
				'show_in_rest'      => false,
				'sanitize_callback' => array( $this, 'sanitize_master_custom_px' ),
			)
		);

		register_setting(
			'media',
			'hb_ium_threshold_size',
			array(
				'type'              => 'string',
				'default'           => '2560',
				'show_in_rest'      => false,
				'sanitize_callback' => array( $this, 'sanitize_threshold_size' ),
			)
		);

		register_setting(
			'media',
			'hb_ium_threshold_custom_px',
			array(
				'type'              => 'integer',
				'default'           => 2560,
				'show_in_rest'      => false,
				'sanitize_callback' => array( $this, 'sanitize_threshold_custom_px' ),
			)
		);

		add_settings_section(
			'hb_ium_settings_section',
			__( 'Large Image Uploads', 'hb-image-upload-manager' ),
			array( $this, 'render_section_description' ),
			'media'
		);

		add_settings_field(
			'hb_ium_master_size',
			__( 'Max Original Image Size', 'hb-image-upload-manager' ),
			array( $this, 'render_master_size_field' ),
			'media',
			'hb_ium_settings_section',
			array(
				'label_for' => 'hb_ium_master_size',
			)
		);

		add_settings_field(
			'hb_ium_threshold_size',
			__( 'Web Display Limit', 'hb-image-upload-manager' ),
			array( $this, 'render_threshold_size_field' ),
			'media',
			'hb_ium_settings_section',
			array(
				'label_for' => 'hb_ium_threshold_size',
			)
		);
	}

	/**
	 * Sanitizes the Server Master Cap mode option.
	 *
	 * @param mixed $value Submitted option value.
	 * @return string
	 */
	public function sanitize_master_size( $value ) {
		$allowed = array( '3840', '2560', '1920', '0', 'custom' );
		$value   = is_scalar( $value ) ? (string) $value : '0';

		return in_array( $value, $allowed, true ) ? $value : '0';
	}

	/**
	 * Sanitizes the custom Server Master Cap pixel dimension.
	 *
	 * @param mixed $value Submitted option value.
	 * @return int
	 */
	public function sanitize_master_custom_px( $value ) {
		return $this->sanitize_custom_px( $value, 3840 );
	}

	/**
	 * Sanitizes the Frontend Scaled Threshold mode option.
	 *
	 * @param mixed $value Submitted option value.
	 * @return string
	 */
	public function sanitize_threshold_size( $value ) {
		$allowed = array( '3840', '2560', '1920', 'false', 'custom' );
		$value   = is_scalar( $value ) ? (string) $value : '2560';

		return in_array( $value, $allowed, true ) ? $value : '2560';
	}

	/**
	 * Sanitizes the custom Frontend Scaled Threshold pixel dimension.
	 *
	 * @param mixed $value Submitted option value.
	 * @return int
	 */
	public function sanitize_threshold_custom_px( $value ) {
		return $this->sanitize_custom_px( $value, 2560 );
	}

	/**
	 * Sanitizes a custom pixel input, falling back to a safe default when empty or non-positive.
	 *
	 * @param mixed $value      Submitted option value.
	 * @param int   $default_px Fallback pixel dimension.
	 * @return int
	 */
	private function sanitize_custom_px( $value, $default_px ) {
		if ( ! is_numeric( $value ) || (int) $value <= 0 ) {
			return $default_px;
		}

		return max( 100, absint( $value ) );
	}

	/**
	 * Renders the section intro description.
	 *
	 * @return void
	 */
	public function render_section_description() {
		printf(
			'<p>%s</p>',
			esc_html__( 'Set the maximum original image dimensions stored on your server and the display size limit for web pages.', 'hb-image-upload-manager' )
		);
	}

	/**
	 * Renders the Server Master Cap field.
	 *
	 * @return void
	 */
	public function render_master_size_field() {
		$current   = $this->sanitize_master_size( get_option( 'hb_ium_master_size', '0' ) );
		$custom_px = $this->sanitize_master_custom_px( get_option( 'hb_ium_master_custom_px', 3840 ) );
		$options   = array(
			'0'      => __( 'Keep Original Intact (Default)', 'hb-image-upload-manager' ),
			'3840'   => __( '3840px (4K Ultra HD) — Recommended', 'hb-image-upload-manager' ),
			'2560'   => __( '2560px (Quad HD)', 'hb-image-upload-manager' ),
			'1920'   => __( '1920px (Full HD)', 'hb-image-upload-manager' ),
			'custom' => __( 'Custom Dimensions (px)', 'hb-image-upload-manager' ),
		);

		$this->render_select_with_custom(
			'hb_ium_master_size',
			'hb_ium_master_custom_px',
			'hb-ium-master-custom-wrap',
			$current,
			$custom_px,
			$options,
			__( 'Custom Max Original Image Size in pixels', 'hb-image-upload-manager' ),
			__( 'Photos larger than this width or height are automatically downscaled on upload to save server disk space.', 'hb-image-upload-manager' )
		);
	}

	/**
	 * Renders the Frontend Scaled Threshold field.
	 *
	 * @return void
	 */
	public function render_threshold_size_field() {
		$current   = $this->sanitize_threshold_size( get_option( 'hb_ium_threshold_size', '2560' ) );
		$custom_px = $this->sanitize_threshold_custom_px( get_option( 'hb_ium_threshold_custom_px', 2560 ) );
		$options   = array(
			'2560'   => __( '2560px (Quad HD) — WordPress Default', 'hb-image-upload-manager' ),
			'3840'   => __( '3840px (4K Ultra HD)', 'hb-image-upload-manager' ),
			'1920'   => __( '1920px (Full HD)', 'hb-image-upload-manager' ),
			'false'  => __( 'Disabled (No scaled copy)', 'hb-image-upload-manager' ),
			'custom' => __( 'Custom Dimensions (px)', 'hb-image-upload-manager' ),
		);

		$this->render_select_with_custom(
			'hb_ium_threshold_size',
			'hb_ium_threshold_custom_px',
			'hb-ium-threshold-custom-wrap',
			$current,
			$custom_px,
			$options,
			__( 'Custom Web Display Limit in pixels', 'hb-image-upload-manager' ),
			__( 'Sets the maximum width or height for the scaled copy WordPress creates for your Media Library and web pages.', 'hb-image-upload-manager' )
		);

		printf(
			'<p class="description">%s</p>',
			esc_html__( 'Note: If Max Original Image Size is smaller than or equal to Web Display Limit, WordPress skips creating a separate scaled copy.', 'hb-image-upload-manager' )
		);
	}

	/**
	 * Renders a preset dropdown paired with an inline custom pixel input.
	 *
	 * @param string                $select_id    Select field ID and name.
	 * @param string                $custom_id    Custom number field ID and name.
	 * @param string                $wrap_id      Wrapper span ID for visibility toggling.
	 * @param string                $current      Saved select option value.
	 * @param int                   $custom_px    Saved custom pixel value.
	 * @param array<string, string> $options      Preset option value/label pairs.
	 * @param string                $custom_label Screen-reader label for the custom input.
	 * @param string                $description  Field helper text.
	 * @return void
	 */
	private function render_select_with_custom( $select_id, $custom_id, $wrap_id, $current, $custom_px, $options, $custom_label, $description ) {
		$wrap_style = ( 'custom' === $current )
			? 'display: inline-block; margin-inline-start: 8px;'
			: 'display: none; margin-inline-start: 8px;';
		?>
		<select id="<?php echo esc_attr( $select_id ); ?>" name="<?php echo esc_attr( $select_id ); ?>">
			<?php foreach ( $options as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, (string) $value ); ?>>
					<?php echo esc_html( $label ); ?>
				</option>
			<?php endforeach; ?>
		</select>

		<span id="<?php echo esc_attr( $wrap_id ); ?>" style="<?php echo esc_attr( $wrap_style ); ?>">
			<label for="<?php echo esc_attr( $custom_id ); ?>" class="screen-reader-text">
				<?php echo esc_html( $custom_label ); ?>
			</label>
			<input
				type="number"
				id="<?php echo esc_attr( $custom_id ); ?>"
				name="<?php echo esc_attr( $custom_id ); ?>"
				value="<?php echo esc_attr( (string) $custom_px ); ?>"
				min="100"
				step="1"
				class="small-text"
				<?php echo ( 'custom' !== $current ) ? 'readonly="readonly"' : 'required="required"'; ?>
			/>
			<span><?php echo esc_html_x( 'px', 'pixels unit', 'hb-image-upload-manager' ); ?></span>
		</span>

		<p class="description"><?php echo esc_html( $description ); ?></p>
		<?php
	}

	/**
	 * Enqueues inline toggle script strictly on Settings > Media.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_admin_scripts( $hook_suffix ) {
		if ( 'options-media.php' !== $hook_suffix ) {
			return;
		}

		wp_register_script( 'hb-ium-admin', false, array(), HB_IUM_VERSION, true );
		wp_enqueue_script( 'hb-ium-admin' );

		$inline_js = <<<'JS'
( function () {
	var pairs = [
		[ 'hb_ium_master_size', 'hb_ium_master_custom_px', 'hb-ium-master-custom-wrap' ],
		[ 'hb_ium_threshold_size', 'hb_ium_threshold_custom_px', 'hb-ium-threshold-custom-wrap' ]
	];

	pairs.forEach( function ( pair ) {
		var select = document.getElementById( pair[0] );
		var input  = document.getElementById( pair[1] );
		var wrap   = document.getElementById( pair[2] );

		if ( ! select || ! input || ! wrap ) {
			return;
		}

		var syncVisibility = function () {
			var isCustom = ( 'custom' === select.value );

			if ( ! isCustom && ( '' === input.value.trim() || ! input.checkValidity() ) ) {
				input.value = input.defaultValue;
			}

			wrap.style.display = isCustom ? 'inline-block' : 'none';
			input.required     = isCustom;
			input.readOnly     = ! isCustom;
		};

		select.addEventListener( 'change', syncVisibility );
		syncVisibility();
	} );
}() );
JS;

		wp_add_inline_script( 'hb-ium-admin', $inline_js );
	}
}
