<?php
defined('ABSPATH') or exit;

// ---------------------------------------------------------------------------
// Block assets
// ---------------------------------------------------------------------------
add_action('init', 'simplekitdownloads_register_block_assets', 5);

function simplekitdownloads_register_block_assets() {
    wp_register_style(
        'simplekitdownloads-frontend',
        SIMPLEKITDOWNLOADS_PLUGIN_URL . 'assets/frontend.css',
        [],
        SIMPLEKITDOWNLOADS_VERSION
    );

    wp_register_script(
        'simplekitdownloads-block',
        SIMPLEKITDOWNLOADS_PLUGIN_URL . 'blocks/download/index.js',
        ['wp-blocks', 'wp-element', 'wp-i18n', 'wp-components', 'wp-block-editor'],
        SIMPLEKITDOWNLOADS_VERSION,
        true
    );

    wp_set_script_translations(
        'simplekitdownloads-block',
        'simplekitdownloads',
        SIMPLEKITDOWNLOADS_PLUGIN_DIR . 'languages'
    );
}

function simplekitdownloads_enqueue_frontend_assets() {
    static $inline_added = false;

    if (!wp_style_is('simplekitdownloads-frontend', 'registered')) {
        simplekitdownloads_register_block_assets();
    }

    wp_enqueue_style('simplekitdownloads-frontend');

    $css = simplekitdownloads_get_button_css();
    if (!$inline_added && $css !== '') {
        wp_add_inline_style('simplekitdownloads-frontend', $css);
        $inline_added = true;
    }
}

// ---------------------------------------------------------------------------
// Editor data (editor screens only)
// ---------------------------------------------------------------------------
add_action('enqueue_block_editor_assets', 'simplekitdownloads_block_editor_assets');

function simplekitdownloads_block_editor_assets() {
    $downloads  = simplekitdownloads_get_downloads();
    $all_versions = simplekitdownloads_get_all_versions();
    $versions_by_download = [];

    foreach ($all_versions as $version) {
        $id = (int) $version->download_id;
        if (!isset($versions_by_download[$id])) {
            $versions_by_download[$id] = [];
        }
        $versions_by_download[$id][] = (string) $version->version;
    }

    $downloads_data = [];
    foreach ($downloads as $download) {
        $id       = (int) $download->id;
        $versions = [
            [
                'label' => __('Current (latest)', 'simplekitdownloads'),
                'value' => 'current',
            ],
        ];

        foreach (isset($versions_by_download[$id]) ? $versions_by_download[$id] : [] as $version_label) {
            $versions[] = [
                'label' => $version_label,
                'value' => $version_label,
            ];
        }

        $downloads_data[] = [
            'id'       => $id,
            'name'     => sanitize_text_field($download->name),
            'versions' => $versions,
        ];
    }

    $metadata = wp_json_file_decode(
        SIMPLEKITDOWNLOADS_PLUGIN_DIR . 'blocks/download/block.json',
        ['associative' => true]
    );

    if (is_array($metadata)) {
        $metadata['title']       = __('Simple Kit Download', 'simplekitdownloads');
        $metadata['description'] = __('Displays a download button and records download statistics.', 'simplekitdownloads');
    }

    wp_localize_script('simplekitdownloads-block', 'simplekitdownloads_block_data', [
        'downloads'            => $downloads_data,
        'default_text'         => simplekitdownloads_get_button_text(),
        'default_text_version' => simplekitdownloads_get_button_text_version(),
        'canCustomCss'         => current_user_can('unfiltered_html'),
        'metadata'             => is_array($metadata) ? $metadata : [],
    ]);
}

// ---------------------------------------------------------------------------
// Block registration from metadata
// ---------------------------------------------------------------------------
add_action('init', 'simplekitdownloads_register_block', 10);

function simplekitdownloads_register_block() {
    register_block_type_from_metadata(SIMPLEKITDOWNLOADS_PLUGIN_DIR . 'blocks/download');
}

// ---------------------------------------------------------------------------
// Custom CSS policy
// ---------------------------------------------------------------------------
function simplekitdownloads_can_use_custom_css($post_id = 0) {
    $post_id = $post_id ? (int) $post_id : (int) get_the_ID();
    if (!$post_id) {
        return false;
    }

    $author_id = (int) get_post_field('post_author', $post_id);

    return $author_id > 0 && user_can($author_id, 'unfiltered_html');
}

