=== HB Image Upload Manager ===
Contributors: 342-1
Donate link: https://github.com/sponsors/mathewcallaghan
Tags: images, media, upload, resize, optimisation
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Cap raw uploaded images on the server before sub-size generation and configure WordPress big_image_size_threshold natively from Settings > Media.

== Description ==

HB Image Upload Manager prevents multi-megapixel camera uploads from bloating server disk storage while remaining 100% compatible with WordPress Core media metadata and `wp_get_original_image_path()`.
Developed and maintained by [human built](https://humanbuilt.com).

* **Max Original Image Size**: Down scales oversized uploaded images in place during `wp_handle_upload` before WordPress generates sub-sizes, while safely bypassing small images and animated GIF, WebP, and AVIF files.
* **Web Display Limit**: Exposes native controls for WordPress Core's `big_image_size_threshold` filter (`3840px`, `2560px`, `1920px`, Disabled, or Custom px).
* **Multisite Compatible**: Settings appear per site under **Settings > Media** and clean up automatically across all subsites on plugin deletion.

== Installation ==

1. Upload the `hb-image-upload-manager` directory to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Configure your upload limits under **Settings > Media**.

== Frequently Asked Questions ==

= How does this work on WordPress Multisite? =

Settings are registered per site under **Settings > Media**, allowing each site in a network to manage its own master cap and scaling threshold. Uninstalling the plugin removes options from every subsite.

= Are animated images modified? =

No. Animated GIF, WebP, and AVIF uploads are detected via lightweight header inspection and left untouched.

== Screenshots ==
1. The HB Image Upload Manager settings panel under Settings > Media showing preset options and custom pixel controls.

== Changelog ==

= 1.0.0 =
* Initial release.

== Upgrade Notice ==
= 1.0.0 = 
Initial release of HB Image Upload Manager.
