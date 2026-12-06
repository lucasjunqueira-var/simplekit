<?php
defined('ABSPATH') or exit;

// ---------------------------------------------------------------------------
// Frontend assets
//
// The block metadata declares the style/viewScript handles, so WordPress loads
// them whenever the block is present. This file keeps the shortcode and the
// reusable-block fallback working and centralizes the localized config.
// ---------------------------------------------------------------------------
add_action('wp_enqueue_scripts', 'simplekitpdf_maybe_enqueue_assets');

function simplekitpdf_maybe_enqueue_assets() {
    /**
     * Allows forcing the frontend assets on pages where block detection fails
     * (for example when the block is inserted through a reusable block).
     *
     * @param bool $load Whether the assets should be loaded.
     */
    $load = apply_filters('simplekitpdf_enqueue_frontend_assets', simplekitpdf_current_post_has_pdf());
    if (!$load) {
        return;
    }
    simplekitpdf_enqueue_assets();
}

/**
 * Tells whether the current singular post contains the block or the shortcode.
 *
 * @return bool
 */
function simplekitpdf_current_post_has_pdf() {
    if (!is_singular()) {
        return false;
    }

    $post = get_post();
    if (!$post instanceof WP_Post) {
        return false;
    }

    if (has_block('simplekitpdf/pdf', $post)) {
        return true;
    }

    return has_shortcode((string) $post->post_content, 'simplekitpdf');
}

/**
 * Builds the URL of one bundled pdf.js module.
 *
 * The modules are served by serve-pdfjs.php by default, because some hosts
 * answer ".mjs" requests with "Content-Type: text/plain" and browsers then
 * refuse to evaluate them as modules (disallowed MIME type).
 *
 * @param string $key Module key from simplekitpdf_pdfjs_modules().
 * @return string
 */
function simplekitpdf_pdfjs_module_url($key) {
    $modules = simplekitpdf_pdfjs_modules();
    if (!isset($modules[$key])) {
        return '';
    }

    $relative = $modules[$key];

    /**
     * Filters whether the bundled pdf.js modules are streamed by the plugin
     * asset handler (default) or loaded straight from assets/pdfjs/.
     *
     * Return false only when the server already serves ".mjs" files with a
     * JavaScript MIME type (assets/pdfjs/.htaccess and web.config take care of
     * the Apache/LiteSpeed and IIS cases).
     *
     * @param bool   $use_handler Whether serve-pdfjs.php should be used.
     * @param string $key          Module key, e.g. "pdf-worker".
     * @param string $relative     Path relative to assets/pdfjs/.
     */
    $use_handler = (bool) apply_filters('simplekitpdf_use_pdfjs_asset_handler', true, $key, $relative);
    if (!$use_handler) {
        return SIMPLEKITPDF_PDFJS_URL . $relative;
    }

    return add_query_arg(
        array(
            'skpdf_asset' => $key,
            'ver'         => SIMPLEKITPDF_PDFJS_VERSION,
        ),
        SIMPLEKITPDF_PLUGIN_URL . 'serve-pdfjs.php'
    );
}

/**
 * Localized runtime configuration for assets/frontend.js.
 *
 * @return array
 */
function simplekitpdf_frontend_config() {
    $cmap_dir     = SIMPLEKITPDF_PLUGIN_DIR . 'assets/pdfjs/cmaps';
    $font_dir     = SIMPLEKITPDF_PLUGIN_DIR . 'assets/pdfjs/standard_fonts';

    return array(
        'viewerModuleUrl'     => add_query_arg('ver', SIMPLEKITPDF_VERSION, SIMPLEKITPDF_PLUGIN_URL . 'assets/viewer.js'),
        'pdfModuleUrl'        => simplekitpdf_pdfjs_module_url('pdf'),
        'pdfViewerModuleUrl'  => simplekitpdf_pdfjs_module_url('pdf-viewer'),
        'workerUrl'           => simplekitpdf_pdfjs_module_url('pdf-worker'),
        'assetsUrl'           => SIMPLEKITPDF_PDFJS_URL,
        'cMapUrl'             => is_dir($cmap_dir) ? SIMPLEKITPDF_PDFJS_URL . 'cmaps/' : '',
        'standardFontDataUrl' => is_dir($font_dir) ? SIMPLEKITPDF_PDFJS_URL . 'standard_fonts/' : '',
        'strings'             => array(
            'loading'   => __('Loading PDF...', 'simplekitpdf'),
            'loadError' => __('The PDF viewer could not be loaded.', 'simplekitpdf'),
            'pdfError'  => __('The PDF file could not be loaded.', 'simplekitpdf'),
        ),
    );
}

/**
 * Localize the frontend config once, before the script is printed.
 */
function simplekitpdf_localize_frontend() {
    static $localized = false;

    if ($localized) {
        return;
    }

    if (!wp_script_is('simplekitpdf-frontend', 'registered')) {
        simplekitpdf_register_block_assets();
    }

    wp_localize_script('simplekitpdf-frontend', 'simplekitpdf_frontend', simplekitpdf_frontend_config());
    $localized = true;
}

/**
 * Registers and enqueues the frontend styles and bootstrap script.
 *
 * Safe to call more than once, including from the block render callback.
 *
 * @return void
 */
function simplekitpdf_enqueue_assets() {
    if (!wp_style_is('simplekitpdf-frontend', 'registered') || !wp_script_is('simplekitpdf-frontend', 'registered')) {
        simplekitpdf_register_block_assets();
    }

    simplekitpdf_localize_frontend();

    if (wp_script_is('simplekitpdf-frontend', 'enqueued') || wp_script_is('simplekitpdf-frontend', 'done')) {
        return;
    }

    wp_enqueue_style('simplekitpdf-pdfjs');
    wp_enqueue_style('simplekitpdf-frontend');
    wp_enqueue_script('simplekitpdf-frontend');
}
