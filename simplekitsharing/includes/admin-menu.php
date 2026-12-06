<?php
defined('ABSPATH') or exit;

// ---------------------------------------------------------------------------
// Admin menu
// ---------------------------------------------------------------------------
add_action('admin_menu', 'simplekitsharing_admin_menu');

function simplekitsharing_admin_menu() {
    add_menu_page(
        __('Simple Kit Sharing', 'simplekitsharing'),
        __('SK Sharing', 'simplekitsharing'),
        'manage_options',
        'simplekitsharing',
        'simplekitsharing_page_settings',
        'dashicons-share',
        27
    );

    // First submenu (same slug as parent to override the auto-generated duplicate)
    add_submenu_page(
        'simplekitsharing',
        __('Simple Kit Sharing', 'simplekitsharing'),
        __('Global', 'simplekitsharing'),
        'manage_options',
        'simplekitsharing',
        'simplekitsharing_page_settings'
    );

    // Help submenu (second-to-last)
    add_submenu_page(
        'simplekitsharing',
        __('Help', 'simplekitsharing'),
        __('Help', 'simplekitsharing'),
        'manage_options',
        'simplekitsharing-help',
        'simplekitsharing_page_help'
    );

    // Donate submenu (last)
    add_submenu_page(
        'simplekitsharing',
        __('Donate', 'simplekitsharing'),
        __('Donate', 'simplekitsharing'),
        'manage_options',
        'simplekitsharing-donate',
        'simplekitsharing_page_donate'
    );
}

// ---------------------------------------------------------------------------
// Admin assets (CSS / JS)
// ---------------------------------------------------------------------------
add_action('admin_enqueue_scripts', 'simplekitsharing_admin_assets');

function simplekitsharing_admin_assets($hook) {
    $hook = (string) $hook;

    $is_plugin_page   = (bool) preg_match('/(?:^|_)page_simplekitsharing(?:-help|-donate)?$/', $hook);
    $is_settings_page = (bool) preg_match('/_page_simplekitsharing$/', $hook);

    $screen = function_exists('get_current_screen') ? get_current_screen() : null;

    $is_post_edit = $screen && in_array($hook, ['post.php', 'post-new.php'], true)
        && in_array((string) $screen->post_type, simplekitsharing_post_types(), true);

    $is_block_editor = $is_post_edit && (
        (method_exists($screen, 'is_block_editor') && $screen->is_block_editor())
        || (isset($screen->is_block_editor) && $screen->is_block_editor)
    );

    // The block editor uses assets/editor.js; assets/admin.js only serves the
    // plugin pages (donation notice) and the classic meta box.
    if (!$is_plugin_page && (!$is_post_edit || $is_block_editor)) {
        return;
    }

    wp_enqueue_style('simplekitsharing-admin', SIMPLEKITSHARING_PLUGIN_URL . 'assets/admin.css', [], SIMPLEKITSHARING_VERSION);

    $script_deps = ['jquery'];

    // The media library is only needed where the image fields are rendered.
    if ($is_settings_page || ($is_post_edit && !$is_block_editor)) {
        wp_enqueue_media();
        $script_deps[] = 'media-views';
    }

    wp_enqueue_script('simplekitsharing-admin', SIMPLEKITSHARING_PLUGIN_URL . 'assets/admin.js', $script_deps, SIMPLEKITSHARING_VERSION, true);

    wp_localize_script('simplekitsharing-admin', 'simplekitsharing_admin', [
        'ajax_url'         => admin_url('admin-ajax.php'),
        'media_title'      => __('Select or Upload Image', 'simplekitsharing'),
        'media_button'     => __('Use this image', 'simplekitsharing'),
        'confirm_dismiss'  => __('Dismiss this notice?', 'simplekitsharing'),
    ]);

    wp_set_script_translations(
        'simplekitsharing-admin',
        'simplekitsharing',
        SIMPLEKITSHARING_PLUGIN_DIR . 'languages'
    );
}

// ---------------------------------------------------------------------------
// Block editor: document settings panel
// ---------------------------------------------------------------------------
add_action('enqueue_block_editor_assets', 'simplekitsharing_enqueue_editor_assets');

function simplekitsharing_enqueue_editor_assets() {
    if (!function_exists('get_current_screen')) {
        return;
    }

    $screen = get_current_screen();
    if (!$screen || !in_array((string) $screen->post_type, simplekitsharing_post_types(), true)) {
        return;
    }

    wp_enqueue_script(
        'simplekitsharing-editor',
        SIMPLEKITSHARING_PLUGIN_URL . 'assets/editor.js',
        ['wp-plugins', 'wp-edit-post', 'wp-editor', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n', 'wp-data', 'wp-core-data'],
        SIMPLEKITSHARING_VERSION,
        true
    );

    wp_localize_script('simplekitsharing-editor', 'simplekitsharing_editor', [
        'post_types' => simplekitsharing_post_types(),
    ]);

    wp_set_script_translations(
        'simplekitsharing-editor',
        'simplekitsharing',
        SIMPLEKITSHARING_PLUGIN_DIR . 'languages'
    );
}
