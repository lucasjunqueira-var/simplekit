<?php
defined('ABSPATH') or exit;

// ---------------------------------------------------------------------------
// Backup: columns accepted from a backup file
// ---------------------------------------------------------------------------
function simplekitforms_backup_columns() {
    return [
        'sf_forms' => [
            'id'                => '%d',
            'title'             => '%s',
            'thank_you_message' => '%s',
            'submit_text'       => '%s',
            'notify_email'      => '%s',
            'smtp_host'         => '%s',
            'smtp_port'         => '%s',
            'smtp_username'     => '%s',
            'smtp_password'     => '%s',
            'smtp_encryption'   => '%s',
            'fields_json'       => '%s',
            'created_at'        => '%s',
            'updated_at'        => '%s',
        ],
        'sf_entries' => [
            'id'         => '%d',
            'form_id'    => '%d',
            'data_json'  => '%s',
            'ip'         => '%s',
            'created_at' => '%s',
        ],
    ];
}

// ---------------------------------------------------------------------------
// Backup: export all plugin data to array
// ---------------------------------------------------------------------------
function simplekitforms_export_backup() {
    global $wpdb;

    $tables = [
        'sf_forms'   => $wpdb->prefix . 'sf_forms',
        'sf_entries' => $wpdb->prefix . 'sf_entries',
    ];

    $data = [
        'version'     => SIMPLEKITFORMS_VERSION,
        'exported_at' => current_time('mysql'),
        'namespace'   => 'simplekitforms',
        'tables'      => [],
        'options'     => [
            'simplekitforms_protection'          => get_option('simplekitforms_protection', 'none'),
            'simplekitforms_recaptcha_site_key'  => get_option('simplekitforms_recaptcha_site_key', ''),
            'simplekitforms_recaptcha_secret_key' => get_option('simplekitforms_recaptcha_secret_key', ''),
            'simplekitforms_collect_ip'          => get_option('simplekitforms_collect_ip', '1'),
            'simplekitforms_encryption_key'      => get_option('simplekitforms_encryption_key', ''),
        ],
    ];

    foreach ($tables as $key => $table) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
        $rows = $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM %i", $table),
            ARRAY_A
        );
        $data['tables'][$key] = is_array($rows) ? $rows : [];
    }

    return $data;
}

// ---------------------------------------------------------------------------
// Backup: validate backup data structure
// ---------------------------------------------------------------------------
function simplekitforms_validate_backup($data) {
    if (!is_array($data)) {
        return false;
    }
    if (!isset($data['namespace']) || $data['namespace'] !== 'simplekitforms') {
        return false;
    }
    if (!isset($data['tables']) || !is_array($data['tables'])) {
        return false;
    }

    if (!isset($data['tables']['sf_forms'], $data['tables']['sf_entries'])
        || !is_array($data['tables']['sf_forms'])
        || !is_array($data['tables']['sf_entries'])
    ) {
        return false;
    }

    return true;
}

