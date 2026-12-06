<?php
defined('ABSPATH') or exit;

// ---------------------------------------------------------------------------
// Privacy: policy text, personal data exporter and eraser.
//
// The subscribers, removed and pending tables are keyed by e-mail, so an
// account can be matched directly.
// ---------------------------------------------------------------------------

add_action('admin_init', 'simplekitmailing_register_privacy_policy');

function simplekitmailing_register_privacy_policy() {
    if (!function_exists('wp_add_privacy_policy_content')) {
        return;
    }

    $content = '<p>'
        . esc_html__('Simple Kit Mailing stores the e-mail address, name, phone number and IP address of each subscriber, together with the lists they joined and the messages sent to them.', 'simplekitmailing')
        . ' '
        . esc_html__('Pending double opt-in confirmations and addresses added to the removed list are stored in the same way.', 'simplekitmailing')
        . '</p><p>'
        . esc_html__('Data is kept until an administrator deletes the subscriber, imports a backup that replaces the tables, or removes the plugin.', 'simplekitmailing')
        . ' '
        . esc_html__('Registered users and subscribers can request an export or erasure through the WordPress privacy tools.', 'simplekitmailing')
        . '</p>';

    wp_add_privacy_policy_content('Simple Kit Mailing', $content);
}

add_filter('wp_privacy_personal_data_exporters', 'simplekitmailing_register_exporter');

function simplekitmailing_register_exporter($exporters) {
    $exporters['simplekitmailing'] = [
        'exporter_friendly_name' => __('Simple Kit Mailing', 'simplekitmailing'),
        'callback'               => 'simplekitmailing_export_personal_data',
    ];

    return $exporters;
}

/**
 * Rows of one table that belong to an e-mail address.
 *
 * @param string $table Table name.
 * @param string $email E-mail address.
 * @return array
 */
function simplekitmailing_get_rows_by_email($table, $email) {
    global $wpdb;

    if (!is_email($email)) {
        return [];
    }

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM %i WHERE email = %s ORDER BY id ASC LIMIT 500",
        $table,
        $email
    ), ARRAY_A);

    return is_array($rows) ? $rows : [];
}

/**
 * @param string $email Account email.
 * @param int    $page  Page number.
 * @return array
 */
function simplekitmailing_export_personal_data($email, $page = 1) {
    $email = sanitize_email((string) $email);
    $page  = max(1, (int) $page);

    if ($page > 1 || $email === '') {
        return ['data' => [], 'done' => true];
    }

    global $wpdb;

    $subscribers = simplekitmailing_get_rows_by_email($wpdb->prefix . 'sm_subscribers', $email);
    $removed     = simplekitmailing_get_rows_by_email($wpdb->prefix . 'sm_removed', $email);
    $pending     = simplekitmailing_get_rows_by_email($wpdb->prefix . 'sm_pending', $email);

    $data = [];

    foreach ($subscribers as $row) {
        $data[] = [
            'group_id'    => 'simplekitmailing-subscribers',
            'group_label' => __('Mailing list subscriptions', 'simplekitmailing'),
            'item_id'     => 'simplekitmailing-subscriber-' . (int) $row['id'],
            'data'        => [
                ['name' => __('E-mail', 'simplekitmailing'), 'value' => (string) $row['email']],
                ['name' => __('Name', 'simplekitmailing'), 'value' => (string) $row['name']],
                ['name' => __('Phone', 'simplekitmailing'), 'value' => (string) $row['phone']],
                ['name' => __('IP address', 'simplekitmailing'), 'value' => (string) $row['ip']],
                ['name' => __('List ID', 'simplekitmailing'), 'value' => (string) $row['list_id']],
                ['name' => __('Date', 'simplekitmailing'), 'value' => (string) $row['created_at']],
            ],
        ];
    }

    foreach ($pending as $row) {
        $data[] = [
            'group_id'    => 'simplekitmailing-pending',
            'group_label' => __('Pending confirmations', 'simplekitmailing'),
            'item_id'     => 'simplekitmailing-pending-' . (int) $row['id'],
            'data'        => [
                ['name' => __('E-mail', 'simplekitmailing'), 'value' => (string) $row['email']],
                ['name' => __('Name', 'simplekitmailing'), 'value' => (string) $row['name']],
                ['name' => __('Phone', 'simplekitmailing'), 'value' => (string) $row['phone']],
                ['name' => __('IP address', 'simplekitmailing'), 'value' => (string) $row['ip']],
                ['name' => __('List ID', 'simplekitmailing'), 'value' => (string) $row['list_id']],
                ['name' => __('Date', 'simplekitmailing'), 'value' => (string) $row['created_at']],
            ],
        ];
    }

    foreach ($removed as $row) {
        $data[] = [
            'group_id'    => 'simplekitmailing-removed',
            'group_label' => __('Unsubscribed addresses', 'simplekitmailing'),
            'item_id'     => 'simplekitmailing-removed-' . (int) $row['id'],
            'data'        => [
                ['name' => __('E-mail', 'simplekitmailing'), 'value' => (string) $row['email']],
                ['name' => __('List ID', 'simplekitmailing'), 'value' => (string) $row['list_id']],
                ['name' => __('Date', 'simplekitmailing'), 'value' => (string) $row['created_at']],
            ],
        ];
    }

    return ['data' => $data, 'done' => true];
}

add_filter('wp_privacy_personal_data_erasers', 'simplekitmailing_register_eraser');

function simplekitmailing_register_eraser($erasers) {
    $erasers['simplekitmailing'] = [
        'eraser_friendly_name' => __('Simple Kit Mailing', 'simplekitmailing'),
        'callback'             => 'simplekitmailing_erase_personal_data',
    ];

    return $erasers;
}

/**
 * Delete every row of the plugin that belongs to an e-mail address.
 *
 * @param string $email Account email.
 * @param int    $page  Page number.
 * @return array
 */
function simplekitmailing_erase_personal_data($email, $page = 1) {
    global $wpdb;

    $email = sanitize_email((string) $email);
    $page  = max(1, (int) $page);

    if ($page > 1 || $email === '') {
        return [
            'items_removed'  => false,
            'items_retained' => false,
            'messages'       => [],
            'done'           => true,
        ];
    }

    $removed = 0;
    $tables  = [
        $wpdb->prefix . 'sm_subscribers',
        $wpdb->prefix . 'sm_removed',
        $wpdb->prefix . 'sm_pending',
    ];

    foreach ($tables as $table) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
        $deleted = $wpdb->delete($table, ['email' => $email]);
        if ($deleted !== false) {
            $removed += (int) $deleted;
        }
    }

    return [
        'items_removed'  => $removed > 0,
        'items_retained' => false,
        'messages'       => $removed > 0
            ? [__('The subscription records for this address were deleted.', 'simplekitmailing')]
            : [],
        'done'           => true,
    ];
}
