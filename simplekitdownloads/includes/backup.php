<?php
defined('ABSPATH') or exit;

// ---------------------------------------------------------------------------
// Backup: settings + downloads + versions + statistics log.
//
// Uploaded binaries are not included in the JSON backup; URL based versions
// keep working because only the URL is stored.
//
// Two files can exist, both inside the protected folder:
//  - <uploads>/simplekitdownloads/backups/deactivation.json: snapshot written on
//    deactivation and restored on activation.
//  - <uploads>/simplekitdownloads/backups/backup-<random>.json: file generated
//    on demand by the Backup page. Only the administrator who generated it can
//    download it, and it is deleted after the download.
//
// The protected folder contains an .htaccess that denies direct access, so the
// JSON files are never reachable by URL.
// ---------------------------------------------------------------------------

define('SIMPLEKITDOWNLOADS_BACKUP_MAX_BYTES', 10 * 1024 * 1024);

/**
 * Snapshot restored on activation.
 */
function simplekitdownloads_backup_file_path() {
    $upload_dir = wp_upload_dir();

    if (!empty($upload_dir['error']) || empty($upload_dir['basedir'])) {
        return '';
    }

    return trailingslashit(simplekitdownloads_backup_dir_path()) . 'deactivation.json';
}

/**
 * Protected folder used by the on-demand backup of the Backup page.
 */
function simplekitdownloads_backup_dir_path() {
    return trailingslashit(simplekitdownloads_uploads_root_path()) . 'backups';
}

/**
 * Ensure the backup folder exists and cannot be browsed or served directly.
 */
function simplekitdownloads_ensure_backup_dir() {
    $dir = simplekitdownloads_backup_dir_path();

    if (!is_dir($dir)) {
        wp_mkdir_p($dir);
    }
    simplekitdownloads_protect_dir($dir);

    return $dir;
}

function simplekitdownloads_get_settings_export() {
    return [
        'button_text'         => simplekitdownloads_get_button_text(),
        'button_text_version' => simplekitdownloads_get_button_text_version(),
        'button_css'          => simplekitdownloads_get_button_css(),
        'record_ip'           => simplekitdownloads_record_ip() ? '1' : '0',
    ];
}

/**
 * Build the JSON backup payload.
 *
 * Table rows are fetched in chunks so a large statistics log does not exhaust
 * database memory before the payload is written.
 *
 * @return string|null JSON string, or null when encoding fails.
 */
function simplekitdownloads_build_backup_json() {
    global $wpdb;

    $tables = [
        'downloads' => simplekitdownloads_table('downloads'),
        'versions'  => simplekitdownloads_table('versions'),
        'log'       => simplekitdownloads_table('log'),
    ];

    $json  = '{"version":' . wp_json_encode(SIMPLEKITDOWNLOADS_VERSION);
    $json .= ',"exported_at":' . wp_json_encode(current_time('mysql'));
    $json .= ',"namespace":"simplekitdownloads"';
    $json .= ',"settings":' . wp_json_encode(simplekitdownloads_get_settings_export(), JSON_UNESCAPED_UNICODE);
    $json .= ',"tables":{';

    $first_table = true;

    foreach ($tables as $key => $table) {
        if (!$first_table) {
            $json .= ',';
        }
        $first_table = false;

        $json .= wp_json_encode($key) . ':[';

        $limit     = 500;
        $offset    = 0;
        $first_row = true;

        do {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
            $rows = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM %i ORDER BY id ASC LIMIT %d OFFSET %d",
                $table,
                $limit,
                $offset
            ), ARRAY_A);

            foreach ((array) $rows as $row) {
                if (!$first_row) {
                    $json .= ',';
                }
                $encoded = wp_json_encode($row, JSON_UNESCAPED_UNICODE);
                if (false === $encoded) {
                    return null;
                }
                $json .= $encoded;
                $first_row = false;
            }

            $count   = is_array($rows) ? count($rows) : 0;
            $offset += $limit;
        } while ($count === $limit);

        $json .= ']';
    }

    $json .= '}}';

    return $json;
}

