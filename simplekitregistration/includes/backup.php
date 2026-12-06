<?php
defined('ABSPATH') or exit;

// ---------------------------------------------------------------------------
// Backup format
//
//   simplekitregistration-backup.zip
//     ├── simplekitregistration-backup.json   (plugin tables)
//     └── simplekitregistration/...           (uploaded files)
//
// A plain JSON file is also accepted on import for backwards compatibility.
// ---------------------------------------------------------------------------

/**
 * Directory that stores the backup archives.
 *
 * It lives inside the plugin uploads tree, which carries the .htaccess and
 * index.php protection written by simplekitregistration_ensure_uploads_root(),
 * so the archives are never publicly downloadable.
 */
function simplekitregistration_backup_dir_path() {
    return trailingslashit(simplekitregistration_uploads_root_path()) . 'backups';
}

/**
 * Create the backup directory and its protection files.
 *
 * @return string Directory path.
 */
function simplekitregistration_ensure_backup_dir() {
    simplekitregistration_ensure_uploads_root();

    $dir = simplekitregistration_backup_dir_path();
    if (!is_dir($dir)) {
        wp_mkdir_p($dir);
    }
    simplekitregistration_protect_dir($dir);
    simplekitregistration_deny_direct_access($dir);

    return $dir;
}

function simplekitregistration_backup_file_path() {
    return trailingslashit(simplekitregistration_backup_dir_path()) . 'simplekitregistration-backup.zip';
}

function simplekitregistration_backup_json_path() {
    return trailingslashit(simplekitregistration_backup_dir_path()) . 'simplekitregistration-backup.json';
}

function simplekitregistration_backup_json_name() {
    return 'simplekitregistration-backup.json';
}

/**
 * Legacy locations (public uploads root) used before 1.4.2.
 *
 * @return string[]
 */
function simplekitregistration_legacy_backup_paths() {
    $upload_dir = wp_upload_dir();

    return [
        trailingslashit($upload_dir['basedir']) . 'simplekitregistration-backup.zip',
        trailingslashit($upload_dir['basedir']) . 'simplekitregistration-backup.json',
    ];
}

