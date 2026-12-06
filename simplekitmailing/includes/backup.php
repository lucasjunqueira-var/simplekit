<?php
defined('ABSPATH') or exit;

// ---------------------------------------------------------------------------
// Backup: settings-free JSON export of the plugin tables.
//
// Files are stored inside a protected folder (index.php + .htaccess denying
// direct access) and are removed right after the download.
// ---------------------------------------------------------------------------

define('SIMPLEKITMAILING_BACKUP_MAX_BYTES', 10 * 1024 * 1024);

function simplekitmailing_backup_dir_path() {
    $upload_dir = wp_upload_dir();

    if (!empty($upload_dir['error']) || empty($upload_dir['basedir'])) {
        return '';
    }

    return trailingslashit($upload_dir['basedir']) . 'simplekitmailing/backups';
}

/**
 * Create the folder and drop the files that block direct access.
 */
function simplekitmailing_ensure_backup_dir() {
    $dir = simplekitmailing_backup_dir_path();

    if ($dir === '') {
        return '';
    }

    if (!is_dir($dir)) {
        wp_mkdir_p($dir);
    }

    $index = trailingslashit($dir) . 'index.php';
    if (!file_exists($index)) {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
        file_put_contents($index, "<?php\n// Silence is golden.\n");
    }

    $htaccess = trailingslashit($dir) . '.htaccess';
    if (!file_exists($htaccess)) {
        $rules = "# Simple Kit Mailing: backups are served through the plugin only.\n"
            . "<IfModule mod_authz_core.c>\n"
            . "    Require all denied\n"
            . "</IfModule>\n"
            . "<IfModule !mod_authz_core.c>\n"
            . "    Order allow,deny\n"
            . "    Deny from all\n"
            . "</IfModule>\n";

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
        file_put_contents($htaccess, $rules);
    }

    return $dir;
}

/**
 * Snapshot restored on activation.
 */
function simplekitmailing_backup_file_path() {
    $dir = simplekitmailing_backup_dir_path();

    return $dir === '' ? '' : trailingslashit($dir) . 'deactivation.json';
}

/**
 * Public file written by versions before 1.4.2.
 */
function simplekitmailing_legacy_backup_file_path() {
    $upload_dir = wp_upload_dir();

    if (!empty($upload_dir['error']) || empty($upload_dir['basedir'])) {
        return '';
    }

    return trailingslashit($upload_dir['basedir']) . 'simplekitmailing-backup.json';
}

/**
 * Export every plugin table as an array (kept for backward compatibility).
 */
function simplekitmailing_export_backup() {
    global $wpdb;

    $tables = simplekitmailing_backup_tables();
    $data   = [
        'version'     => SIMPLEKITMAILING_VERSION,
        'exported_at' => current_time('mysql'),
        'namespace'   => 'simplekitmailing',
        'tables'      => [],
    ];

    foreach ($tables as $key => $table) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
        $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i', $table), ARRAY_A);
        $data['tables'][$key] = is_array($rows) ? $rows : [];
    }

    return $data;
}

/**
 * Physical table names keyed by backup table key.
 *
 * @return array<string, string>
 */
function simplekitmailing_backup_tables() {
    global $wpdb;

    return [
        'sm_lists'       => $wpdb->prefix . 'sm_lists',
        'sm_subscribers' => $wpdb->prefix . 'sm_subscribers',
        'sm_removed'     => $wpdb->prefix . 'sm_removed',
        'sm_messages'    => $wpdb->prefix . 'sm_messages',
        'sm_pending'     => $wpdb->prefix . 'sm_pending',
    ];
}

/**
 * Build the JSON payload, fetching rows in chunks so a large list does not
 * exhaust database memory.
 *
 * @return string|null
 */
