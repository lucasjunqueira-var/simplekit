<?php
/**
 * Uninstall routine for Simple Kit Downloads.
 *
 * Deactivation keeps a JSON snapshot and removes the plugin tables; uninstalling
 * is the destructive step and must clean up everything the plugin created.
 *
 * @package SimpleKitDownloads
 */

defined('WP_UNINSTALL_PLUGIN') or exit;

global $wpdb;

/**
 * Delete a folder and its contents, but never outside the uploads folder.
 *
 * @param string $dir     Absolute folder path.
 * @param string $uploads Absolute uploads base path.
 */
function simplekitdownloads_uninstall_delete_dir($dir, $uploads) {
    $root   = realpath($uploads);
    $target = realpath($dir);

    if (!$root || !$target) {
        return;
    }

    $root_norm   = trailingslashit(wp_normalize_path($root));
    $target_norm = wp_normalize_path($target);

    if (strpos($target_norm, $root_norm) !== 0) {
        return;
    }

    try {
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($target, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($items as $item) {
            if ($item->isDir()) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
                rmdir($item->getPathname());
            } else {
                wp_delete_file($item->getPathname());
            }
        }
    } catch (Exception $exception) {
        return;
    }

    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
    rmdir($target);
}

$simplekitdownloads_blog_ids = is_multisite()
    ? array_map('intval', (array) get_sites(['fields' => 'ids', 'number' => 0]))
    : [0];

foreach ($simplekitdownloads_blog_ids as $simplekitdownloads_blog_id) {
    if ($simplekitdownloads_blog_id > 0) {
        switch_to_blog($simplekitdownloads_blog_id);
    }

    // Custom tables (already dropped on deactivation, but uninstall may run from
    // an active plugin too).
    foreach (['log', 'versions', 'downloads'] as $simplekitdownloads_table_name) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
        $wpdb->query($wpdb->prepare(
            'DROP TABLE IF EXISTS %i',
            $wpdb->prefix . 'skd_' . $simplekitdownloads_table_name
        ));
    }

    // Options of the current site.
    delete_option('simplekitdownloads_db_version');
    delete_option('simplekitdownloads_button_text');
    delete_option('simplekitdownloads_button_text_version');
    delete_option('simplekitdownloads_button_css');
    delete_option('simplekitdownloads_record_ip');
    delete_option('simplekitdownloads_backup_download');
    delete_option('simplekitdownloads_log_retention_days');

    // Uploaded files, the protected backup folder and the deactivation snapshot.
    $simplekitdownloads_uploads = wp_upload_dir();
    if (empty($simplekitdownloads_uploads['error']) && !empty($simplekitdownloads_uploads['basedir'])) {
        $simplekitdownloads_base = trailingslashit($simplekitdownloads_uploads['basedir']);

        simplekitdownloads_uninstall_delete_dir(
            $simplekitdownloads_base . 'simplekitdownloads',
            $simplekitdownloads_base
        );

        wp_delete_file($simplekitdownloads_base . 'simplekitdownloads-backup.json');
    }

    if ($simplekitdownloads_blog_id > 0) {
        restore_current_blog();
    }
}

// User meta is shared by the network.
delete_metadata('user', 0, 'simplekitdownloads_dismiss_donation', '', true);