/**
 * Write a JSON payload to a file inside the WordPress uploads folder.
 *
 * @param string $json JSON payload.
 * @param string $path Absolute destination path, empty for the model snapshot.
 * @return true|WP_Error
 */
function simplekitdownloads_write_backup_json($json, $path = '') {
    global $wp_filesystem;

    if (!is_string($json) || $json === '') {
        return new WP_Error('skd_backup_write', __('The backup could not be generated.', 'simplekitdownloads'));
    }

    if ($path === '') {
        $path = simplekitdownloads_backup_file_path();
    }

    $uploads = wp_upload_dir();
    if ($path === '' || !empty($uploads['error'])) {
        return new WP_Error('skd_backup_write', __('Could not initialize the WordPress filesystem.', 'simplekitdownloads'));
    }

    if (!function_exists('WP_Filesystem')) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }
    if (!$wp_filesystem && !WP_Filesystem()) {
        return new WP_Error('skd_backup_write', __('Could not initialize the WordPress filesystem.', 'simplekitdownloads'));
    }

    if (!$wp_filesystem->put_contents($path, $json, FS_CHMOD_FILE)) {
        return new WP_Error('skd_backup_write', __('Could not create the backup file in the uploads folder.', 'simplekitdownloads'));
    }

    return true;
}

/**
 * Snapshot used by the deactivation hook.
 *
 * @return bool True when the file was written.
 */
function simplekitdownloads_write_deactivation_backup() {
    $json = simplekitdownloads_build_backup_json();
    if ($json === null) {
        return false;
    }

    if (!is_dir(simplekitdownloads_ensure_backup_dir())) {
        return false;
    }

    $path = simplekitdownloads_backup_file_path();
    if ($path === '') {
        return false;
    }

    return !is_wp_error(simplekitdownloads_write_backup_json($json, $path));
}

/**
 * Restore the snapshot left by a previous deactivation, when present.
 *
 * @return bool True when a backup was imported.
 */
function simplekitdownloads_import_from_backup_file() {
    $path = simplekitdownloads_backup_file_path();
    if ($path === '' || !is_readable($path)) {
        return false;
    }

    $size = filesize($path);
    if ($size === false || $size <= 0 || $size > SIMPLEKITDOWNLOADS_BACKUP_MAX_BYTES) {
        return false;
    }

    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
    $contents = file_get_contents($path);
    if ($contents === false || $contents === '') {
        return false;
    }

    $data = json_decode($contents, true);
    if (json_last_error() !== JSON_ERROR_NONE || !simplekitdownloads_validate_backup($data)) {
        return false;
    }

    $imported = simplekitdownloads_import_backup($data);

    if (!is_wp_error($imported)) {
        wp_delete_file($path);
        return true;
    }

    return false;
}

/**
 * Validate the backup envelope.
 */
function simplekitdownloads_validate_backup($data) {
    if (!is_array($data)) {
        return false;
    }
    if (!isset($data['namespace']) || $data['namespace'] !== 'simplekitdownloads') {
        return false;
    }
    if (!isset($data['tables']) || !is_array($data['tables'])) {
        return false;
    }
    return true;
}

/**
 * Whitelist and sanitize one backup row before inserting it.
 */