function simplekitmailing_build_backup_json() {
    global $wpdb;

    $json  = '{"version":' . wp_json_encode(SIMPLEKITMAILING_VERSION);
    $json .= ',"exported_at":' . wp_json_encode(current_time('mysql'));
    $json .= ',"namespace":"simplekitmailing"';
    $json .= ',"tables":{';

    $first_table = true;

    foreach (simplekitmailing_backup_tables() as $key => $table) {
        if (!$first_table) {
            $json .= ',';
        }
        $first_table = false;

        $json .= wp_json_encode($key) . ':[';

        $limit     = 500;
        $last_id   = 0;
        $first_row = true;

        do {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
            $rows = $wpdb->get_results($wpdb->prepare(
                'SELECT * FROM %i WHERE id > %d ORDER BY id ASC LIMIT %d',
                $table,
                $last_id,
                $limit
            ), ARRAY_A);

            foreach ((array) $rows as $row) {
                $encoded = wp_json_encode($row, JSON_UNESCAPED_UNICODE);
                if (false === $encoded) {
                    return null;
                }

                if (!$first_row) {
                    $json .= ',';
                }
                $json .= $encoded;
                $first_row = false;
                $last_id   = (int) $row['id'];
            }

            $count = is_array($rows) ? count($rows) : 0;
        } while ($count === $limit);

        $json .= ']';
    }

    $json .= '}}';

    return $json;
}

/**
 * Write a JSON payload inside the uploads folder through WP_Filesystem.
 *
 * @return true|WP_Error
 */
function simplekitmailing_write_backup_json($json, $path = '') {
    global $wp_filesystem;

    if (!is_string($json) || $json === '') {
        return new WP_Error('skm_backup_write', __('The backup could not be generated.', 'simplekitmailing'));
    }

    if ($path === '') {
        simplekitmailing_ensure_backup_dir();
        $path = simplekitmailing_backup_file_path();
    }

    if ($path === '') {
        return new WP_Error('skm_backup_write', __('Could not initialize the WordPress filesystem.', 'simplekitmailing'));
    }

    if (!function_exists('WP_Filesystem')) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }
    if (!$wp_filesystem && !WP_Filesystem()) {
        return new WP_Error('skm_backup_write', __('Could not initialize the WordPress filesystem.', 'simplekitmailing'));
    }

    if (!$wp_filesystem->put_contents($path, $json, FS_CHMOD_FILE)) {
        return new WP_Error('skm_backup_write', __('Could not create the backup file in the uploads folder.', 'simplekitmailing'));
    }

    return true;
}

/**
 * Snapshot used by the deactivation hook.
 */
function simplekitmailing_write_deactivation_backup() {
    $json = simplekitmailing_build_backup_json();
    if ($json === null) {
        return false;
    }

    $result = simplekitmailing_write_backup_json($json);

    return !is_wp_error($result);
}

/**
 * Restore the snapshot left by a previous deactivation.
 */
function simplekitmailing_import_from_backup_file() {
    $path = simplekitmailing_backup_file_path();

    if ($path === '' || !is_readable($path)) {
        // Fall back to the public snapshot written by 1.4.1 and older.
        $path = simplekitmailing_legacy_backup_file_path();
    }

    if ($path === '' || !is_readable($path)) {
        return false;
    }

    $size = filesize($path);
    if ($size === false || $size <= 0 || $size > SIMPLEKITMAILING_BACKUP_MAX_BYTES) {
        return false;
    }

    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
    $contents = file_get_contents($path);
    if ($contents === false || $contents === '') {
        return false;
    }

    $data = json_decode($contents, true);
    if (json_last_error() !== JSON_ERROR_NONE || !simplekitmailing_validate_backup($data)) {
        return false;
    }

    $imported = simplekitmailing_import_backup($data);

    if (!is_wp_error($imported)) {
        wp_delete_file($path);
        return true;
    }

    return false;
}

/**
 * Validate the backup envelope.
 */
function simplekitmailing_validate_backup($data) {
    if (!is_array($data)) {
        return false;
    }
    if (!isset($data['namespace']) || $data['namespace'] !== 'simplekitmailing') {
        return false;
    }
    if (!isset($data['tables']) || !is_array($data['tables'])) {
        return false;
    }
    return true;
}