function simplekitdownloads_sanitize_block_css($css) {
    if (!is_scalar($css)) {
        return '';
    }

    $css = sanitize_textarea_field((string) $css);
    $css = preg_replace('/@import[^;]*;?/i', '', $css);
    $css = preg_replace('/expression\s*\(/i', '', $css);
    $css = preg_replace('/url\s*\([^)]*\)/i', '', $css);
    $css = preg_replace('/behavior\s*:[^;}]*;?/i', '', $css);
    $css = preg_replace('/-moz-binding\s*:[^;}]*;?/i', '', $css);
    $css = str_replace(['</style', '<'], '', (string) $css);
    $css = trim((string) $css);

    if (strlen($css) > 20000) {
        $css = substr($css, 0, 20000);
    }

    return $css;
}

// ---------------------------------------------------------------------------
// Shared button renderer (block render.php and shortcode)
// ---------------------------------------------------------------------------
function simplekitdownloads_render_button($attributes, $wrapper_attributes = '', $instance_id = '', $post_id = 0) {
    $download_id = isset($attributes['download_id']) && is_scalar($attributes['download_id'])
        ? absint($attributes['download_id'])
        : 0;
    if ($download_id <= 0) {
        return '';
    }

    $requested = isset($attributes['version']) && is_scalar($attributes['version'])
        ? (string) $attributes['version']
        : 'current';
    $requested = $requested === '' ? 'current' : $requested;

    $version = simplekitdownloads_resolve_version($download_id, $requested);

    // A deleted version must not silently remove the button from old content.
    if (!$version && $requested !== 'current') {
        $requested = 'current';
        $version   = simplekitdownloads_get_latest_version($download_id);
    }
    if (!$version) {
        return '';
    }

    $custom_text = isset($attributes['text']) && is_scalar($attributes['text']) ? (string) $attributes['text'] : '';
    $custom_css  = isset($attributes['custom_css']) && is_scalar($attributes['custom_css']) ? (string) $attributes['custom_css'] : '';
    $is_current  = ($requested === 'current');

    $label = simplekitdownloads_button_label($version->version, $custom_text, $is_current);
    $url   = simplekitdownloads_get_download_url($download_id, $is_current ? 'current' : $requested);

    simplekitdownloads_enqueue_frontend_assets();

    $instance_id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $instance_id);
    if ($instance_id === '') {
        $instance_id = wp_unique_id('simplekitdownloads-');
    }

    if ($wrapper_attributes === '') {
        $wrapper_attributes = 'class="simplekitdownloads-block ' . esc_attr($instance_id) . '"';
    }

    $scoped_css = '';
    if ($custom_css !== '' && simplekitdownloads_can_use_custom_css($post_id)) {
        $custom_css = simplekitdownloads_sanitize_block_css($custom_css);
        if ($custom_css !== '') {
            $scoped_css = '<style>.' . esc_attr($instance_id) . " {\n" . $custom_css . "\n}</style>";
        }
    }

    $html  = '<div ' . $wrapper_attributes . '>';
    $html .= $scoped_css;
    $html .= '<a class="simplekitdownloads-button" href="' . esc_url($url) . '" rel="nofollow">';
    $html .= esc_html($label);
    $html .= '</a></div>';

    return $html;
}

// ---------------------------------------------------------------------------
// Shortcode (same behavior as the block)
// ---------------------------------------------------------------------------
add_shortcode('simplekitdownloads', 'simplekitdownloads_shortcode');

function simplekitdownloads_shortcode($atts) {
    $atts = shortcode_atts([
        'id'      => 0,
        'version' => 'current',
        'text'    => '',
        'css'     => '',
    ], $atts, 'simplekitdownloads');

    return simplekitdownloads_render_button([
        'download_id' => (int) $atts['id'],
        'version'     => (string) $atts['version'],
        'text'        => (string) $atts['text'],
        'custom_css'  => (string) $atts['css'],
    ]);
}

/**
 * Resolve the requested version of a download.
 */
function simplekitdownloads_resolve_version($download_id, $requested) {
    if ($requested === '' || $requested === 'current') {
        return simplekitdownloads_get_latest_version($download_id);
    }

    return simplekitdownloads_get_version_by_label($download_id, $requested);
}