// ---------------------------------------------------------------------------
// Export / import of the plugin tables
// ---------------------------------------------------------------------------
function simplekitregistration_export_backup_data() {
    global $wpdb;

    $tables = [
        'skr_forms'      => simplekitregistration_forms_table(),
        'skr_entries'    => simplekitregistration_entries_table(),
        'skr_evaluators' => simplekitregistration_evaluators_table(),
        'skr_messages'   => simplekitregistration_messages_table(),
    ];

    $data = [
        'version'     => SIMPLEKITREGISTRATION_VERSION,
        'exported_at' => current_time('mysql'),
        'namespace'   => 'simplekitregistration',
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
 * Columns accepted for each table. Anything else is dropped on import.
 *
 * @return array<string, string[]>
 */
function simplekitregistration_backup_columns() {
    return [
        'skr_forms'      => ['id', 'title', 'code', 'thank_you_message', 'submit_text', 'fields_json', 'created_at', 'updated_at'],
        'skr_entries'    => ['id', 'form_id', 'data_json', 'ip', 'created_at'],
        'skr_evaluators' => ['id', 'email', 'password_hash', 'forms_json', 'created_at', 'updated_at'],
        'skr_messages'   => ['id', 'entry_id', 'form_id', 'author_type', 'author_name', 'author_email', 'message', 'created_at'],
    ];
}

/**
 * Validate the backup payload before touching the database.
 *
 * @param mixed $data Decoded JSON payload.
 * @return bool
 */
function simplekitregistration_validate_backup($data) {
    if (!is_array($data)) {
        return false;
    }
    if (!isset($data['namespace']) || $data['namespace'] !== 'simplekitregistration') {
        return false;
    }
    if (!isset($data['tables']) || !is_array($data['tables'])) {
        return false;
    }

    $columns = simplekitregistration_backup_columns();

    foreach ($data['tables'] as $key => $rows) {
        if (!isset($columns[$key]) || !is_array($rows)) {
            return false;
        }
        if (count($rows) > 100000) {
            return false;
        }
        foreach ($rows as $row) {
            if (!is_array($row) || array_diff(array_keys($row), $columns[$key])) {
                return false;
            }
        }
    }

    return true;
}

/**
 * Keep only the known columns of a table and normalize every value to a string.
 *
 * @param string $table_key Table key (skr_forms, skr_entries, …).
 * @param array  $row       Raw row from the backup file.
 * @return array
 */
function simplekitregistration_sanitize_backup_row($table_key, $row) {
    $columns = simplekitregistration_backup_columns();

    if (!isset($columns[$table_key]) || !is_array($row)) {
        return [];
    }

    $clean = [];
    foreach ($columns[$table_key] as $column) {
        if (array_key_exists($column, $row)) {
            $clean[$column] = is_scalar($row[$column]) ? (string) $row[$column] : '';
        }
    }

    return $clean;
}

/**
 * Import a backup payload inside a transaction.
 *
 * The current data is only replaced when every row is inserted successfully;
 * otherwise the transaction is rolled back and the site keeps its data.
 *
 * @param mixed $data Decoded JSON payload.
 * @return bool
 */
function simplekitregistration_import_backup($data) {
    global $wpdb;

    if (!simplekitregistration_validate_backup($data)) {
        return false;
    }

    $tables = [
        'skr_forms'      => simplekitregistration_forms_table(),
        'skr_entries'    => simplekitregistration_entries_table(),
        'skr_evaluators' => simplekitregistration_evaluators_table(),
        'skr_messages'   => simplekitregistration_messages_table(),
    ];

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->query('START TRANSACTION');

    foreach (['skr_messages', 'skr_entries', 'skr_evaluators', 'skr_forms'] as $key) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->query($wpdb->prepare('DELETE FROM %i', $tables[$key]));
        if ($wpdb->last_error !== '') {
            $wpdb->query('ROLLBACK');
            return false;
        }
    }

    // Parents first so foreign-key-like ordering stays consistent.
    foreach (['skr_forms', 'skr_evaluators', 'skr_entries', 'skr_messages'] as $key) {
        $rows = isset($data['tables'][$key]) && is_array($data['tables'][$key]) ? $data['tables'][$key] : [];

        foreach ($rows as $row) {
            $clean = simplekitregistration_sanitize_backup_row($key, $row);
            if (empty($clean)) {
                continue;
            }

            $formats = array_fill(0, count($clean), '%s');
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $inserted = $wpdb->insert($tables[$key], $clean, $formats);

            if ($inserted === false) {
                $wpdb->query('ROLLBACK');
                return false;
            }
        }
    }

    $wpdb->query('COMMIT');

    return true;
}

// ---------------------------------------------------------------------------
// ZIP creation
// ---------------------------------------------------------------------------
/**
 * Add a directory tree to a ZIP archive.
 *
 * @param ZipArchive $zip           Open archive.
 * @param string     $dir           Directory to add.
 * @param string     $local_prefix  Prefix inside the archive.
 * @param string[]   $excluded      Real paths that must not be added.
 */
function simplekitregistration_zip_add_dir($zip, $dir, $local_prefix, $excluded = []) {
    $items = scandir($dir);
    if (!is_array($items)) {
        return;
    }

    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $path  = trailingslashit($dir) . $item;
        $local = $local_prefix . '/' . $item;

        // Never include the backup folder inside its own archive.
        if (!empty($excluded) && in_array(realpath($path), $excluded, true)) {
            continue;
        }

        if (is_dir($path)) {
            simplekitregistration_zip_add_dir($zip, $path, $local, $excluded);
        } else {
            $zip->addFile($path, $local);
        }
    }
}

/**
 * Create the ZIP backup in the uploads directory.
 *
 * @return string|false Path to the backup file, or false on failure.
 */
function simplekitregistration_create_backup_zip() {
    $json = wp_json_encode(
        simplekitregistration_export_backup_data(),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    );

    $dir = simplekitregistration_ensure_backup_dir();

    if (!class_exists('ZipArchive')) {
        $fallback = simplekitregistration_backup_json_path();
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
        return file_put_contents($fallback, $json) !== false ? $fallback : false;
    }

    $path = simplekitregistration_backup_file_path();
    $zip  = new ZipArchive();
    if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        return false;
    }

    $zip->addFromString(simplekitregistration_backup_json_name(), $json);

    $root = simplekitregistration_uploads_root_path();
    if (is_dir($root)) {
        $excluded   = [];
        $backup_dir = realpath($dir);
        if ($backup_dir !== false) {
            $excluded[] = $backup_dir;
        }
        simplekitregistration_zip_add_dir($zip, $root, 'simplekitregistration', $excluded);
    }

    $zip->close();
    return $path;
}