/**
 * Column whitelist per table.
 *
 * @return array<string, string[]>
 */
function simplekitmailing_backup_columns() {
    return [
        'sm_lists'       => ['id', 'name', 'description', 'settings', 'created_at'],
        'sm_subscribers' => ['id', 'list_id', 'email', 'name', 'phone', 'ip', 'created_at'],
        'sm_removed'     => ['id', 'list_id', 'email', 'created_at'],
        'sm_messages'    => ['id', 'list_id', 'subject', 'content', 'created_at', 'status', 'total', 'sent', 'last_sent_at', 'last_subscriber_id'],
        'sm_pending'     => ['id', 'list_id', 'email', 'name', 'phone', 'ip', 'activation_code', 'created_at'],
    ];
}

/**
 * Whitelist and sanitize one row.
 *
 * @return array|null
 */
function simplekitmailing_sanitize_backup_row($table_key, $row) {
    if (!is_array($row)) {
        return null;
    }

    $columns = simplekitmailing_backup_columns();

    if (!isset($columns[$table_key])) {
        return null;
    }

    $clean = [];

    foreach ($columns[$table_key] as $column) {
        $value = isset($row[$column]) ? $row[$column] : null;
        $clean[$column] = simplekitmailing_sanitize_backup_value($table_key, $column, $value);
    }

    if (in_array($table_key, ['sm_subscribers', 'sm_removed', 'sm_pending'], true)) {
        if (!is_email($clean['email'])) {
            return null;
        }
    }

    if (isset($clean['created_at']) && $clean['created_at'] === '') {
        $clean['created_at'] = current_time('mysql');
    }

    if ($table_key === 'sm_messages' && !in_array($clean['status'], ['draft', 'active', 'paused', 'cancelled', 'completed'], true)) {
        $clean['status'] = 'draft';
    }

    return $clean;
}

/**
 * Sanitize one column value.
 *
 * @return mixed
 */
function simplekitmailing_sanitize_backup_value($table_key, $column, $value) {
    if ($value === null) {
        return in_array($column, ['last_sent_at'], true) ? null : '';
    }

    if (in_array($column, ['id', 'list_id', 'total', 'sent', 'last_subscriber_id'], true)) {
        return absint($value);
    }

    if ($column === 'email') {
        return sanitize_email((string) $value);
    }

    if ($column === 'ip') {
        return filter_var((string) $value, FILTER_VALIDATE_IP) ? (string) $value : '';
    }

    if ($column === 'settings') {
        $decoded = json_decode((string) $value, true);

        return is_array($decoded) ? wp_json_encode($decoded) : '{}';
    }

    if ($column === 'description') {
        return sanitize_textarea_field((string) $value);
    }

    if ($column === 'content') {
        return wp_kses_post((string) $value);
    }

    return sanitize_text_field((string) $value);
}

/**
 * Validate and normalize every row before touching the database.
 *
 * @return array<string, array>
 */
function simplekitmailing_prepare_backup_tables($data) {
    $prepared = [];

    foreach (array_keys(simplekitmailing_backup_columns()) as $key) {
        $prepared[$key] = [];
        $rows = isset($data['tables'][$key]) && is_array($data['tables'][$key]) ? $data['tables'][$key] : [];

        foreach ($rows as $row) {
            $clean = simplekitmailing_sanitize_backup_row($key, $row);
            if ($clean !== null) {
                $prepared[$key][] = $clean;
            }
        }
    }

    return $prepared;
}

/**
 * Import a validated backup atomically.
 *
 * @return true|WP_Error
 */
