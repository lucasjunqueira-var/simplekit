<?php
defined('ABSPATH') or exit;

// ---------------------------------------------------------------------------
// Privacy: policy text, personal data exporter and eraser.
//
// Download records are anonymous, but the optional IP address is personal data.
// WordPress stores the IP of each login session, so an account can be mapped to
// the addresses that may appear in the statistics log.
// ---------------------------------------------------------------------------

add_action('admin_init', 'simplekitdownloads_register_privacy_policy');

function simplekitdownloads_register_privacy_policy() {
    if (!function_exists('wp_add_privacy_policy_content')) {
        return;
    }

    $content = '<p>'
        . esc_html__('Simple Kit Downloads records one row per download, with the download name, version and date/time.', 'simplekitdownloads')
        . ' '
        . esc_html__('When the "Record the visitor IP address" option is enabled, the visitor IP address is stored with each record.', 'simplekitdownloads')
        . '</p><p>'
        . esc_html__('Download records are kept until an administrator deletes them or imports a backup that replaces them.', 'simplekitdownloads')
        . ' '
        . esc_html__('IP addresses can be anonymized from the Statistics screen, and registered users can request an export or erasure through the WordPress privacy tools.', 'simplekitdownloads')
        . '</p>';

    wp_add_privacy_policy_content('Simple Kit Downloads', $content);
}

/**
 * IP addresses related to an account: the IPs of its current login sessions.
 *
 * @param string $email Account email.
 * @return string[]
 */
function simplekitdownloads_ips_for_email($email) {
    $email = sanitize_email((string) $email);
    if ($email === '') {
        return [];
    }

    $user = get_user_by('email', $email);
    if (!$user) {
        return [];
    }

    $ips  = [];
    $tokens = get_user_meta($user->ID, 'session_tokens', true);

    if (is_array($tokens)) {
        foreach ($tokens as $token) {
            if (is_array($token) && !empty($token['ip']) && filter_var($token['ip'], FILTER_VALIDATE_IP)) {
                $ips[] = (string) $token['ip'];
            }
        }
    }

    return array_values(array_unique($ips));
}

/**
 * Log rows that match a list of IP addresses.
 *
 * @param string[] $ips IP addresses.
 * @return array
 */
function simplekitdownloads_get_log_by_ips($ips) {
    global $wpdb;

    $ips = array_values(array_filter((array) $ips, static function ($ip) {
        return is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP);
    }));

    if (empty($ips)) {
        return [];
    }

    $table = simplekitdownloads_table('log');

    // One %s placeholder per validated IP address. Only the placeholders are
    // interpolated; the addresses themselves are passed to prepare().
    $placeholders = implode(',', array_fill(0, count($ips), '%s'));

    // phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- $placeholders holds only %s tokens.
    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT id, download_name, version_label, ip, created_at FROM %i WHERE ip IN ($placeholders) ORDER BY id ASC",
            array_merge([$table], $ips)
        ),
        ARRAY_A
    );
    // phpcs:enable

    return is_array($rows) ? $rows : [];
}

add_filter('wp_privacy_personal_data_exporters', 'simplekitdownloads_register_exporter');

function simplekitdownloads_register_exporter($exporters) {
    $exporters['simplekitdownloads'] = [
        'exporter_friendly_name' => __('Simple Kit Downloads', 'simplekitdownloads'),
        'callback'               => 'simplekitdownloads_export_personal_data',
    ];

    return $exporters;
}

/**
 * @param string $email Account email.
 * @param int    $page  Page number.
 * @return array
 */
function simplekitdownloads_export_personal_data($email, $page = 1) {
    $page = max(1, (int) $page);

    if ($page > 1) {
        return [
            'data' => [],
            'done' => true,
        ];
    }

    $rows = simplekitdownloads_get_log_by_ips(simplekitdownloads_ips_for_email($email));
    $data = [];

    foreach ($rows as $row) {
        $data[] = [
            'group_id'    => 'simplekitdownloads-downloads',
            'group_label' => __('Download records', 'simplekitdownloads'),
            'item_id'     => 'simplekitdownloads-log-' . (int) $row['id'],
            'data'        => [
                [
                    'name'  => __('Download', 'simplekitdownloads'),
                    'value' => (string) $row['download_name'],
                ],
                [
                    'name'  => __('Version', 'simplekitdownloads'),
                    'value' => (string) $row['version_label'],
                ],
                [
                    'name'  => __('Date/time', 'simplekitdownloads'),
                    'value' => (string) $row['created_at'],
                ],
                [
                    'name'  => __('IP address', 'simplekitdownloads'),
                    'value' => (string) $row['ip'],
                ],
            ],
        ];
    }

    return [
        'data' => $data,
        'done' => true,
    ];
}

add_filter('wp_privacy_personal_data_erasers', 'simplekitdownloads_register_eraser');

function simplekitdownloads_register_eraser($erasers) {
    $erasers['simplekitdownloads'] = [
        'eraser_friendly_name' => __('Simple Kit Downloads', 'simplekitdownloads'),
        'callback'             => 'simplekitdownloads_erase_personal_data',
    ];

    return $erasers;
}

/**
 * Anonymize the IP address of the matching records, keeping the statistics.
 *
 * @param string $email Account email.
 * @param int    $page  Page number.
 * @return array
 */
function simplekitdownloads_erase_personal_data($email, $page = 1) {
    global $wpdb;

    $page = max(1, (int) $page);

    if ($page > 1) {
        return [
            'items_removed'  => false,
            'items_retained' => false,
            'messages'       => [],
            'done'           => true,
        ];
    }

    $ips = simplekitdownloads_ips_for_email($email);

    if (empty($ips)) {
        return [
            'items_removed'  => false,
            'items_retained' => false,
            'messages'       => [],
            'done'           => true,
        ];
    }

    $table = simplekitdownloads_table('log');

    // One %s placeholder per IP address gathered from the account sessions.
    $placeholders = implode(',', array_fill(0, count($ips), '%s'));

    // phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- $placeholders holds only %s tokens.
    $updated = $wpdb->query(
        $wpdb->prepare(
            "UPDATE %i SET ip = '' WHERE ip IN ($placeholders)",
            array_merge([$table], $ips)
        )
    );
    // phpcs:enable

    $messages = [];
    if ($updated) {
        $messages[] = __('The IP address was removed from the matching download records.', 'simplekitdownloads');
    }

    return [
        'items_removed'  => $updated > 0,
        'items_retained' => false,
        'messages'       => $messages,
        'done'           => true,
    ];
}