// ---------------------------------------------------------------------------
// Individual (per form) backup: ZIP with a CSV of responses + messages and the
// complete upload folder of the form. Export only (no import).
// ---------------------------------------------------------------------------
function simplekitregistration_form_backup_file_path($code) {
    simplekitregistration_ensure_backup_dir();

    $code = simplekitregistration_sanitize_code($code);
    if ($code === '') {
        $code = 'form';
    }

    return trailingslashit(simplekitregistration_backup_dir_path()) . 'simplekitregistration-' . $code . '-backup.zip';
}

/**
 * Build a single CSV spreadsheet with all responses of a form and all the
 * messages sent about them.
 *
 * Rows are typed: "Response" rows carry the submitted values, "Message" rows
 * carry the author and the text of a message, always referring to the response
 * ID. The file uses ";" as separator and a UTF-8 BOM so it opens in Excel.
 */
/**
 * Encode a single CSV row using ";" as the separator.
 *
 * The row is built as a plain string so the plugin does not need direct PHP
 * filesystem or stream calls to generate the spreadsheet.
 */
/**
 * Neutralize a value before writing it to a spreadsheet.
 *
 * Excel, LibreOffice and Google Sheets execute cells that start with "=",
 * "+", "-" or "@", so those values are prefixed with a single quote.
 *
 * @param mixed $value Raw cell value.
 * @return string
 */
function simplekitregistration_csv_cell($value) {
    if (is_array($value)) {
        $value = implode(', ', array_map('strval', $value));
    }

    $value = (string) $value;
    if ($value === '') {
        return '';
    }

    if (in_array(substr($value, 0, 1), ['=', '+', '-', '@', "\t", "\r"], true)) {
        $value = "'" . $value;
    }

    return $value;
}

function simplekitregistration_csv_row_line($values) {
    $cells = [];
    foreach ($values as $value) {
        $value = simplekitregistration_csv_cell($value);
        if (strpbrk($value, ";\"\r\n") !== false) {
            $value = '"' . str_replace('"', '""', $value) . '"';
        }
        $cells[] = $value;
    }
    return implode(';', $cells) . "\r\n";
}

function simplekitregistration_build_form_backup_csv($form) {
    global $wpdb;

    $fields = json_decode($form->fields_json, true) ?: [];

    // UTF-8 BOM so the file opens correctly in Excel.
    $csv = chr(0xEF) . chr(0xBB) . chr(0xBF);

    $header = [
        simplekitregistration_spreadsheet_text('backup_record'),
        simplekitregistration_spreadsheet_text('backup_response_id'),
    ];
    foreach ($fields as $field) {
        $header[] = $field['label'] ?? ($field['name'] ?? '');
    }
    $header[] = simplekitregistration_spreadsheet_text('backup_ip');
    $header[] = simplekitregistration_spreadsheet_text('backup_datetime_response');
    $header[] = simplekitregistration_spreadsheet_text('backup_message_author');
    $header[] = simplekitregistration_spreadsheet_text('backup_message_email');
    $header[] = simplekitregistration_spreadsheet_text('backup_message_text');
    $header[] = simplekitregistration_spreadsheet_text('backup_datetime_message');
    $csv .= simplekitregistration_csv_row_line($header);

    $entries_table  = simplekitregistration_entries_table();
    $messages_table = simplekitregistration_messages_table();

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
    $entries = $wpdb->get_results($wpdb->prepare(
        'SELECT * FROM %i WHERE form_id = %d ORDER BY created_at ASC, id ASC',
        $entries_table,
        (int) $form->id
    ));

    foreach ($entries as $entry) {
        $data = json_decode($entry->data_json, true) ?: [];

        $row = [simplekitregistration_spreadsheet_text('backup_row_response'), $entry->id];
        foreach ($fields as $field) {
            $name  = $field['name'] ?? '';
            $value = $data[$name] ?? '';
            if (simplekitregistration_is_file_value($value)) {
                // The file is included in this ZIP, so the cell points to its
                // path inside the archive instead of a public URL.
                $row[] = 'uploads/' . ltrim($value['subpath'], '/');
            } elseif (is_array($value)) {
                $row[] = implode(', ', $value);
            } else {
                $row[] = (string) $value;
            }
        }
        $row[] = $entry->ip;
        $row[] = $entry->created_at;
        $row[] = '';
        $row[] = '';
        $row[] = '';
        $row[] = '';
        $csv .= simplekitregistration_csv_row_line($row);

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
        $messages = $wpdb->get_results($wpdb->prepare(
            'SELECT * FROM %i WHERE entry_id = %d ORDER BY created_at ASC, id ASC',
            $messages_table,
            (int) $entry->id
        ));

        foreach ($messages as $message) {
            $row = [simplekitregistration_spreadsheet_text('backup_row_message'), $entry->id];
            foreach ($fields as $field) {
                $row[] = '';
            }
            $row[] = '';
            $row[] = '';
            $row[] = ($message->author_name !== '') ? $message->author_name : $message->author_email;
            $row[] = $message->author_email;
            $row[] = $message->message;
            $row[] = $message->created_at;
            $csv .= simplekitregistration_csv_row_line($row);
        }
    }

    return $csv;
}

