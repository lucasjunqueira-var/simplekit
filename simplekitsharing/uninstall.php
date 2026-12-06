<?php
/**
 * Uninstall routine for Simple Kit Sharing.
 */

defined('WP_UNINSTALL_PLUGIN') or exit;

/**
 * Remove the plugin data of the current site.
 *
 * @return void
 */
function simplekitsharing_uninstall_site() {
    global $wpdb;

    $options = [
        'simplekitsharing_icon',
        'simplekitsharing_share_text',
        'simplekitsharing_share_image',
        'simplekitsharing_tags',
        'simplekitsharing_twitter_site',
    ];

    foreach ($options as $option) {
        delete_option($option);
    }

    // Per-post sharing meta (`_simplekitsharing_*`).
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s",
            $wpdb->esc_like('_simplekitsharing_') . '%'
        )
    );

    delete_metadata('user', 0, 'simplekitsharing_dismiss_donation', '', true);
}

if (is_multisite()) {
    $site_ids = get_sites([
        'fields' => 'ids',
        'number' => 0,
    ]);

    foreach ($site_ids as $site_id) {
        switch_to_blog((int) $site_id);
        simplekitsharing_uninstall_site();
        restore_current_blog();
    }
} else {
    simplekitsharing_uninstall_site();
}
