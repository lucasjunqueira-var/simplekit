<?php
defined('ABSPATH') or exit;

// ---------------------------------------------------------------------------
// Client IP helper
// ---------------------------------------------------------------------------
function simplekitregistration_get_client_ip() {
    $remote = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';

    /**
     * Trusted proxy addresses.
     *
     * HTTP_CLIENT_IP and HTTP_X_FORWARDED_FOR are client-controlled: they are
     * only honoured when the direct connection comes from a declared proxy,
     * otherwise an attacker could bypass the login throttle and forge the IP
     * stored with each response.
     *
     * @param string[] $proxies Proxy IP addresses.
     */
    $proxies    = (array) apply_filters('simplekitregistration_trusted_proxies', []);
    $is_trusted = false;

    foreach ($proxies as $proxy) {
        $proxy = trim((string) $proxy);
        if ($proxy !== '' && $proxy === $remote) {
            $is_trusted = true;
            break;
        }
    }

    if ($is_trusted) {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $candidate = sanitize_text_field(wp_unslash($_SERVER['HTTP_CLIENT_IP']));
            if (filter_var($candidate, FILTER_VALIDATE_IP)) {
                return $candidate;
            }
        }

        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per part below.
            $parts     = explode(',', (string) wp_unslash($_SERVER['HTTP_X_FORWARDED_FOR']));
            $candidate = sanitize_text_field(trim($parts[0]));
            if (filter_var($candidate, FILTER_VALIDATE_IP)) {
                return $candidate;
            }
        }
    }

    return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '';
}

// ---------------------------------------------------------------------------
// Field type labels (used by the builder and the help page)
// ---------------------------------------------------------------------------
function simplekitregistration_get_field_type_label($type, $subtype = '') {
    $text = __('Text', 'simplekitregistration');

    if ($type === 'text' && !empty($subtype)) {
        $labels = [
            'text'     => $text,
            'email'    => __('E-mail', 'simplekitregistration'),
            'password' => __('Password', 'simplekitregistration'),
            'url'      => __('URL', 'simplekitregistration'),
            'number'   => __('Number', 'simplekitregistration'),
            'tel'      => __('Phone', 'simplekitregistration'),
        ];
        return $labels[$subtype] ?? $text;
    }

    $labels = [
        'text'       => $text,
        'textarea'   => __('Textarea', 'simplekitregistration'),
        'checkboxes' => __('Checkboxes', 'simplekitregistration'),
        'radio'      => __('Radio buttons', 'simplekitregistration'),
        'select'     => __('Dropdown', 'simplekitregistration'),
        'file'       => __('File', 'simplekitregistration'),
    ];
    return $labels[$type] ?? $text;
}

// ---------------------------------------------------------------------------
// Uploaded file value helpers
//
// A file field value is stored in data_json as:
//   [
//     'original_name' => 'cv.pdf',
//     'stored_name'   => 'cv.pdf',
//     'subpath'       => '<form-code>/<entry-id>/cv.pdf',
//     'size'          => 12345,
//   ]
// ---------------------------------------------------------------------------
function simplekitregistration_is_file_value($value) {
    return is_array($value) && isset($value['subpath']);
}

function simplekitregistration_file_value_url($value) {
    if (!simplekitregistration_is_file_value($value)) {
        return '';
    }
    return simplekitregistration_uploads_root_url() . '/' . ltrim($value['subpath'], '/');
}

/**
 * Build a download link for a stored file value.
 *
 * Files are never embedded in the page: only a link is rendered, regardless of
 * the file type.
 */
/**
 * URL of the permission-checked download endpoint for a stored file.
 *
 * Files are never served directly from the uploads folder for evaluators;
 * the endpoint validates the evaluator session before streaming the file.
 */
function simplekitregistration_file_download_url($entry_id, $field_name) {
    $url = add_query_arg(
        [
            'action' => 'simplekitregistration_download_file',
            'entry'  => (int) $entry_id,
            'field'  => $field_name,
        ],
        admin_url('admin-post.php')
    );

    return wp_nonce_url($url, 'simplekitregistration_download_file_' . (int) $entry_id);
}

function simplekitregistration_file_value_html($value, $entry_id = 0, $field_name = '') {
    if (!simplekitregistration_is_file_value($value)) {
        return '';
    }

    $name = $value['original_name'] ?? ($value['stored_name'] ?? '');

    if ($entry_id > 0 && $field_name !== '') {
        $url = simplekitregistration_file_download_url($entry_id, $field_name);
    } else {
        $url = simplekitregistration_file_value_url($value);
    }

    if ($url === '') {
        return esc_html($name);
    }

    return '<a href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer">' . esc_html($name) . '</a>';
}

/**
 * Format a field value for display. Returns already escaped HTML.
 */
function simplekitregistration_format_field_value($value, $field, $truncate = 0, $entry_id = 0) {
    // File values render as a download link and must never be truncated,
    // otherwise the HTML markup could be broken mid-tag.
    if (simplekitregistration_is_file_value($value)) {
        return simplekitregistration_file_value_html($value, $entry_id, $field['name'] ?? '');
    }

    if (is_array($value)) {
        $html = implode(', ', array_map('esc_html', $value));
    } else {
        $html = esc_html((string) $value);
    }

    if ($truncate > 0 && mb_strlen($html) > $truncate) {
        $html = mb_substr($html, 0, $truncate) . '...';
    }

    return $html;
}