function simplekitdownloads_sanitize_backup_row($table_key, $row) {
    if (!is_array($row)) {
        return null;
    }

    if ($table_key === 'downloads') {
        $id   = isset($row['id']) ? absint($row['id']) : 0;
        $name = isset($row['name']) ? sanitize_text_field((string) $row['name']) : '';
        $slug = isset($row['slug']) ? sanitize_title((string) $row['slug']) : '';

        if ($slug === '') {
            $slug = sanitize_title($name);
        }
        if ($slug === '') {
            $slug = 'download-' . $id;
        }

        return [
            'id'         => $id,
            'name'       => $name,
            'slug'       => $slug,
            'created_at' => isset($row['created_at']) ? sanitize_text_field((string) $row['created_at']) : current_time('mysql'),
            'updated_at' => isset($row['updated_at']) ? sanitize_text_field((string) $row['updated_at']) : current_time('mysql'),
        ];
    }

    if ($table_key === 'versions') {
        $label = isset($row['version']) ? sanitize_text_field((string) $row['version']) : '';
        $url   = isset($row['file_url']) ? esc_url_raw((string) $row['file_url']) : '';

        return [
            'id'           => isset($row['id']) ? absint($row['id']) : 0,
            'download_id'  => isset($row['download_id']) ? absint($row['download_id']) : 0,
            'version'      => $label,
            'version_sort' => simplekitdownloads_version_sort_key($label),
            'source'       => (isset($row['source']) && $row['source'] === 'url') ? 'url' : 'upload',
            'file_path'    => isset($row['file_path']) ? sanitize_text_field((string) $row['file_path']) : '',
            'file_url'     => $url,
            'file_name'    => isset($row['file_name']) ? sanitize_file_name((string) $row['file_name']) : '',
            'file_size'    => isset($row['file_size']) ? absint($row['file_size']) : 0,
            'created_at'   => isset($row['created_at']) ? sanitize_text_field((string) $row['created_at']) : current_time('mysql'),
            'updated_at'   => isset($row['updated_at']) ? sanitize_text_field((string) $row['updated_at']) : current_time('mysql'),
        ];
    }

    if ($table_key === 'log') {
        $label = isset($row['version_label']) ? sanitize_text_field((string) $row['version_label']) : '';

        return [
            'id'            => isset($row['id']) ? absint($row['id']) : 0,
            'download_id'   => isset($row['download_id']) && $row['download_id'] !== null ? absint($row['download_id']) : null,
            'version_id'    => isset($row['version_id']) && $row['version_id'] !== null ? absint($row['version_id']) : null,
            'download_name' => isset($row['download_name']) ? sanitize_text_field((string) $row['download_name']) : '',
            'version_label' => $label,
            'version_sort'  => simplekitdownloads_version_sort_key($label),
            'ip'            => isset($row['ip']) ? sanitize_text_field((string) $row['ip']) : '',
            'created_at'    => isset($row['created_at']) ? sanitize_text_field((string) $row['created_at']) : current_time('mysql'),
        ];
    }

    return null;
}

/**
 * Validate every row of a backup before touching the database.
 *
 * @return array{downloads: array, versions: array, log: array}
 */
function simplekitdownloads_prepare_backup_tables($data) {
    $prepared = [
        'downloads' => [],
        'versions'  => [],
        'log'       => [],
    ];

    foreach (array_keys($prepared) as $key) {
        $rows = isset($data['tables'][$key]) && is_array($data['tables'][$key]) ? $data['tables'][$key] : [];

        foreach ($rows as $row) {
            $clean = simplekitdownloads_sanitize_backup_row($key, $row);
            if ($clean !== null) {
                $prepared[$key][] = $clean;
            }
        }
    }

    return $prepared;
}

/**
 * Import a backup, replacing all plugin data atomically.
 *
 * @return true|WP_Error
 */
