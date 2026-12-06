<?php
defined('ABSPATH') or exit;

add_action('admin_menu', 'simplekitregistration_admin_menu');

function simplekitregistration_admin_menu() {
    add_menu_page(
        __('Simple Kit Registration', 'simplekitregistration'),
        __('SK Registration', 'simplekitregistration'),
        'manage_options',
        'simplekitregistration',
        'simplekitregistration_page_forms_list',
        'dashicons-clipboard',
        27
    );

    add_submenu_page(
        'simplekitregistration',
        __('Forms', 'simplekitregistration'),
        __('Forms', 'simplekitregistration'),
        'manage_options',
        'simplekitregistration',
        'simplekitregistration_page_forms_list'
    );

    add_submenu_page(
        'simplekitregistration',
        __('Create form', 'simplekitregistration'),
        __('Create form', 'simplekitregistration'),
        'manage_options',
        'simplekitregistration-create',
        'simplekitregistration_page_form_editor'
    );

    add_submenu_page(
        'simplekitregistration',
        __('Evaluators', 'simplekitregistration'),
        __('Evaluators', 'simplekitregistration'),
        'manage_options',
        'simplekitregistration-evaluators',
        'simplekitregistration_page_evaluators'
    );

    add_submenu_page(
        'simplekitregistration',
        __('Settings', 'simplekitregistration'),
        __('Settings', 'simplekitregistration'),
        'manage_options',
        'simplekitregistration-settings',
        'simplekitregistration_page_settings'
    );

    add_submenu_page(
        'simplekitregistration',
        __('Help', 'simplekitregistration'),
        __('Help', 'simplekitregistration'),
        'manage_options',
        'simplekitregistration-help',
        'simplekitregistration_page_help'
    );

    add_submenu_page(
        'simplekitregistration',
        __('Backup', 'simplekitregistration'),
        __('Backup', 'simplekitregistration'),
        'manage_options',
        'simplekitregistration-backup',
        'simplekitregistration_page_backup'
    );

    add_submenu_page(
        'simplekitregistration',
        __('Donate', 'simplekitregistration'),
        __('Donate', 'simplekitregistration'),
        'manage_options',
        'simplekitregistration-donate',
        'simplekitregistration_page_donate'
    );
}

// ---------------------------------------------------------------------------
// Admin assets (form builder)
// ---------------------------------------------------------------------------
add_action('admin_enqueue_scripts', 'simplekitregistration_admin_assets');

function simplekitregistration_admin_assets($hook) {
    if (strpos($hook, 'simplekitregistration') === false) {
        return;
    }

    wp_enqueue_script('jquery-ui-sortable');

    wp_enqueue_style('simplekitregistration-admin', SIMPLEKITREGISTRATION_PLUGIN_URL . 'assets/admin.css', [], SIMPLEKITREGISTRATION_VERSION);
    wp_enqueue_script('simplekitregistration-admin', SIMPLEKITREGISTRATION_PLUGIN_URL . 'assets/admin.js', ['jquery', 'jquery-ui-sortable'], SIMPLEKITREGISTRATION_VERSION, true);

    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- admin page identifier, no nonce needed.
    $current_page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : '';

    if ($current_page === 'simplekitregistration-entries') {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view parameter.
        $entries_form_id = isset($_GET['form_id']) ? (int) $_GET['form_id'] : 0;

        wp_localize_script('simplekitregistration-admin', 'simplekitregistration_entries', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('simplekitregistration_nonce'),
            'formId'  => $entries_form_id,
            'strings' => [
                'loading'             => __('Loading...', 'simplekitregistration'),
                'errorLoading'        => __('Error loading details.', 'simplekitregistration'),
                'responseDetails'     => __('Response details', 'simplekitregistration'),
                'messageSent'         => __('Message sent.', 'simplekitregistration'),
                'messageEmpty'        => __('Please write a message before sending.', 'simplekitregistration'),
                'messageError'        => __('The message could not be saved.', 'simplekitregistration'),
                'confirmDeleteEntry'  => __('Are you sure you want to delete this response? Uploaded files will also be removed.', 'simplekitregistration'),
                'confirmDeleteAll'    => __('Are you sure you want to delete ALL responses for this form? Uploaded files will also be removed.', 'simplekitregistration'),
                'confirmKeepRecent'   => __('This will delete all responses except the most recent ones. Are you sure?', 'simplekitregistration'),
                'confirmDeleteBefore' => __('This will delete all responses before the selected date. Are you sure?', 'simplekitregistration'),
                'selectDate'          => __('Please select a date.', 'simplekitregistration'),
                'error'               => __('Error.', 'simplekitregistration'),
                'errorDelete'         => __('Error deleting response.', 'simplekitregistration'),
            ],
        ]);
    }

    wp_localize_script('simplekitregistration-admin', 'simplekitregistration_admin', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('simplekitregistration_nonce'),
        'strings'  => [
            'confirmDelete'    => __('Remove this field?', 'simplekitregistration'),
            'fieldLabel'       => __('Label', 'simplekitregistration'),
            'fieldPlaceholder' => __('Placeholder', 'simplekitregistration'),
            'fieldRequired'    => __('Required', 'simplekitregistration'),
            'fieldOptions'     => __('Options', 'simplekitregistration'),
            'addOption'        => __('Add option', 'simplekitregistration'),
            'removeOption'     => __('Remove', 'simplekitregistration'),
            'noLabel'          => __('(no label)', 'simplekitregistration'),
            'configure'        => __('Configure', 'simplekitregistration'),
            'remove'           => __('Remove', 'simplekitregistration'),
            'text'             => __('Text', 'simplekitregistration'),
            'email'            => __('E-mail', 'simplekitregistration'),
            'password'         => __('Password', 'simplekitregistration'),
            'url'              => __('URL', 'simplekitregistration'),
            'number'           => __('Number', 'simplekitregistration'),
            'tel'              => __('Phone', 'simplekitregistration'),
            'textarea'         => __('Textarea', 'simplekitregistration'),
            'checkboxes'       => __('Checkboxes', 'simplekitregistration'),
            'radio'            => __('Radio buttons', 'simplekitregistration'),
            'select'           => __('Dropdown', 'simplekitregistration'),
            'file'             => __('File', 'simplekitregistration'),
            'fileDescription'  => __('Description / instructions', 'simplekitregistration'),
            'fileMaxSize'      => __('Maximum size (MB)', 'simplekitregistration'),
            'fileAllowedExt'   => __('Allowed extensions', 'simplekitregistration'),
            'fileAllowedHint'  => __('Comma separated list. Leave empty to accept any type except executable and script files.', 'simplekitregistration'),
        ],
    ]);
}
