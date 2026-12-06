<?php
/**
 * Uninstall routine for Simple Kit Mailing.
 *
 * Deactivation keeps a JSON snapshot and removes the tables; uninstalling is the
 * destructive step and must clean up everything the plugin created.
 *
 * @package SimpleKitMailing
 */

defined('WP_UNINSTALL_PLUGIN') or exit;

global $wpdb;

/**
 * Delete a folder and its contents, but never outside the uploads folder.
 *
 * @param string $dir     Absolute folder path.
 * @param string $uploads Absolute uploads base path.
 */
function simplekitmailing_uninstall_delete_dir($dir, $uploads) {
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

$simplekitmailing_blog_ids = is_multisite()
    ? array_map('intval', (array) get_sites(['fields' => 'ids', 'number' => 0]))
    : [0];

foreach ($simplekitmailing_blog_ids as $simplekitmailing_blog_id) {
    if ($simplekitmailing_blog_id > 0) {
        switch_to_blog($simplekitmailing_blog_id);
    }

    foreach (['sm_messages', 'sm_removed', 'sm_subscribers', 'sm_pending', 'sm_lists'] as $simplekitmailing_table) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
        $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $wpdb->prefix . $simplekitmailing_table));
    }

    // Every option prefixed with the plugin slug.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $simplekitmailing_options = $wpdb->get_col($wpdb->prepare(
        "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
        $wpdb->esc_like('simplekitmailing_') . '%'
    ));

    foreach ((array) $simplekitmailing_options as $simplekitmailing_option) {
        delete_option($simplekitmailing_option);
    }

    $simplekitmailing_uploads = wp_upload_dir();

    if (empty($simplekitmailing_uploads['error']) && !empty($simplekitmailing_uploads['basedir'])) {
        $simplekitmailing_base = trailingslashit($simplekitmailing_uploads['basedir']);

        simplekitmailing_uninstall_delete_dir(
            $simplekitmailing_base . 'simplekitmailing',
            $simplekitmailing_base
        );

        // Files written by versions before 1.4.2.
        wp_delete_file($simplekitmailing_base . 'simplekitmailing-backup.json');

        foreach ((array) glob($simplekitmailing_base . 'simplekitmailing-export-*.csv') as $simplekitmailing_export) {
            wp_delete_file($simplekitmailing_export);
        }
    }

    if ($simplekitmailing_blog_id > 0) {
        restore_current_blog();
    }
}

// User meta is shared by the network.
delete_metadata('user', 0, 'simplekitmailing_dismiss_donation', '', true);