function simplekitdownloads_import_backup($data) {
    global $wpdb;

    if (!simplekitdownloads_validate_backup($data)) {
        return new WP_Error('skd_invalid_backup', __('This file is not a valid Simple Kit Downloads backup.', 'simplekitdownloads'));
    }

    // Validate and normalize everything before deleting or inserting anything.
    $prepared = simplekitdownloads_prepare_backup_tables($data);

    if (empty($prepared['downloads']) && empty($prepared['versions']) && empty($prepared['log'])) {
        return new WP_Error('skd_empty_backup', __('This backup does not contain any records.', 'simplekitdownloads'));
    }

    $tables = [
        'downloads' => simplekitdownloads_table('downloads'),
        'versions'  => simplekitdownloads_table('versions'),
        'log'       => simplekitdownloads_table('log'),
    ];

    // Capture the current downloads before the tables are replaced, so only the
    // folders of downloads that disappear from the backup are removed later.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
    $previous_ids = (array) $wpdb->get_col($wpdb->prepare('SELECT id FROM %i', $tables['downloads']));

    // DELETE (not TRUNCATE) keeps the import inside a transaction.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->query('START TRANSACTION');

    foreach ($tables as $key => $table) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $deleted = $wpdb->query($wpdb->prepare('DELETE FROM %i', $table));
        if ($deleted === false) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- transaction control statement, nothing to cache.
            $wpdb->query('ROLLBACK');
            return new WP_Error('skd_import_failed', __('The current data could not be replaced.', 'simplekitdownloads'));
        }

        foreach ($prepared[$key] as $row) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
            $inserted = $wpdb->insert($table, $row);
            if ($inserted === false) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- transaction control statement, nothing to cache.
                $wpdb->query('ROLLBACK');
                return new WP_Error('skd_import_failed', __('The backup could not be imported. The current data was kept.', 'simplekitdownloads'));
            }
        }
    }

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->query('COMMIT');

    if (isset($data['settings']) && is_array($data['settings'])) {
        $settings = $data['settings'];

        if (isset($settings['button_text'])) {
            update_option('simplekitdownloads_button_text', sanitize_text_field((string) $settings['button_text']));
        }
        if (isset($settings['button_text_version'])) {
            update_option('simplekitdownloads_button_text_version', sanitize_text_field((string) $settings['button_text_version']));
        }
        if (isset($settings['button_css'])) {
            update_option('simplekitdownloads_button_css', simplekitdownloads_sanitize_css((string) $settings['button_css']));
        }
        if (isset($settings['record_ip'])) {
            update_option('simplekitdownloads_record_ip', ((string) $settings['record_ip'] === '1') ? '1' : '0');
        }
    }

    simplekitdownloads_cleanup_orphan_files($previous_ids, $prepared['downloads']);

    return true;
}

/**
 * Delete upload folders of downloads that disappeared during an import.
 *
 * Folders of downloads present in the imported data are kept, because their
 * binaries are not part of the JSON backup.
 *
 * @param int[] $previous_ids Download IDs before the import.
 * @param array $downloads    Prepared download rows from the backup.
 */
function simplekitdownloads_cleanup_orphan_files($previous_ids, $downloads) {
    $incoming = [];
    foreach ((array) $downloads as $row) {
        $incoming[(int) $row['id']] = true;
    }

    foreach ((array) $previous_ids as $previous_id) {
        $previous_id = (int) $previous_id;
        if (!isset($incoming[$previous_id])) {
            simplekitdownloads_delete_download_files($previous_id);
        }
    }
}

// ---------------------------------------------------------------------------
// Backup file generated by the Backup page
// ---------------------------------------------------------------------------
function simplekitdownloads_create_download_backup() {
    $json = simplekitdownloads_build_backup_json();
    if ($json === null) {
        return new WP_Error('skd_backup_write', __('The backup could not be generated.', 'simplekitdownloads'));
    }

    $dir = simplekitdownloads_ensure_backup_dir();
    if (!is_dir($dir)) {
        return new WP_Error('skd_backup_write', __('Could not create the backup folder.', 'simplekitdownloads'));
    }

    // Remove the previous on-demand file before creating a new one.
    $previous = simplekitdownloads_download_backup_path();
    if ($previous !== '') {
        wp_delete_file($previous);
    }

    $path = trailingslashit($dir) . 'backup-' . wp_generate_password(24, false, false) . '.json';

    $written = simplekitdownloads_write_backup_json($json, $path);
    if (is_wp_error($written)) {
        return $written;
    }

    update_option('simplekitdownloads_backup_download', $path, false);

    return $path;
}