function simplekitmailing_import_backup($data) {
    global $wpdb;

    if (!simplekitmailing_validate_backup($data)) {
        return new WP_Error('skm_invalid_backup', __('Invalid backup file. The file structure does not match the expected format.', 'simplekitmailing'));
    }

    $prepared = simplekitmailing_prepare_backup_tables($data);
    $tables   = simplekitmailing_backup_tables();
    $has_rows = false;

    foreach ($prepared as $rows) {
        if (!empty($rows)) {
            $has_rows = true;
            break;
        }
    }

    if (!$has_rows) {
        return new WP_Error('skm_empty_backup', __('This backup does not contain any records.', 'simplekitmailing'));
    }

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->query('START TRANSACTION');

    foreach ($tables as $key => $table) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $deleted = $wpdb->query($wpdb->prepare('DELETE FROM %i', $table));

        if ($deleted === false) {
            $wpdb->query('ROLLBACK');
            return new WP_Error('skm_import_failed', __('The current data could not be replaced.', 'simplekitmailing'));
        }

        foreach ($prepared[$key] as $row) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
            $inserted = $wpdb->insert($table, $row);
            if ($inserted === false) {
                $wpdb->query('ROLLBACK');
                return new WP_Error('skm_import_failed', __('The backup could not be imported. The current data was kept.', 'simplekitmailing'));
            }
        }
    }

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->query('COMMIT');

    return true;
}

// ---------------------------------------------------------------------------
// On-demand backup of the Backup page
// ---------------------------------------------------------------------------
function simplekitmailing_create_download_backup() {
    $json = simplekitmailing_build_backup_json();
    if ($json === null) {
        return new WP_Error('skm_backup_write', __('The backup could not be generated.', 'simplekitmailing'));
    }

    $dir = simplekitmailing_ensure_backup_dir();
    if ($dir === '' || !is_dir($dir)) {
        return new WP_Error('skm_backup_write', __('Could not create the backup folder.', 'simplekitmailing'));
    }

    $previous = simplekitmailing_download_backup_path();
    if ($previous !== '') {
        wp_delete_file($previous);
    }

    $path = trailingslashit($dir) . 'backup-' . wp_generate_password(24, false, false) . '.json';
    $written = simplekitmailing_write_backup_json($json, $path);

    if (is_wp_error($written)) {
        return $written;
    }

    update_option('simplekitmailing_backup_download', $path, false);

    return $path;
}

function simplekitmailing_download_backup_path() {
    $stored = (string) get_option('simplekitmailing_backup_download', '');

    if ($stored === '' || !is_file($stored)) {
        return '';
    }

    $dir  = realpath(simplekitmailing_backup_dir_path());
    $file = realpath($stored);

    if (!$dir || !$file) {
        return '';
    }

    if (strpos(wp_normalize_path($file), trailingslashit(wp_normalize_path($dir))) !== 0) {
        return '';
    }

    return $file;
}

function simplekitmailing_delete_download_backup($path = '') {
    if ($path === '') {
        $path = simplekitmailing_download_backup_path();
    }
    if ($path !== '' && is_file($path)) {
        wp_delete_file($path);
    }
    delete_option('simplekitmailing_backup_download');
}

