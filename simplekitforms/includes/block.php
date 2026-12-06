<?php
defined('ABSPATH') or exit;

// ---------------------------------------------------------------------------
// Shortcode: [simplekitforms id="123"] (alternative to the block)
// ---------------------------------------------------------------------------
add_shortcode('simplekitforms', 'simplekitforms_shortcode');

function simplekitforms_shortcode($atts) {
    $atts    = shortcode_atts(['id' => 0], $atts, 'simplekitforms');
    $form_id = (int) $atts['id'];

    if ($form_id <= 0) {
        return '<p>' . esc_html__('Form ID not informed.', 'simplekitforms') . '</p>';
    }

    return simplekitforms_render_form($form_id);
}

// ---------------------------------------------------------------------------
// Legacy default CSS.
//
// The stylesheet now lives in assets/frontend.css. This function is kept only
// to detect blocks saved by older versions, which stored the whole default
// stylesheet in the custom_css attribute.
// ---------------------------------------------------------------------------
function simplekitforms_get_default_css() {
    return '
        .simplekitforms-form-block {
            max-width: 600px;
            margin: 20px 0;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background: #f9f9f9;
        }
        .simplekitforms-form-block h3 {
            margin-top: 0;
            color: #333;
        }
        .simplekitforms-form-block .sf-field {
            margin-bottom: 16px;
        }
        .simplekitforms-form-block .sf-field label {
            display: block;
            margin-bottom: 4px;
            font-weight: 600;
        }
        .simplekitforms-form-block .sf-field label.sf-checkbox-label,
        .simplekitforms-form-block .sf-field label.sf-radio-label {
            font-weight: 400;
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 2px;
        }
        .simplekitforms-form-block .sf-field .required-star {
            color: #d63638;
        }
        .simplekitforms-form-block .sf-field input[type="text"],
        .simplekitforms-form-block .sf-field input[type="email"],
        .simplekitforms-form-block .sf-field input[type="password"],
        .simplekitforms-form-block .sf-field input[type="url"],
        .simplekitforms-form-block .sf-field input[type="number"],
        .simplekitforms-form-block .sf-field input[type="tel"],
        .simplekitforms-form-block .sf-field textarea,
        .simplekitforms-form-block .sf-field select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
            font-size: 14px;
        }
        .simplekitforms-form-block .sf-field textarea {
            min-height: 100px;
        }
        .simplekitforms-form-block .sf-submit {
            background: #0073aa;
            color: #fff;
            border: none;
            padding: 12px 24px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }
        .simplekitforms-form-block .sf-submit:hover {
            background: #005a87;
        }
        .simplekitforms-form-block .sf-submit:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .simplekitforms-form-block .sf-message {
            margin-top: 12px;
            padding: 10px 14px;
            border-radius: 4px;
            display: none;
        }
        .simplekitforms-form-block .sf-message.error {
            display: block;
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .simplekitforms-form-block .sf-message.success {
            display: block;
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .simplekitforms-form-block .sf-thank-you {
            padding: 20px;
            text-align: center;
            font-size: 16px;
            color: #155724;
            background: #d4edda;
            border: 1px solid #c3e6cb;
            border-radius: 4px;
        }
    ';
}

// ---------------------------------------------------------------------------
// Scripts and styles
//
// Handles are registered once and loaded only when a block or shortcode is
// rendered. The editor receives its form list only on editor screens.
// ---------------------------------------------------------------------------
add_action('init', 'simplekitforms_register_block_assets', 5);

function simplekitforms_register_block_assets() {
    wp_register_style(
        'simplekitforms-frontend',
        SIMPLEKITFORMS_PLUGIN_URL . 'assets/frontend.css',
        [],
        SIMPLEKITFORMS_VERSION
    );

    wp_register_script(
        'simplekitforms-frontend',
        SIMPLEKITFORMS_PLUGIN_URL . 'assets/frontend.js',
        [],
        SIMPLEKITFORMS_VERSION,
        true
    );

    wp_localize_script('simplekitforms-frontend', 'simplekitforms_frontend', [
        'sending'    => __('Sending...', 'simplekitforms'),
        'error'      => __('Error submitting. Please try again.', 'simplekitforms'),
        'connection' => __('Connection error. Please try again.', 'simplekitforms'),
        'expired'    => __('Your session expired. Please reload the page and send the form again.', 'simplekitforms'),
    ]);

    wp_register_script(
        'simplekitforms-block',
        SIMPLEKITFORMS_PLUGIN_URL . 'blocks/form/index.js',
        ['wp-blocks', 'wp-element', 'wp-i18n', 'wp-components', 'wp-block-editor'],
        SIMPLEKITFORMS_VERSION,
        true
    );

    wp_set_script_translations(
        'simplekitforms-block',
        'simplekitforms',
        SIMPLEKITFORMS_PLUGIN_DIR . 'languages'
    );
}

add_action('enqueue_block_editor_assets', 'simplekitforms_block_editor_assets');

function simplekitforms_block_editor_assets() {
    $forms_data = [];

    foreach (simplekitforms_get_form_choices() as $form) {
        $forms_data[] = [
            'id'    => (int) $form->id,
            'title' => sanitize_text_field($form->title),
        ];
    }

    $metadata = wp_json_file_decode(
        SIMPLEKITFORMS_PLUGIN_DIR . 'blocks/form/block.json',
        ['associative' => true]
    );

    if (is_array($metadata)) {
        $metadata['title']       = __('Simple Kit Form', 'simplekitforms');
        $metadata['description'] = __('Displays a form created in Simple Kit Forms.', 'simplekitforms');
    }

    wp_localize_script('simplekitforms-block', 'simplekitforms_block_data', [
        'forms'             => $forms_data,
        'canCustomCss'      => current_user_can('unfiltered_html'),
        'legacyDefaultCss'  => simplekitforms_get_default_css(),
        'metadata'          => is_array($metadata) ? $metadata : [],
    ]);
}

// ---------------------------------------------------------------------------
// Block registration from block.json (apiVersion, supports, assets and render)
// ---------------------------------------------------------------------------
add_action('init', 'simplekitforms_register_block', 10);

function simplekitforms_register_block() {
    register_block_type_from_metadata(SIMPLEKITFORMS_PLUGIN_DIR . 'blocks/form');
}

// ---------------------------------------------------------------------------
// Container attributes shared by the block render and the shortcode
// ---------------------------------------------------------------------------
function simplekitforms_form_container_attributes($form_id, $instance_id) {
    $attributes = [
        'class'             => 'simplekitforms-form-block ' . sanitize_html_class($instance_id),
        'data-form-id'      => (int) $form_id,
        'data-rest-url'     => rest_url('simplekitforms/v1/submit'),
        'data-nonce-url'    => rest_url('simplekitforms/v1/nonce'),
        'data-submit-nonce' => wp_create_nonce('simplekitforms_submit_nonce'),
    ];

    $protection = simplekitforms_get_protection();
    $site_key   = simplekitforms_get_recaptcha_site_key();

    if ($protection === 'recaptcha' && !empty($site_key)) {
        $attributes['data-site-key'] = $site_key;
    }

    return $attributes;
}

// ---------------------------------------------------------------------------
// Per-block custom CSS: authorization, sanitization and scoping
// ---------------------------------------------------------------------------
function simplekitforms_can_use_custom_css($post_id = 0) {
    $post_id = $post_id ? (int) $post_id : (int) get_the_ID();
    if (!$post_id) {
        return false;
    }

    $author_id = (int) get_post_field('post_author', $post_id);

    return $author_id > 0 && user_can($author_id, 'unfiltered_html');
}

function simplekitforms_sanitize_block_css($css) {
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
// Render the form (block and shortcode)
// ---------------------------------------------------------------------------
function simplekitforms_render_form($form_id, $custom_css = '', $wrapper_attributes = '', $instance_id = '', $post_id = 0) {
    $form = simplekitforms_get_form($form_id);
    if (!$form) {
        return '<p>' . esc_html__('Form not found.', 'simplekitforms') . '</p>';
    }

    $fields = json_decode($form->fields_json, true);
    if (!is_array($fields)) {
        $fields = [];
    }

    $instance_id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $instance_id);
    if ($instance_id === '') {
        $instance_id = wp_unique_id('simplekitforms-block-');
    }

    if ($wrapper_attributes === '') {
        $wrapper_attributes = '';
        foreach (simplekitforms_form_container_attributes($form_id, $instance_id) as $key => $value) {
            $wrapper_attributes .= ' ' . $key . '="' . esc_attr($value) . '"';
        }
    }

    wp_enqueue_style('simplekitforms-frontend');
    wp_enqueue_script('simplekitforms-frontend');

    if (!is_scalar($custom_css)) {
        $custom_css = '';
    }

    // Blocks saved by older versions stored the whole default stylesheet in
    // the custom_css attribute; treat that value as "no custom CSS".
    $legacy_default = simplekitforms_get_default_css();
    if (trim((string) $custom_css) === trim($legacy_default)) {
        $custom_css = '';
    }

    $scoped_css = '';
    if ($custom_css !== '' && simplekitforms_can_use_custom_css($post_id)) {
        $custom_css = simplekitforms_sanitize_block_css($custom_css);
        if ($custom_css !== '') {
            // CSS nesting scopes the rules to this block instance. Browsers
            // without nesting support simply ignore the custom rules.
            $scoped_css = '<style>.' . esc_attr($instance_id) . " {\n" . $custom_css . "\n}</style>";
        }
    }

    $submit_text = !empty($form->submit_text) ? $form->submit_text : __('Submit', 'simplekitforms');

    $has_files = false;
    foreach ($fields as $field) {
        if (!is_array($field)) {
            continue;
        }
        if (($field['type'] ?? '') === 'file') {
            $has_files = true;
            break;
        }
    }

    $protection = simplekitforms_get_protection();
    $site_key   = simplekitforms_get_recaptcha_site_key();

    ob_start();
    ?>
    <div class="sf-form-wrapper">
        <h3><?php echo esc_html($form->title); ?></h3>
        <form class="simplekitforms-form" method="post" <?php echo $has_files ? 'enctype="multipart/form-data"' : ''; ?>>
            <?php foreach ($fields as $field) : ?>
                <?php if (!is_array($field)) { continue; } ?>
                <?php echo simplekitforms_render_frontend_field($field, $instance_id); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside the renderer. ?>
            <?php endforeach; ?>

            <?php if ($protection === 'recaptcha' && !empty($site_key)) : ?>
                <input type="hidden" name="sf_recaptcha_token" class="sf-recaptcha-token" value="" />
            <?php endif; ?>

            <div class="sf-field">
                <button type="submit" class="sf-submit"><?php echo esc_html($submit_text); ?></button>
            </div>
            <div class="sf-message" role="status" aria-live="polite"></div>
            <noscript>
                <p class="sf-field-description"><?php esc_html_e('JavaScript is required to submit this form.', 'simplekitforms'); ?></p>
            </noscript>
        </form>
    </div>
    <?php
    $inner = ob_get_clean();

    return '<div ' . $wrapper_attributes . '>' . $scoped_css . $inner . '</div>';
}

// ---------------------------------------------------------------------------
// Render a single field
// ---------------------------------------------------------------------------
function simplekitforms_render_frontend_field($field, $instance_id = '') {
    $type        = $field['type'] ?? 'text';
    $subtype     = $field['subtype'] ?? '';
    $label       = $field['label'] ?? '';
    $name        = $field['name'] ?? '';
    $required    = !empty($field['required']);
    $placeholder = $field['placeholder'] ?? '';
    $options     = isset($field['options']) && is_array($field['options']) ? $field['options'] : [];
    $required_mark = $required ? ' <span class="required-star">*</span>' : '';

    if (empty($name)) {
        return '';
    }

    $instance_id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $instance_id);
    if ($instance_id === '') {
        $instance_id = wp_unique_id('simplekitforms-field-');
    }

    $field_id = $instance_id . '-' . sanitize_html_class($name);
    $label    = $label !== '' ? $label : $name;

    $html = '<div class="sf-field">';

    switch ($type) {
        case 'text':
            $input_type = in_array($subtype, ['email', 'password', 'url', 'number', 'tel'], true) ? $subtype : 'text';
            $html .= '<label for="' . esc_attr($field_id) . '">' . esc_html($label) . $required_mark . '</label>';
            $html .= '<input type="' . esc_attr($input_type) . '" id="' . esc_attr($field_id) . '" name="' . esc_attr($name) . '" placeholder="' . esc_attr($placeholder) . '" ' . ($required ? 'required' : '') . '>';
            break;

        case 'textarea':
            $html .= '<label for="' . esc_attr($field_id) . '">' . esc_html($label) . $required_mark . '</label>';
            $html .= '<textarea id="' . esc_attr($field_id) . '" name="' . esc_attr($name) . '" placeholder="' . esc_attr($placeholder) . '" ' . ($required ? 'required' : '') . '></textarea>';
            break;

        case 'checkboxes':
            $html .= '<fieldset>';
            $html .= '<legend>' . esc_html($label) . $required_mark . '</legend>';
            foreach ($options as $index => $option) {
                if (!is_scalar($option)) {
                    continue;
                }
                $option_id = $field_id . '-' . (int) $index;
                $html .= '<label class="sf-checkbox-label" for="' . esc_attr($option_id) . '">';
                $html .= '<input type="checkbox" id="' . esc_attr($option_id) . '" name="' . esc_attr($name) . '[]" value="' . esc_attr($option) . '">';
                $html .= ' ' . esc_html($option);
                $html .= '</label>';
            }
            $html .= '</fieldset>';
            break;

        case 'radio':
            $html .= '<fieldset>';
            $html .= '<legend>' . esc_html($label) . $required_mark . '</legend>';
            foreach ($options as $index => $option) {
                if (!is_scalar($option)) {
                    continue;
                }
                $option_id = $field_id . '-' . (int) $index;
                $html .= '<label class="sf-radio-label" for="' . esc_attr($option_id) . '">';
                $html .= '<input type="radio" id="' . esc_attr($option_id) . '" name="' . esc_attr($name) . '" value="' . esc_attr($option) . '" ' . ($required ? 'required' : '') . '>';
                $html .= ' ' . esc_html($option);
                $html .= '</label>';
            }
            $html .= '</fieldset>';
            break;

        case 'file':
            $allowed = simplekitforms_allowed_extensions($field['allowed_ext'] ?? '');
            $accept  = '';
            if (!empty($allowed)) {
                $accept_values = [];
                foreach ($allowed as $extension) {
                    $accept_values[] = '.' . $extension;
                }
                $accept = ' accept="' . esc_attr(implode(',', $accept_values)) . '"';
            }
            $description = isset($field['description']) ? (string) $field['description'] : '';
            $description_id = $field_id . '-description';

            $html .= '<label for="' . esc_attr($field_id) . '">' . esc_html($label) . $required_mark . '</label>';
            $html .= '<input type="file" id="' . esc_attr($field_id) . '" name="' . esc_attr($name) . '"' . $accept . ' ' . ($required ? 'required' : '') . ($description !== '' ? ' aria-describedby="' . esc_attr($description_id) . '"' : '') . '>';
            if ($description !== '') {
                $html .= '<p class="sf-field-description" id="' . esc_attr($description_id) . '">' . esc_html($description) . '</p>';
            }
            break;

        case 'select':
            $html .= '<label for="' . esc_attr($field_id) . '">' . esc_html($label) . $required_mark . '</label>';
            $html .= '<select id="' . esc_attr($field_id) . '" name="' . esc_attr($name) . '" ' . ($required ? 'required' : '') . '>';
            $html .= '<option value="">' . esc_html__('-- Select --', 'simplekitforms') . '</option>';
            foreach ($options as $option) {
                if (!is_scalar($option)) {
                    continue;
                }
                $html .= '<option value="' . esc_attr($option) . '">' . esc_html($option) . '</option>';
            }
            $html .= '</select>';
            break;
    }

    $html .= '</div>';

    return $html;
}