/**
 * Absolute path of the pending on-demand backup, or '' when there is none.
 */
function simplekitdownloads_download_backup_path() {
    $stored = (string) get_option('simplekitdownloads_backup_download', '');
    if ($stored === '' || !is_file($stored)) {
        return '';
    }

    $dir = realpath(simplekitdownloads_backup_dir_path());
    $file = realpath($stored);

    if (!$dir || !$file || strpos(wp_normalize_path($file), trailingslashit(wp_normalize_path($dir))) !== 0) {
        return '';
    }

    return $file;
}

function simplekitdownloads_delete_download_backup($path = '') {
    if ($path === '') {
        $path = simplekitdownloads_download_backup_path();
    }
    if ($path !== '' && is_file($path)) {
        wp_delete_file($path);
    }
    delete_option('simplekitdownloads_backup_download');
}

// ---------------------------------------------------------------------------
// Download of the generated backup file
// ---------------------------------------------------------------------------
add_action('admin_post_simplekitdownloads_download_backup', 'simplekitdownloads_handle_download_backup');

function simplekitdownloads_handle_download_backup() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Access denied.', 'simplekitdownloads'));
    }
    check_admin_referer('simplekitdownloads_download_backup');

    $path = simplekitdownloads_download_backup_path();
    if ($path === '') {
        wp_die(esc_html__('The backup file was not found.', 'simplekitdownloads'), '', ['response' => 404]);
    }

    $size = filesize($path);
    if ($size === false) {
        wp_die(esc_html__('The backup file was not found.', 'simplekitdownloads'), '', ['response' => 404]);
    }

    while (ob_get_level() > 0) {
        @ob_end_clean();
    }

    nocache_headers();
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="simplekitdownloads-backup-' . gmdate('Ymd-His') . '.json"');
    header('Content-Length: ' . $size);
    header('X-Content-Type-Options: nosniff');
    header('X-Robots-Tag: noindex, nofollow', true);

    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
    readfile($path);

    // The file only exists for one download.
    simplekitdownloads_delete_download_backup($path);
    exit;
}