/**
 * Create the ZIP backup of a single form.
 *
 * @return string|false Path to the ZIP file, or false on failure.
 */
function simplekitregistration_create_form_backup_zip($form_id) {
    $form = simplekitregistration_get_form($form_id);
    if (!$form || !class_exists('ZipArchive')) {
        return false;
    }

    $path = simplekitregistration_form_backup_file_path($form->code);
    $zip  = new ZipArchive();
    if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        return false;
    }

    $zip->addFromString($form->code . '.csv', simplekitregistration_build_form_backup_csv($form));

    // Complete upload folder of the form (files of all responses).
    $form_dir = simplekitregistration_form_dir_path($form->code);
    if (is_dir($form_dir)) {
        simplekitregistration_zip_add_dir($zip, $form_dir, 'uploads/' . $form->code);
    }

    $zip->close();
    return $path;
}

/**
 * Check whether an archive entry may be extracted.
 *
 * Only the plugin uploads tree is accepted, traversal is rejected and
 * executable/script-capable extensions are never restored.
 *
 * @param string $name Entry name inside the archive.
 * @return bool
 */
function simplekitregistration_is_safe_backup_entry($name) {
    if (!is_string($name) || $name === '' || strpos($name, '..') !== false || strpos($name, '\\') !== false) {
        return false;
    }

    if (strpos($name, 'simplekitregistration/') !== 0) {
        return false;
    }

    // Skip directories and executable/script-capable files.
    if (substr($name, -1) === '/') {
        return true;
    }

    return !simplekitregistration_has_blocked_extension($name);
}

/**
 * Import a backup file (ZIP or JSON).
 *
 * The database payload is validated and imported before the documents are
 * extracted, so a corrupt archive never replaces the current files.
 *
 * @param string $path Local file path.
 * @return bool
 */
function simplekitregistration_import_backup_file($path) {
    if (!is_string($path) || $path === '' || !file_exists($path) || !is_readable($path)) {
        return false;
    }

    $extension = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));

    if ($extension === 'json') {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_get_contents
        $contents = file_get_contents($path);
        $data     = json_decode((string) $contents, true);

        return simplekitregistration_import_backup($data);
    }

    if (!class_exists('ZipArchive')) {
        return false;
    }

    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        return false;
    }

    $json = $zip->getFromName(simplekitregistration_backup_json_name());
    if ($json === false) {
        $zip->close();
        return false;
    }

    $data = json_decode($json, true);
    if (!simplekitregistration_validate_backup($data)) {
        $zip->close();
        return false;
    }

    if (!simplekitregistration_import_backup($data)) {
        $zip->close();
        return false;
    }

    // Extract only validated entries of the plugin's own uploads folder.
    $entries = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = $zip->getNameIndex($i);
        if (simplekitregistration_is_safe_backup_entry($name)) {
            $entries[] = $name;
        }
    }

    $upload_dir = wp_upload_dir();
    if (!empty($entries)) {
        $zip->extractTo($upload_dir['basedir'], $entries);
    }

    $zip->close();

    simplekitregistration_ensure_uploads_root();

    return true;
}

// ---------------------------------------------------------------------------
// Download handler
// ---------------------------------------------------------------------------
add_action('admin_post_simplekitregistration_download_backup', 'simplekitregistration_download_backup_handler');

