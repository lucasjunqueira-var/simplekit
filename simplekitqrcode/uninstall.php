<?php
/**
 * Uninstall routine for Simple Kit QRCode.
 *
 * Deactivation keeps a JSON backup and removes the table; uninstalling is the
 * destructive step and must clean up everything the plugin created.
 *
 * @package SimpleKitQRCode
 */

defined('WP_UNINSTALL_PLUGIN') or exit;

global $wpdb;

// Remove the plugin table (it may already be gone after deactivation).
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
$wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $wpdb->prefix . 'qr_code_stats'));

// Remove the "dismissed donation notice" flag stored for every administrator.
delete_metadata('user', 0, 'simplekitqrcode_dismiss_donation', '', true);

// Remove the JSON backup written on deactivation.
$upload_dir = wp_upload_dir();
if (empty($upload_dir['error']) && !empty($upload_dir['basedir'])) {
    wp_delete_file(trailingslashit($upload_dir['basedir']) . 'simplekitqrcode-backup.json');
}
