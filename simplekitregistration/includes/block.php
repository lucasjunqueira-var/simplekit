<?php
defined('ABSPATH') or exit;

// ---------------------------------------------------------------------------
// Gutenberg blocks (metadata-driven)
//   - simplekitregistration/form   : display a form to visitors
//   - simplekitregistration/access : restricted area for evaluators
//
// The block definition (name, title, description, attributes, supports,
// assets and render file) lives in blocks/<name>/block.json. Keeping the
// metadata authoritative means the editor, the inserter, the REST
// block-types endpoint and the i18n tooling all read the same source.
// ---------------------------------------------------------------------------
add_action('init', 'simplekitregistration_register_blocks');

function simplekitregistration_register_blocks() {
    wp_register_script(
        'simplekitregistration-block',
        SIMPLEKITREGISTRATION_PLUGIN_URL . 'assets/block.js',
        ['wp-blocks', 'wp-element', 'wp-i18n', 'wp-components', 'wp-block-editor'],
        SIMPLEKITREGISTRATION_VERSION,
        true
    );

    wp_register_style(
        'simplekitregistration-editor',
        SIMPLEKITREGISTRATION_PLUGIN_URL . 'assets/editor.css',
        [],
        SIMPLEKITREGISTRATION_VERSION
    );

    // Front-end assets are enqueued by the block metadata (style/viewScript)
    // or by the shortcode, never on every page load.
    wp_register_style(
        'simplekitregistration-frontend',
        SIMPLEKITREGISTRATION_PLUGIN_URL . 'assets/frontend.css',
        [],
        SIMPLEKITREGISTRATION_VERSION
    );

    wp_register_script(
        'simplekitregistration-frontend',
        SIMPLEKITREGISTRATION_PLUGIN_URL . 'assets/frontend.js',
        [],
        SIMPLEKITREGISTRATION_VERSION,
        true
    );

    wp_set_script_translations(
        'simplekitregistration-block',
        'simplekitregistration',
        SIMPLEKITREGISTRATION_PLUGIN_DIR . 'languages'
    );

    if (!function_exists('register_block_type_from_metadata')) {
        return;
    }

    register_block_type_from_metadata(SIMPLEKITREGISTRATION_PLUGIN_DIR . 'blocks/form');
    register_block_type_from_metadata(SIMPLEKITREGISTRATION_PLUGIN_DIR . 'blocks/access');
}

// ---------------------------------------------------------------------------
// Editor data (localized only on block editor requests)
// ---------------------------------------------------------------------------
add_action('enqueue_block_editor_assets', 'simplekitregistration_localize_block_editor', 20);

function simplekitregistration_localize_block_editor() {
    if (!wp_script_is('simplekitregistration-block', 'registered')) {
        return;
    }

    wp_localize_script('simplekitregistration-block', 'simplekitregistration_block_data', [
        'forms' => simplekitregistration_get_forms_for_editor(),
    ]);
}

/**
 * Minimal form list used by the editor dropdown.
 *
 * Titles are stored as plain text: escaping here would turn "Bolsa & Auxílio"
 * into "Bolsa & Auxílio" inside the select control.
 *
 * @return array<int, array{id:int,title:string,code:string}>
 */
function simplekitregistration_get_forms_for_editor() {
    static $forms_data = null;

    if (is_array($forms_data)) {
        return $forms_data;
    }

    $forms_data = [];
    foreach (simplekitregistration_get_all_forms() as $form) {
        $forms_data[] = [
            'id'    => (int) $form->id,
            'title' => wp_strip_all_tags((string) $form->title),
            'code'  => sanitize_text_field((string) $form->code),
        ];
    }

    return $forms_data;
}

// ---------------------------------------------------------------------------
// Shortcode fallback for the public form
// ---------------------------------------------------------------------------
add_shortcode('simplekitregistration', 'simplekitregistration_shortcode');

function simplekitregistration_shortcode($atts) {
    $atts = shortcode_atts([
        'id'   => 0,
        'code' => '',
    ], $atts);

    // The shortcode is not a block: it must load its own assets.
    wp_enqueue_style('simplekitregistration-frontend');
    wp_enqueue_script('simplekitregistration-frontend');

    return simplekitregistration_render_form_by_attributes([
        'form_id' => (int) $atts['id'],
        'code'    => sanitize_text_field($atts['code']),
    ]);
}

// ---------------------------------------------------------------------------
// Front-end script strings (attached only to the front-end handle)
// ---------------------------------------------------------------------------
add_action('wp_enqueue_scripts', 'simplekitregistration_localize_frontend_script');

function simplekitregistration_localize_frontend_script() {
    if (!wp_script_is('simplekitregistration-frontend', 'registered')) {
        return;
    }

    wp_localize_script('simplekitregistration-frontend', 'simplekitregistration_frontend', [
        'strings' => [
            'sending'         => __('Sending...', 'simplekitregistration'),
            'error'           => __('Error submitting. Please try again.', 'simplekitregistration'),
            'connectionError' => __('Connection error. Please try again.', 'simplekitregistration'),
        ],
    ]);
}
