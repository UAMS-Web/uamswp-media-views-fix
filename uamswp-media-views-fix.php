<?php

/**
 * Plugin Name:       UAMSWP Media Views CSS Fix
 * Plugin URI:        https://github.com/UAMS-Web/uamswp-media-views-fix
 * Description:       Loads the classic media modal stylesheet (media-views.css) on block editor screens, so the wp.media modal that ACF image, gallery and file fields open is styled on WordPress 7.1.
 * Version:           1.2.0
 * Requires at least: 6.8
 * Requires PHP:      8.2
 * Author:            UAMS Web Services
 * Author URI:        https://communications.uams.edu/web/
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       uamswp-media-views-fix
 * Domain Path:       /languages
 * Update URI:        false
 * Network:           true
 *
 * UAMSWP Media Views CSS Fix
 * Copyright (C) 2026 University of Arkansas for Medical Sciences
 *
 * This program is free software: you can redistribute it and/or modify it under
 * the terms of the GNU General Public License as published by the Free Software
 * Foundation, either version 3 of the License, or (at your option) any later
 * version.
 *
 * This program is distributed in the hope that it will be useful, but WITHOUT
 * ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
 * FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License along with
 * this program. If not, see <https://www.gnu.org/licenses/>.
 */

// Enforce strict scalar types in this file, so a wrong argument type raises an error instead of being coerced
declare(strict_types=1);

// Import the main class so the boot call below names it without its namespace
use UAMSWeb\MediaViewsFix\Plugin;

// Stop when the file is requested directly, outside WordPress, so nothing below runs without its functions
defined('ABSPATH') || exit; // @codeCoverageIgnore

/*
 * The floor guard. `Requires PHP` in the header stops an install on an older
 * PHP, but not a site that is downgraded underneath an active plugin, where the
 * alternative to this notice is a fatal error.
 */

// Check whether the running PHP is older than the 8.2 floor the plugin is written for
if (version_compare(PHP_VERSION, '8.2', '<')) {
    // PHP_VERSION is a constant, so no test on a supported PHP can reach this branch; the floor lint job only parses it on the floor
    // @codeCoverageIgnoreStart
    // Tell administrators why the plugin is inactive, in place of a fatal error
    add_action('admin_notices', static function (): void {
        echo '<div class="notice notice-error"><p>'
            .esc_html__('UAMSWP Media Views CSS Fix requires PHP 8.2 or newer and has not loaded.', 'uamswp-media-views-fix')
            .'</p></div>';
    });

    // Stop the plugin from loading, so none of its code runs on an unsupported PHP
    return;
    // @codeCoverageIgnoreEnd
}

// Define the version constant. The header's Version is the only place the release number is written.
define('UAMSWP_MEDIA_VIEWS_FIX_VERSION', get_file_data(__FILE__, ['Version' => 'Version'])['Version']);

// Define the main file's path, which the translation loader turns into the plugin's folder name
define('UAMSWP_MEDIA_VIEWS_FIX_FILE', __FILE__);

// Require the autoloader, which loads the plugin's classes without depending on Composer's `vendor/` directory
require_once __DIR__.'/includes/autoload.php';

// Boot the plugin, which registers every hook it uses with WordPress
Plugin::boot();
