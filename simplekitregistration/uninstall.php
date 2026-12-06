<?php
/**
 * Uninstall routine for Simple Kit Registration.
 *
 * Deactivation never removes data; only this file does, when the site owner
 * deletes the plugin through the WordPress admin.
 */

defined('WP_UNINSTALL_PLUGIN') or exit;

/**
 * Recursively delete a directory without loading the plugin.
 *
 * @param string $dir Directory path.
 * @return void
 */
function simplekitregistration_uninstall_delete_dir($dir) {
    if (!is_dir($dir)) {
        return;
    }

    $items = scandir($dir);
    if (!is_array($items)) {
        return;
    }

    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }

        $path = trailingslashit($dir) . $item;

        if (is_dir($path)) {
            simplekitregistration_uninstall_delete_dir($path);
        } elseif (is_file($path)) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
            @unlink($path);
        }
    }

    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
    @rmdir($dir);
}

/**
 * Remove the plugin data of the current site.
 *
 * @return void
 */
function simplekitregistration_uninstall_site() {
    global $wpdb;

    $tables = [
        $wpdb->prefix . 'skr_messages',
        $wpdb->prefix . 'skr_evaluators',
        $wpdb->prefix . 'skr_entries',
        $wpdb->prefix . 'skr_forms',
    ];

    foreach ($tables as $table) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
        $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $table));
    }

    delete_option('simplekitregistration_db_version');
    delete_option('simplekitregistration_evaluator_texts');
    delete_option('simplekitregistration_spreadsheet_texts');

    // Transients created by the login throttle and by the save-error notice.
    $transient_patterns = [
        '_transient_skr_login_%',
        '_transient_timeout_skr_login_%',
        '_transient_simplekitregistration_save_error_%',
        '_transient_timeout_simplekitregistration_save_error_%',
    ];

    foreach ($transient_patterns as $pattern) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
                $pattern
            )
        );
    }

    delete_metadata('user', 0, 'simplekitregistration_dismiss_donation', '', true);

    // Private uploads and every backup archive (current and legacy locations).
    $upload_dir = wp_upload_dir();
    $base       = trailingslashit($upload_dir['basedir']);

    $paths = [
        $base . 'simplekitregistration',
        $base . 'simplekitregistration-backup.zip',
        $base . 'simplekitregistration-backup.json',
    ];

    $legacy_form_backups = glob($base . 'simplekitregistration-*-backup.zip');
    if (is_array($legacy_form_backups)) {
        $paths = array_merge($paths, $legacy_form_backups);
    }

    foreach ($paths as $path) {
        if (is_dir($path)) {
            simplekitregistration_uninstall_delete_dir($path);
        } elseif (is_file($path)) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
            @unlink($path);
        }
    }
}

if (is_multisite()) {
    $site_ids = get_sites([
        'fields' => 'ids',
        'number' => 0,
    ]);

    foreach ($site_ids as $site_id) {
        switch_to_blog((int) $site_id);
        simplekitregistration_uninstall_site();
        restore_current_blog();
    }
} else {
    simplekitregistration_uninstall_site();
}