// ---------------------------------------------------------------------------
// Page: Backup
// ---------------------------------------------------------------------------
function simplekitmailing_page_backup() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Access denied.', 'simplekitmailing'));
    }

    $msg  = '';
    $type = 'success';

    if (isset($_POST['action']) && $_POST['action'] === 'export_backup'
        && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'] ?? '')), 'simplekitmailing_backup_export')
    ) {
        $result = simplekitmailing_create_download_backup();

        if (is_wp_error($result)) {
            $msg  = $result->get_error_message();
            $type = 'error';
        } else {
            wp_safe_redirect(wp_nonce_url(
                admin_url('admin-post.php?action=simplekitmailing_download_backup'),
                'simplekitmailing_download_backup'
            ));
            exit;
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'import_backup'
        && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'] ?? '')), 'simplekitmailing_backup_import')
    ) {
        if (!isset($_POST['sm_confirm_import'])) {
            $msg  = __('Please confirm that the current data will be replaced.', 'simplekitmailing');
            $type = 'error';
        } elseif (!isset($_FILES['backup_file']['error'], $_FILES['backup_file']['tmp_name'])
            || (int) $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK
        ) {
            $msg  = __('Error uploading the backup file.', 'simplekitmailing');
            $type = 'error';
        } else {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- internal PHP temporary path.
            $tmp_path  = $_FILES['backup_file']['tmp_name'];
            $file_size = is_string($tmp_path) ? filesize($tmp_path) : false;

            if (!is_string($tmp_path) || $tmp_path === '' || !is_uploaded_file($tmp_path)) {
                $msg  = __('Error uploading the backup file.', 'simplekitmailing');
                $type = 'error';
            } elseif ($file_size === false || $file_size <= 0) {
                $msg  = __('The backup file is empty.', 'simplekitmailing');
                $type = 'error';
            } elseif ($file_size > SIMPLEKITMAILING_BACKUP_MAX_BYTES) {
                $msg  = __('The backup file is larger than the allowed limit.', 'simplekitmailing');
                $type = 'error';
            } else {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
                $contents = file_get_contents($tmp_path);
                $data     = json_decode((string) $contents, true);
                $imported = simplekitmailing_import_backup($data);

                if (is_wp_error($imported)) {
                    $msg  = $imported->get_error_message();
                    $type = 'error';
                } else {
                    $msg  = __('Backup imported successfully. All previous data has been replaced.', 'simplekitmailing');
                    $type = 'success';
                }
            }
        }
    }

    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Backup', 'simplekitmailing'); ?></h1>

        <?php if ($msg) : ?>
            <div class="notice notice-<?php echo esc_attr($type); ?> is-dismissible">
                <p><?php echo esc_html($msg); ?></p>
            </div>
        <?php endif; ?>

        <h2><?php esc_html_e('Export Backup', 'simplekitmailing'); ?></h2>
        <p><?php esc_html_e('Download a JSON backup containing all mailing lists, subscribers, removed e-mails, pending confirmations and messages. The download starts automatically and the file is removed from the server afterwards.', 'simplekitmailing'); ?></p>
        <form method="post" action="">
            <?php wp_nonce_field('simplekitmailing_backup_export', '_wpnonce'); ?>
            <input type="hidden" name="action" value="export_backup" />
            <input type="submit" class="button button-primary" value="<?php esc_attr_e('Export Backup', 'simplekitmailing'); ?>" />
        </form>

        <hr />

        <h2><?php esc_html_e('Import Backup', 'simplekitmailing'); ?></h2>
        <p><?php esc_html_e('Upload a previously exported JSON backup file to restore your data.', 'simplekitmailing'); ?></p>
        <p><strong><?php esc_html_e('Warning:', 'simplekitmailing'); ?></strong> <?php esc_html_e('All current data will be replaced by the data from the backup file. This action cannot be undone.', 'simplekitmailing'); ?></p>
        <form method="post" action="" enctype="multipart/form-data"
              onsubmit="return confirm('<?php echo esc_js(__('Are you sure? All current data will be replaced by the backup data.', 'simplekitmailing')); ?>');">
            <?php wp_nonce_field('simplekitmailing_backup_import', '_wpnonce'); ?>
            <input type="hidden" name="action" value="import_backup" />
            <input type="file" name="backup_file" accept=".json,application/json" required />
            <p>
                <label>
                    <input type="checkbox" name="sm_confirm_import" value="1" required />
                    <?php esc_html_e('I understand that the current lists, subscribers and messages will be replaced.', 'simplekitmailing'); ?>
                </label>
            </p>
            <input type="submit" class="button" value="<?php esc_attr_e('Import Backup', 'simplekitmailing'); ?>" />
        </form>
    </div>
    <?php
}

// ---------------------------------------------------------------------------
// Download backup file via admin-post.php
// ---------------------------------------------------------------------------
add_action('admin_post_simplekitmailing_download_backup', 'simplekitmailing_download_backup_handler');