// ---------------------------------------------------------------------------
// Page: Backup
// ---------------------------------------------------------------------------
function simplekitdownloads_page_backup() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Access denied.', 'simplekitdownloads'));
    }

    global $wpdb;

    $message = '';
    $type    = 'success';

    if (isset($_POST['skd_backup_action'])
        && sanitize_text_field(wp_unslash($_POST['skd_backup_action'])) === 'export'
    ) {
        check_admin_referer('simplekitdownloads_backup_export');

        $result = simplekitdownloads_create_download_backup();
        if (is_wp_error($result)) {
            $message = $result->get_error_message();
            $type    = 'error';
        } else {
            // The project model requires the download to start as soon as the
            // file is generated.
            wp_safe_redirect(wp_nonce_url(
                admin_url('admin-post.php?action=simplekitdownloads_download_backup'),
                'simplekitdownloads_download_backup'
            ));
            exit;
        }
    }

    if (isset($_POST['skd_backup_action'])
        && sanitize_text_field(wp_unslash($_POST['skd_backup_action'])) === 'import'
    ) {
        check_admin_referer('simplekitdownloads_backup_import');

        if (!isset($_POST['skd_confirm_import'])) {
            $message = __('Please confirm that the current data will be replaced.', 'simplekitdownloads');
            $type    = 'error';
        } elseif (!isset($_FILES['backup_file']['error'])
            || !isset($_FILES['backup_file']['tmp_name'])
            || (int) $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK
        ) {
            $message = __('Error uploading the backup file.', 'simplekitdownloads');
            $type    = 'error';
        } else {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- internal PHP temporary path.
            $tmp_path = $_FILES['backup_file']['tmp_name'];
            $file_size = is_string($tmp_path) ? filesize($tmp_path) : false;

            if (!is_string($tmp_path) || $tmp_path === '' || !is_uploaded_file($tmp_path)) {
                $message = __('Error uploading the backup file.', 'simplekitdownloads');
                $type    = 'error';
            } elseif ($file_size === false || $file_size <= 0) {
                $message = __('The backup file is empty.', 'simplekitdownloads');
                $type    = 'error';
            } elseif ($file_size > SIMPLEKITDOWNLOADS_BACKUP_MAX_BYTES) {
                $message = __('The backup file is larger than the allowed limit.', 'simplekitdownloads');
                $type    = 'error';
            } else {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
                $contents = file_get_contents($tmp_path);
                $data     = json_decode((string) $contents, true);

                $result = simplekitdownloads_import_backup($data);
                if (is_wp_error($result)) {
                    $message = $result->get_error_message();
                    $type    = 'error';
                } else {
                    $message = __('Backup imported successfully.', 'simplekitdownloads');
                }
            }
        }
    }

    // phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching -- read-only counters of the backup screen.
    $downloads = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM %i", simplekitdownloads_table('downloads')));
    $versions  = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM %i", simplekitdownloads_table('versions')));
    $log_rows  = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM %i", simplekitdownloads_table('log')));
    // phpcs:enable WordPress.DB.DirectDatabaseQuery.NoCaching
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Backup', 'simplekitdownloads'); ?></h1>

        <?php if ($message !== '') : ?>
            <div class="notice <?php echo $type === 'error' ? 'notice-error' : 'notice-success'; ?> is-dismissible">
                <p><?php echo esc_html($message); ?></p>
            </div>
        <?php endif; ?>

        <p>
            <?php echo esc_html(sprintf(
                /* translators: 1: downloads, 2: versions, 3: log rows. */
                __('Current data: %1$d downloads, %2$d versions and %3$d statistics records.', 'simplekitdownloads'),
                $downloads,
                $versions,
                $log_rows
            )); ?>
        </p>

        <div class="skd-card">
            <h2><?php esc_html_e('Export', 'simplekitdownloads'); ?></h2>
            <p class="description">
                <?php esc_html_e('The backup includes the settings, downloads, versions and statistics. Uploaded files are not included; only their metadata is exported.', 'simplekitdownloads'); ?>
            </p>

            <form method="post">
                <?php wp_nonce_field('simplekitdownloads_backup_export'); ?>
                <input type="hidden" name="skd_backup_action" value="export" />
                <?php submit_button(__('Generate backup file', 'simplekitdownloads'), 'primary', 'submit', false); ?>
            </form>

            <p class="description">
                <?php esc_html_e('The download starts automatically. The file is removed from the server as soon as it is downloaded.', 'simplekitdownloads'); ?>
            </p>
        </div>

        <div class="skd-card">
            <h2><?php esc_html_e('Import', 'simplekitdownloads'); ?></h2>
            <p class="description">
                <?php esc_html_e('Importing a backup replaces all current downloads, versions and statistics. This action cannot be undone.', 'simplekitdownloads'); ?>
            </p>

            <form method="post" enctype="multipart/form-data">
                <?php wp_nonce_field('simplekitdownloads_backup_import'); ?>
                <input type="hidden" name="skd_backup_action" value="import" />
                <input type="file" name="backup_file" accept=".json,application/json" required />
                <p>
                    <label>
                        <input type="checkbox" name="skd_confirm_import" value="1" required />
                        <?php esc_html_e('I understand that the current downloads, versions and statistics will be replaced.', 'simplekitdownloads'); ?>
                    </label>
                </p>
                <?php submit_button(__('Import backup', 'simplekitdownloads'), 'secondary', 'submit', false); ?>
            </form>
        </div>
    </div>
    <?php
}