function simplekitregistration_download_backup_handler() {
    if (!isset($_GET['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'simplekitregistration_download_backup')) {
        wp_die(esc_html__('Access denied.', 'simplekitregistration'));
    }
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Access denied.', 'simplekitregistration'));
    }

    $path = simplekitregistration_backup_file_path();
    if (!file_exists($path)) {
        $path = simplekitregistration_backup_json_path();
    }

    simplekitregistration_stream_backup_file(
        $path,
        strtolower((string) pathinfo($path, PATHINFO_EXTENSION)) === 'zip' ? 'application/zip' : 'application/json'
    );
}

/**
 * Stream a backup file to the browser and remove it afterwards.
 *
 * The archive contains personal data, so no copy is left in the uploads
 * folder after the download.
 *
 * @param string $path      Absolute file path.
 * @param string $mime_type Response MIME type.
 * @return void
 */
function simplekitregistration_stream_backup_file($path, $mime_type) {
    if (!is_string($path) || $path === '' || !file_exists($path) || !is_readable($path)) {
        wp_die(esc_html__('Backup file not found. Please generate a new backup.', 'simplekitregistration'));
    }

    while (ob_get_level()) {
        ob_end_clean();
    }

    nocache_headers();
    header('Content-Type: ' . $mime_type . '; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . basename($path) . '"');
    header('Content-Length: ' . (string) filesize($path));

    readfile($path); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- streaming a validated local archive.

    if (strpos($path, simplekitregistration_backup_dir_path()) === 0) {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
        @unlink($path);
    }

    exit;
}

// ---------------------------------------------------------------------------
// Download handler: individual form backup
// ---------------------------------------------------------------------------
add_action('admin_post_simplekitregistration_download_form_backup', 'simplekitregistration_download_form_backup_handler');

function simplekitregistration_download_form_backup_handler() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Access denied.', 'simplekitregistration'));
    }

    $form_id = isset($_GET['form_id']) ? (int) $_GET['form_id'] : 0;
    $nonce   = isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '';

    if ($form_id <= 0 || !wp_verify_nonce($nonce, 'simplekitregistration_download_form_backup_' . $form_id)) {
        wp_die(esc_html__('Access denied.', 'simplekitregistration'));
    }

    $form = simplekitregistration_get_form($form_id);
    if (!$form) {
        wp_die(esc_html__('Form not found.', 'simplekitregistration'));
    }

    $path = simplekitregistration_form_backup_file_path($form->code);
    if (!file_exists($path)) {
        $path = simplekitregistration_create_form_backup_zip($form_id);
    }
    if (!$path || !file_exists($path)) {
        wp_die(esc_html__('Unable to generate the backup file. The ZIP extension may not be available on this server.', 'simplekitregistration'));
    }

    simplekitregistration_stream_backup_file($path, 'application/zip');
}