// ---------------------------------------------------------------------------
// Backup: import data from a validated backup array
// ---------------------------------------------------------------------------
function simplekitforms_import_backup($data) {
    global $wpdb;

    if (!simplekitforms_validate_backup($data)) {
        return false;
    }

    $tables  = [
        'sf_forms'   => $wpdb->prefix . 'sf_forms',
        'sf_entries' => $wpdb->prefix . 'sf_entries',
    ];
    $columns = simplekitforms_backup_columns();

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->query('START TRANSACTION');

    // Entries must be cleared before forms (foreign key).
    foreach (['sf_entries', 'sf_forms'] as $key) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $cleared = $wpdb->query($wpdb->prepare('DELETE FROM %i', $tables[$key]));
        if (false === $cleared) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $wpdb->query('ROLLBACK');
            return false;
        }
    }

    $failed = 0;

    // Forms first so entries can reference them.
    foreach (['sf_forms', 'sf_entries'] as $key) {
        $rows = isset($data['tables'][$key]) && is_array($data['tables'][$key])
            ? $data['tables'][$key]
            : [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                $failed++;
                continue;
            }

            $row = array_intersect_key($row, $columns[$key]);

            if ($key === 'sf_forms') {
                $row['title']       = isset($row['title']) && is_scalar($row['title']) ? sanitize_text_field((string) $row['title']) : '';
                $row['fields_json'] = isset($row['fields_json']) && is_scalar($row['fields_json']) ? (string) $row['fields_json'] : '';
                if ($row['title'] === '' || $row['fields_json'] === '') {
                    $failed++;
                    continue;
                }
                $row['id'] = isset($row['id']) ? absint($row['id']) : 0;
            } else {
                $row['form_id']  = isset($row['form_id']) ? absint($row['form_id']) : 0;
                $row['data_json'] = isset($row['data_json']) && is_scalar($row['data_json']) ? (string) $row['data_json'] : '{}';
                if (!$row['form_id']) {
                    $failed++;
                    continue;
                }
                $row['id'] = isset($row['id']) ? absint($row['id']) : 0;
            }

            if (!$row['id']) {
                unset($row['id']);
            }

            $format = [];
            foreach (array_keys($row) as $column) {
                $format[] = $columns[$key][$column];
            }

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
            $inserted = $wpdb->insert($tables[$key], $row, $format);
            if (false === $inserted) {
                $failed++;
            }
        }
    }

    if ($failed > 0) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->query('ROLLBACK');
        return false;
    }

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->query('COMMIT');

    if (isset($data['options']) && is_array($data['options'])) {
        $protection = isset($data['options']['simplekitforms_protection'])
            ? sanitize_text_field((string) $data['options']['simplekitforms_protection'])
            : 'none';
        if (!in_array($protection, ['none', 'akismet', 'recaptcha'], true)) {
            $protection = 'none';
        }

        update_option('simplekitforms_protection', $protection);
        update_option('simplekitforms_recaptcha_site_key', sanitize_text_field((string) ($data['options']['simplekitforms_recaptcha_site_key'] ?? '')));
        update_option('simplekitforms_recaptcha_secret_key', sanitize_text_field((string) ($data['options']['simplekitforms_recaptcha_secret_key'] ?? '')));
        update_option('simplekitforms_collect_ip', !empty($data['options']['simplekitforms_collect_ip']) ? '1' : '0');

        if (isset($data['options']['simplekitforms_encryption_key']) && is_string($data['options']['simplekitforms_encryption_key'])) {
            $key = base64_decode($data['options']['simplekitforms_encryption_key'], true);
            if (false !== $key && strlen($key) === 32) {
                update_option('simplekitforms_encryption_key', base64_encode($key), false);
            }
        }
    }

    return true;
}

// ---------------------------------------------------------------------------
// Backup: protected directory and file helpers
// ---------------------------------------------------------------------------
function simplekitforms_backup_dir_path() {
    $upload_dir = wp_upload_dir();

    if (!empty($upload_dir['error']) || empty($upload_dir['basedir'])) {
        return '';
    }

    $root = trailingslashit($upload_dir['basedir']) . 'simplekitforms';
    $dir  = trailingslashit($root) . 'backups';

    if (!is_dir($root)) {
        wp_mkdir_p($root);
    }
    if (!is_dir($dir)) {
        wp_mkdir_p($dir);
    }

    if (function_exists('simplekitforms_protect_dir')) {
        simplekitforms_protect_dir($root);
        simplekitforms_protect_dir($dir);
    }
    if (function_exists('simplekitforms_deny_direct_access')) {
        simplekitforms_deny_direct_access($root);
        simplekitforms_deny_direct_access($dir);
    }

    return $dir;
}

/**
 * Random, non-guessable suffix for the backup file. The backup is protected
 * by .htaccess/index.php and by a filename that cannot be enumerated.
 *
 * @return string
 */
function simplekitforms_backup_token() {
    $token = get_option('simplekitforms_backup_token', '');

    if (!is_string($token) || !preg_match('/^[A-Za-z0-9]{16,64}$/', $token)) {
        $token = wp_generate_password(32, false, false);
        update_option('simplekitforms_backup_token', $token, false);
    }

    return $token;
}

function simplekitforms_backup_file_path() {
    $dir = simplekitforms_backup_dir_path();

    return $dir !== '' ? trailingslashit($dir) . 'simplekitforms-backup-' . simplekitforms_backup_token() . '.json' : '';
}

