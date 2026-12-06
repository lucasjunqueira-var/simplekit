<?php
/**
 * Plugin Name: Simple Kit Sharing
 * Plugin URI:  https://github.com/lucasjunqueira-var/simplekit
 * Description: Manage social sharing meta tags (Open Graph, Twitter Cards) for pages and posts.
 * Version:     1.4.2
 * Requires at least: 6.8
 * Tested up to: 7.1
 * Requires PHP: 7.4
 * Author:      Lucas Junqueira
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: simplekitsharing
 * Domain Path: /languages
 */

defined('ABSPATH') or exit;

define('SIMPLEKITSHARING_VERSION', '1.4.2');
define('SIMPLEKITSHARING_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('SIMPLEKITSHARING_PLUGIN_URL', plugin_dir_url(__FILE__));

// ---------------------------------------------------------------------------
// Text domain (admin pages, editor script and settings)
// ---------------------------------------------------------------------------
add_action('init', 'simplekitsharing_load_textdomain');

function simplekitsharing_load_textdomain() {
    load_plugin_textdomain(
        'simplekitsharing',
        false,
        dirname(plugin_basename(__FILE__)) . '/languages'
    );
}

// ---------------------------------------------------------------------------
// Lifecycle
//
// The plugin has no tables, cron events or rewrite rules to create, and data
// is preserved on deactivation. Cleanup happens only in uninstall.php, so no
// activation/deactivation callbacks are registered.
// ---------------------------------------------------------------------------

// ---------------------------------------------------------------------------
// Module includes
// ---------------------------------------------------------------------------
require_once SIMPLEKITSHARING_PLUGIN_DIR . 'includes/settings.php';
require_once SIMPLEKITSHARING_PLUGIN_DIR . 'includes/admin-menu.php';
require_once SIMPLEKITSHARING_PLUGIN_DIR . 'includes/meta-box.php';
require_once SIMPLEKITSHARING_PLUGIN_DIR . 'includes/frontend.php';
require_once SIMPLEKITSHARING_PLUGIN_DIR . 'includes/help.php';
require_once SIMPLEKITSHARING_PLUGIN_DIR . 'includes/donate.php';
