<?php
/**
 * Uninstall routine for Simple Kit Forms.
 *
 * Removes tables, options, user meta, backups and uploaded files for the
 * current site, or for every site when the plugin is network-activated.
 *
 * @package SimpleKitForms
 */

defined('WP_UNINSTALL_PLUGIN') or exit;

/**
 * Initialise WP_Filesystem for the uninstall routine.
 *
 * @return WP_Filesystem_Base|null
 */
function simplekitforms_uninstall_filesystem() {
    global $wp_filesystem;

    if ($wp_filesystem instanceof WP_Filesystem_Base) {
        return $wp_filesystem;
    }

    if (!function_exists('WP_Filesystem')) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }

    if (!WP_Filesystem()) {
        return null;
    }

    return $wp_filesystem instanceof WP_Filesystem_Base ? $wp_filesystem : null;
}

/**
 * Recursively delete a directory owned by the plugin.
 *
 * @param string $dir Directory path.
 * @return void
 */
function simplekitforms_uninstall_delete_dir($dir) {
    if (!is_dir($dir)) {
        return;
    }

    $filesystem = simplekitforms_uninstall_filesystem();
    if (!$filesystem) {
        return;
    }

    $filesystem->rmdir($dir, true);
}

/**
 * Remove all plugin data for the current site.
 *
 * @return void
 */
function simplekitforms_uninstall_site() {
    global $wpdb;

    // Entries first (foreign key).
    $tables = [
        $wpdb->prefix . 'sf_entries',
        $wpdb->prefix . 'sf_forms',
    ];

    foreach ($tables as $table) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
        $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $table));
    }

    $options = [
        'simplekitforms_protection',
        'simplekitforms_recaptcha_site_key',
        'simplekitforms_recaptcha_secret_key',
        'simplekitforms_collect_ip',
        'simplekitforms_db_version',
        'simplekitforms_backup_token',
        'simplekitforms_encryption_key',
    ];

    foreach ($options as $option) {
        delete_option($option);
    }

    // Per-form notification status options (one option per form).
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
            $wpdb->esc_like('simplekitforms_notify_status_') . '%'
        )
    );

    delete_metadata('user', 0, 'simplekitforms_dismiss_donation', '', true);

    $upload_dir = wp_upload_dir();
    if (empty($upload_dir['error']) && !empty($upload_dir['basedir'])) {
        // Legacy public backup from older versions.
        wp_delete_file(trailingslashit($upload_dir['basedir']) . 'simplekitforms-backup.json');

        // Protected backups and uploaded files.
        simplekitforms_uninstall_delete_dir(trailingslashit($upload_dir['basedir']) . 'simplekitforms');
    }
}

if (is_multisite() && function_exists('get_sites')) {
    $simplekitforms_site_ids = get_sites([
        'fields' => 'ids',
        'number' => 0,
    ]);

    foreach ($simplekitforms_site_ids as $simplekitforms_site_id) {
        switch_to_blog((int) $simplekitforms_site_id);
        simplekitforms_uninstall_site();
        restore_current_blog();
    }
} else {
    simplekitforms_uninstall_site();
}