// ---------------------------------------------------------------------------
// Page: Backup
// ---------------------------------------------------------------------------
function simplekitregistration_page_backup() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Access denied.', 'simplekitregistration'));
    }

    $msg  = '';
    $type = 'success';
    $download_url = '';
    $form_download_url = '';

    // Export
    if (
        isset($_POST['skr_action']) && sanitize_text_field(wp_unslash($_POST['skr_action'])) === 'export_backup'
        && isset($_POST['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), 'simplekitregistration_backup_export')
    ) {
        $created = simplekitregistration_create_backup_zip();
        if ($created === false) {
            $msg  = __('Failed to generate the backup file.', 'simplekitregistration');
            $type = 'error';
        } else {
            $download_url = wp_nonce_url(
                admin_url('admin-post.php?action=simplekitregistration_download_backup'),
                'simplekitregistration_download_backup'
            );
            $msg = __('Backup file generated successfully.', 'simplekitregistration');
        }
    }

    // Import
    if (
        isset($_POST['skr_action']) && sanitize_text_field(wp_unslash($_POST['skr_action'])) === 'import_backup'
        && isset($_POST['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), 'simplekitregistration_backup_import')
    ) {
        if (!isset($_FILES['backup_file']) || !isset($_FILES['backup_file']['error']) || (int) $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK) {
            $msg  = __('Error uploading the backup file.', 'simplekitregistration');
            $type = 'error';
        } else {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- internal PHP temporary path.
            $tmp = $_FILES['backup_file']['tmp_name'] ?? '';
            if ($tmp === '' || !simplekitregistration_import_backup_file($tmp)) {
                $msg  = __('Invalid backup file. The file structure does not match the expected format.', 'simplekitregistration');
                $type = 'error';
            } else {
                $msg  = __('Backup imported successfully. All previous data has been replaced.', 'simplekitregistration');
                $type = 'success';
            }
        }
    }

    // Individual backup of a single form (export only).
    if (
        isset($_POST['skr_action']) && sanitize_text_field(wp_unslash($_POST['skr_action'])) === 'export_form_backup'
        && isset($_POST['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), 'simplekitregistration_backup_export_form')
    ) {
        $form_id = isset($_POST['skr_form_id']) ? (int) $_POST['skr_form_id'] : 0;
        $created = $form_id > 0 ? simplekitregistration_create_form_backup_zip($form_id) : false;

        if ($created === false) {
            $msg  = __('Failed to generate the backup file. Make sure the ZIP extension is available on this server.', 'simplekitregistration');
            $type = 'error';
        } else {
            $form_download_url = wp_nonce_url(
                admin_url('admin-post.php?action=simplekitregistration_download_form_backup&form_id=' . $form_id),
                'simplekitregistration_download_form_backup_' . $form_id
            );
            $msg = __('Individual backup generated successfully.', 'simplekitregistration');
        }
    }

    $all_forms = simplekitregistration_get_all_forms();
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Backup', 'simplekitregistration'); ?></h1>

        <?php if ($msg !== '') : ?>
            <div class="notice notice-<?php echo esc_attr($type); ?> is-dismissible"><p><?php echo esc_html($msg); ?></p></div>
        <?php endif; ?>

        <h2><?php esc_html_e('Export backup', 'simplekitregistration'); ?></h2>
        <p><?php esc_html_e('Generate a ZIP file containing all the plugin data (forms, responses, messages and evaluators) and all uploaded files. The archive is stored in a protected folder and is removed from the server as soon as the download finishes.', 'simplekitregistration'); ?></p>
        <form method="post" action="">
            <?php wp_nonce_field('simplekitregistration_backup_export', '_wpnonce'); ?>
            <input type="hidden" name="skr_action" value="export_backup">
            <input type="submit" class="button button-primary" value="<?php echo esc_attr__('Export backup', 'simplekitregistration'); ?>">
        </form>

        <?php if ($download_url !== '') : ?>
            <p><a href="<?php echo esc_url($download_url); ?>" class="button" id="skr-download-backup-link" data-skr-auto-download="1"><?php esc_html_e('Download backup file', 'simplekitregistration'); ?></a></p>
        <?php endif; ?>

        <hr>

        <h2><?php esc_html_e('Import backup', 'simplekitregistration'); ?></h2>
        <p><strong><?php esc_html_e('Warning:', 'simplekitregistration'); ?></strong> <?php esc_html_e('All current plugin data will be replaced by the data from the backup file. Uploaded files are restored as well. This action cannot be undone.', 'simplekitregistration'); ?></p>
        <form method="post" action="" enctype="multipart/form-data" data-skr-confirm="<?php echo esc_attr__('Are you sure? All current data will be replaced by the backup data.', 'simplekitregistration'); ?>">
            <?php wp_nonce_field('simplekitregistration_backup_import', '_wpnonce'); ?>
            <input type="hidden" name="skr_action" value="import_backup">
            <input type="file" name="backup_file" accept=".zip,.json" required>
            <br><br>
            <input type="submit" class="button" value="<?php echo esc_attr__('Import backup', 'simplekitregistration'); ?>">
        </form>

        <hr>

        <h2><?php esc_html_e('Individual form backup', 'simplekitregistration'); ?></h2>
        <p><?php esc_html_e('Export a ZIP file with the selected form only. The ZIP contains a CSV spreadsheet with all the responses and all the messages of the form, plus the complete upload folder with the files of every response. This export cannot be imported back.', 'simplekitregistration'); ?></p>

        <?php if (empty($all_forms)) : ?>
            <p><?php esc_html_e('No forms found.', 'simplekitregistration'); ?></p>
        <?php else : ?>
            <form method="post" action="">
                <?php wp_nonce_field('simplekitregistration_backup_export_form', '_wpnonce'); ?>
                <input type="hidden" name="skr_action" value="export_form_backup">
                <select name="skr_form_id" required>
                    <option value=""><?php esc_html_e('-- Select form --', 'simplekitregistration'); ?></option>
                    <?php foreach ($all_forms as $the_form) : ?>
                        <option value="<?php echo (int) $the_form->id; ?>">
                            <?php echo esc_html($the_form->title . ' (' . $the_form->code . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="submit" class="button button-primary" value="<?php echo esc_attr__('Export form backup', 'simplekitregistration'); ?>">
            </form>

            <?php if ($form_download_url !== '') : ?>
                <p><a href="<?php echo esc_url($form_download_url); ?>" class="button" id="skr-download-form-backup-link" data-skr-auto-download="1"><?php esc_html_e('Download form backup', 'simplekitregistration'); ?></a></p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <?php
}