function simplekitmailing_download_backup_handler() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Access denied.', 'simplekitmailing'));
    }

    check_admin_referer('simplekitmailing_download_backup');

    $filepath = simplekitmailing_download_backup_path();

    if ($filepath === '') {
        wp_die(esc_html__('Backup file not found. Please generate a new backup.', 'simplekitmailing'), '', ['response' => 404]);
    }

    $size = filesize($filepath);
    if ($size === false) {
        wp_die(esc_html__('Backup file not found. Please generate a new backup.', 'simplekitmailing'), '', ['response' => 404]);
    }

    while (ob_get_level()) {
        ob_end_clean();
    }

    nocache_headers();
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="simplekitmailing-backup-' . gmdate('Ymd-His') . '.json"');
    header('Content-Length: ' . $size);
    header('X-Content-Type-Options: nosniff');
    header('X-Robots-Tag: noindex, nofollow', true);

    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
    readfile($filepath);

    simplekitmailing_delete_download_backup($filepath);
    exit;
}

// ---------------------------------------------------------------------------
// Page: Donate
// ---------------------------------------------------------------------------
function simplekitmailing_page_donate() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Access denied.', 'simplekitmailing'));
    }
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Donate', 'simplekitmailing'); ?></h1>

        <div class="notice notice-info">
            <p><?php esc_html_e('This is a free plugin. If you find its features useful, please consider making a donation of any amount to its creator, Lucas Junqueira. To do so, use the form below to donate via PayPal.', 'simplekitmailing'); ?></p>
        </div>

        <div style="margin-top:30px;max-width:400px;">
            <form action="https://www.paypal.com/donate" method="post" target="_blank">
                <input type="hidden" name="business" value="chokito76@gmail.com" />
                <input type="hidden" name="item_name" value="Donation to Lucas Santos Junqueira" />
                <input type="hidden" name="currency_code" value="USD" />
                <input type="hidden" name="no_note" value="0" />
                <input type="image" src="https://www.paypalobjects.com/en_US/i/btn/btn_donateCC_LG.gif" border="0" name="submit" title="PayPal - The safer, easier way to pay online!" alt="<?php esc_attr_e('Donate with PayPal button', 'simplekitmailing'); ?>" />
            </form>
        </div>

        <hr />

        <p><?php esc_html_e('Thank you for your support!', 'simplekitmailing'); ?></p>
    </div>
    <?php
}

// ---------------------------------------------------------------------------
// Donation dismissible notice (shown on main plugin page after activation)
// ---------------------------------------------------------------------------
add_action('admin_notices', 'simplekitmailing_donation_notice');

function simplekitmailing_donation_notice() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $screen = get_current_screen();
    if (!$screen || strpos($screen->id, 'simplekitmailing') === false) {
        return;
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- admin page detection.
    if (!isset($_GET['page']) || $_GET['page'] !== 'simplekitmailing') {
        return;
    }
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- admin page detection.
    if (isset($_GET['action'])) {
        return;
    }

    $user_id = get_current_user_id();
    if (get_user_meta($user_id, 'simplekitmailing_dismiss_donation', true)) {
        return;
    }
    ?>
    <div class="notice notice-info is-dismissible" id="simplekitmailing-donation-notice">
        <p>
            <?php esc_html_e('This is a free plugin. If you find its features useful, please consider making a donation of any amount to its creator. To do so, Please access the Donate sub menu.', 'simplekitmailing'); ?>
            <a href="<?php echo esc_url(admin_url('admin.php?page=simplekitmailing-donate')); ?>" class="button button-small" style="margin-left:10px;">
                <?php esc_html_e('Donate', 'simplekitmailing'); ?>
            </a>
        </p>
    </div>
    <?php
}

// ---------------------------------------------------------------------------
// AJAX: dismiss donation notice permanently
// ---------------------------------------------------------------------------
add_action('wp_ajax_simplekitmailing_dismiss_donation', 'simplekitmailing_ajax_dismiss_donation');

function simplekitmailing_ajax_dismiss_donation() {
    check_ajax_referer('simplekitmailing_dismiss_donation');
    if (!current_user_can('manage_options')) {
        wp_send_json_error();
    }
    update_user_meta(get_current_user_id(), 'simplekitmailing_dismiss_donation', 1);
    wp_send_json_success();
}