/**
 * Path used by versions that stored the backup in the uploads root.
 *
 * @return string
 */
function simplekitforms_legacy_backup_file_path() {
    $upload_dir = wp_upload_dir();

    if (!empty($upload_dir['error']) || empty($upload_dir['basedir'])) {
        return '';
    }

    return trailingslashit($upload_dir['basedir']) . 'simplekitforms-backup.json';
}

function simplekitforms_write_backup($json) {
    if (!is_string($json) || $json === '') {
        return false;
    }

    $filepath = simplekitforms_backup_file_path();
    if ($filepath === '') {
        return false;
    }

    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
    $written = file_put_contents($filepath, $json, LOCK_EX);

    if (false === $written || strlen($json) !== $written) {
        return false;
    }

    // Remove the legacy public backup once a protected copy exists.
    $legacy = simplekitforms_legacy_backup_file_path();
    if ($legacy !== '' && $legacy !== $filepath && file_exists($legacy)) {
        wp_delete_file($legacy);
    }

    return true;
}

function simplekitforms_import_from_backup_file() {
    $filepath = simplekitforms_backup_file_path();

    if ($filepath === '' || !is_readable($filepath)) {
        $filepath = simplekitforms_legacy_backup_file_path();
    }

    if ($filepath === '' || !is_readable($filepath)) {
        return false;
    }

    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
    $contents = file_get_contents($filepath);
    if (false === $contents || $contents === '') {
        return false;
    }

    $data = json_decode($contents, true);
    if (JSON_ERROR_NONE !== json_last_error() || !simplekitforms_validate_backup($data)) {
        return false;
    }

    $imported = simplekitforms_import_backup($data);

    // The legacy file lives in the public uploads root; remove it after it has
    // been imported successfully.
    $legacy = simplekitforms_legacy_backup_file_path();
    if ($imported && $legacy !== '' && $filepath === $legacy) {
        wp_delete_file($legacy);
    }

    return $imported;
}

