# HB Image Upload Manager

> **Downscale oversized photo uploads on your server to save disk space, with simple size controls built right into Settings > Media.**

---

## Overview

Modern smartphone and camera photos are routinely 12 MB to 25 MB each, with resolutions reaching 7000×5000 pixels or higher. When uploaded directly to WordPress, these massive original files stay on your web server forever—rapidly consuming disk space and inflating backup sizes.

**HB Image Upload Manager** fixes this at the source. It automatically downscales raw camera uploads in place on your server during upload, while preserving image quality, EXIF metadata, and full compatibility with WordPress sub-sizes.

---

## Screenshots

![Settings Panel](assets/screenshot-1.png)
*The Image Upload Manager settings panel integrated natively into Settings > Media.*

---

## Key Features

- ⚙️ **Native Integration**: Adds clean, human-friendly controls directly to `Settings > Media` (`options-media.php`).
- 💾 **Server Storage Cap**: Downscales massive raw original photos on disk (e.g., to 4K / 3840px) before sub-sizes are created.
- 🖼️ **Web Display Threshold**: Controls WordPress Core's frontend scaling threshold (`big_image_size_threshold`) natively.
- 🚀 **High Quality Re-Encoding**: Uses high quality (90) during master downscaling to avoid double-compression artifacts on derivative thumbnails.
- 📱 **Mobile & Modern Format Ready**: Smart streaming header inspection bypasses animated GIFs, WebPs, and AVIFs.
- 🛡️ **Atomic & Safe File Saving**: Uses atomic temporary-file replacement to handle uppercase extensions (`.JPG`) safely across all filesystems.
- 📸 **EXIF Metadata Preservation**: Retains camera, ISO, shutter speed, copyright, and orientation data in your Media Library database.
- 🌐 **Multisite Support**: Fully compatible with both Single-Site and Multisite subsite media settings screens.

---

## Settings Overview

Navigate to **Settings > Media** in your WordPress admin dashboard to configure two options:

### 1. Maximum Original Image Size (Server Storage)
Controls the maximum width or height of full-resolution original image files saved on your web server:
- **Keep Original Intact** *(Default)* — Retains full camera resolution without downscaling on disk.
- **3840px (4K Ultra HD)** *(Recommended)* — Keeps crisp 4K quality while stopping 25MB camera bloat.
- **2560px (Quad HD)**
- **1920px (Full HD)**
- **Custom Dimensions (px)** — Specify any custom pixel limit (e.g. 3000px).

### 2. Web & Media Library Display Limit
Controls the threshold at which WordPress automatically creates a scaled copy (`-scaled`) for use in your Media Library and web pages:
- **2560px (Quad HD)** *(WordPress Default)*
- **3840px (4K Ultra HD)**
- **1920px (Full HD)**
- **Disabled** — Prevents creation of scaled display duplicates.
- **Custom Dimensions (px)**

---

## Installation

### Manual Installation via GitHub Release
1. Download the latest `hb-image-upload-manager.zip` from the Releases page.
2. Log into your WordPress Admin Dashboard.
3. Go to **Plugins > Add New > Upload Plugin**.
4. Select the downloaded ZIP file and click **Install Now**.
5. Click **Activate Plugin**.
6. Configure your options under **Settings > Media**.

---

## Requirements

- **WordPress**: 6.0 or higher (Tested up to 6.7)
- **PHP**: 7.4 or higher
- **Extensions**: GD Library or Imagick

---

## License

This plugin is open-source software licensed under the GNU General Public License v2.0 (or later).