// ---------------------------------------------------------------------------
// Page: Backup
// ---------------------------------------------------------------------------
function simplekitforms_page_backup() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Access denied.', 'simplekitforms'));
    }

    $msg          = '';
    $type         = 'success';
    $download_url = '';

    // Handle export action (POST form submission)
    if (isset($_POST['action']) && sanitize_text_field(wp_unslash($_POST['action'])) === 'export_backup'
        && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'] ?? '')), 'simplekitforms_backup_export')
    ) {
        $data = simplekitforms_export_backup();
        $json = wp_json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        if (false === $json || !simplekitforms_write_backup($json)) {
            $msg  = __('Failed to write the backup file to the protected uploads directory.', 'simplekitforms');
            $type = 'error';
        } else {
            $download_url = wp_nonce_url(
                admin_url('admin-post.php?action=simplekitforms_download_backup'),
                'simplekitforms_download_backup'
            );
            $msg = __('Backup file generated successfully.', 'simplekitforms');
        }
    }

    // Handle import action (POST form submission)
    if (isset($_POST['action']) && sanitize_text_field(wp_unslash($_POST['action'])) === 'import_backup'
        && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'] ?? '')), 'simplekitforms_backup_import')
    ) {
        $upload_error = isset($_FILES['backup_file']['error']) ? (int) $_FILES['backup_file']['error'] : UPLOAD_ERR_NO_FILE;
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- File paths must not pass through sanitize_text_field().
        $tmp_path = isset($_FILES['backup_file']['tmp_name']) ? $_FILES['backup_file']['tmp_name'] : '';
        $file_size = (is_string($tmp_path) && $tmp_path !== '') ? filesize($tmp_path) : false;

        if (UPLOAD_ERR_OK !== $upload_error || !is_string($tmp_path) || $tmp_path === '' || !is_uploaded_file($tmp_path)) {
            $msg  = __('Error uploading the backup file.', 'simplekitforms');
            $type = 'error';
        } elseif (false === $file_size || $file_size > 50 * MB_IN_BYTES) {
            $msg  = __('The backup file is too large.', 'simplekitforms');
            $type = 'error';
        } else {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
            $contents = file_get_contents($tmp_path);
            $data     = json_decode($contents, true);

            if (JSON_ERROR_NONE !== json_last_error() || !simplekitforms_validate_backup($data)) {
                $msg  = __('Invalid backup file. The file structure does not match the expected format.', 'simplekitforms');
                $type = 'error';
            } else {
                $imported = simplekitforms_import_backup($data);
                if ($imported) {
                    $msg  = __('Backup imported successfully. All previous data has been replaced.', 'simplekitforms');
                    $type = 'success';
                } else {
                    $msg  = __('Failed to import the backup file. The previous data was kept.', 'simplekitforms');
                    $type = 'error';
                }
            }
        }
    }

    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Backup', 'simplekitforms'); ?></h1>

        <?php if ($msg) : ?>
            <div class="notice notice-<?php echo esc_attr($type); ?> is-dismissible">
                <p><?php echo esc_html($msg); ?></p>
            </div>
        <?php endif; ?>

        <h2><?php esc_html_e('Export Backup', 'simplekitforms'); ?></h2>
        <p><?php esc_html_e('Download a JSON backup containing all forms, responses and plugin settings. The file is stored in a protected uploads directory.', 'simplekitforms'); ?></p>
        <form method="post" action="">
            <?php wp_nonce_field('simplekitforms_backup_export', '_wpnonce'); ?>
            <input type="hidden" name="action" value="export_backup" />
            <input type="submit" class="button button-primary" value="<?php esc_attr_e('Export Backup', 'simplekitforms'); ?>" />
        </form>

        <?php if ($download_url) : ?>
        <p>
            <a href="<?php echo esc_url($download_url); ?>" class="button button-primary" id="sf-download-backup-link">
                <?php esc_html_e('Download backup file', 'simplekitforms'); ?>
            </a>
        </p>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            window.location.href = $('#sf-download-backup-link').attr('href');
        });
        </script>
        <?php endif; ?>

        <hr />

        <h2><?php esc_html_e('Import Backup', 'simplekitforms'); ?></h2>
        <p><?php esc_html_e('Upload a previously exported JSON backup file to restore your forms and responses.', 'simplekitforms'); ?></p>
        <p><strong><?php esc_html_e('Warning:', 'simplekitforms'); ?></strong> <?php esc_html_e('All current data will be replaced by the data from the backup file. This action cannot be undone.', 'simplekitforms'); ?></p>
        <form method="post" action="" enctype="multipart/form-data" onsubmit="return confirm('<?php esc_attr_e('Are you sure? All current data will be replaced by the backup data.', 'simplekitforms'); ?>');">
            <?php wp_nonce_field('simplekitforms_backup_import', '_wpnonce'); ?>
            <input type="hidden" name="action" value="import_backup" />
            <input type="file" name="backup_file" accept=".json" required />
            <br /><br />
            <input type="submit" class="button" value="<?php esc_attr_e('Import Backup', 'simplekitforms'); ?>" />
        </form>
    </div>
    <?php
}

// ---------------------------------------------------------------------------
// Download backup file via admin-post.php
// ---------------------------------------------------------------------------
add_action('admin_post_simplekitforms_download_backup', 'simplekitforms_download_backup_handler');
function simplekitforms_download_backup_handler() {
    if (!isset($_GET['_wpnonce']) || !is_scalar($_GET['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'simplekitforms_download_backup')) {
        wp_die(esc_html__('Access denied.', 'simplekitforms'));
    }

    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Access denied.', 'simplekitforms'));
    }

    $filepath = simplekitforms_backup_file_path();
    if ($filepath === '' || !file_exists($filepath)) {
        wp_die(esc_html__('Backup file not found. Please generate a new backup.', 'simplekitforms'));
    }

    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
    $json = file_get_contents($filepath);
    if (false === $json) {
        wp_die(esc_html__('Could not read the backup file.', 'simplekitforms'));
    }

    while (ob_get_level()) {
        ob_end_clean();
    }

    nocache_headers();
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="simplekitforms-backup.json"');
    header('Content-Length: ' . strlen($json));
    echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Raw JSON download.
    exit;
}
