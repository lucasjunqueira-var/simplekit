<?php
defined('ABSPATH') or exit;

// ---------------------------------------------------------------------------
// Supported post types
// ---------------------------------------------------------------------------
function simplekitsharing_post_types() {
    /**
     * Post types that expose the sharing fields.
     *
     * @param string[] $post_types Post type names.
     */
    return array_values(array_filter((array) apply_filters('simplekitsharing_post_types', ['post', 'page'])));
}

// ---------------------------------------------------------------------------
// Meta keys and sanitizers
// ---------------------------------------------------------------------------
function simplekitsharing_meta_keys() {
    return [
        'icon'           => '_simplekitsharing_icon',
        'icon_id'        => '_simplekitsharing_icon_id',
        'share_text'     => '_simplekitsharing_share_text',
        'share_image'    => '_simplekitsharing_share_image',
        'share_image_id' => '_simplekitsharing_share_image_id',
        'tags'           => '_simplekitsharing_tags',
    ];
}

function simplekitsharing_sanitize_url_meta($value) {
    return esc_url_raw((string) $value);
}

function simplekitsharing_sanitize_textarea_meta($value) {
    return sanitize_textarea_field((string) $value);
}

function simplekitsharing_sanitize_text_meta($value) {
    return sanitize_text_field((string) $value);
}

function simplekitsharing_sanitize_id_meta($value) {
    return max(0, (int) $value);
}

/**
 * Only users who can edit the specific post may read/write the sharing meta.
 *
 * @param bool   $allowed  Whether the user can edit the meta.
 * @param string $meta_key Meta key.
 * @param int    $post_id  Post ID.
 * @return bool
 */
function simplekitsharing_auth_meta($allowed, $meta_key, $post_id) {
    unset($meta_key);

    return current_user_can('edit_post', (int) $post_id);
}

// ---------------------------------------------------------------------------
// Register the meta so the block editor can read/write it
// ---------------------------------------------------------------------------
add_action('init', 'simplekitsharing_register_post_meta');

function simplekitsharing_register_post_meta() {
    $keys = simplekitsharing_meta_keys();

    $definitions = [
        $keys['icon']           => 'simplekitsharing_sanitize_url_meta',
        $keys['share_text']     => 'simplekitsharing_sanitize_textarea_meta',
        $keys['share_image']    => 'simplekitsharing_sanitize_url_meta',
        $keys['tags']           => 'simplekitsharing_sanitize_text_meta',
        $keys['icon_id']        => 'simplekitsharing_sanitize_id_meta',
        $keys['share_image_id'] => 'simplekitsharing_sanitize_id_meta',
    ];

    foreach (simplekitsharing_post_types() as $post_type) {
        foreach ($definitions as $meta_key => $sanitize_callback) {
            register_post_meta($post_type, $meta_key, [
                'type'              => strpos($meta_key, '_id') !== false ? 'integer' : 'string',
                'single'            => true,
                'show_in_rest'      => true,
                'sanitize_callback' => $sanitize_callback,
                'auth_callback'     => 'simplekitsharing_auth_meta',
            ]);
        }
    }
}

// ---------------------------------------------------------------------------
// Classic meta box (block editor uses the document sidebar)
// ---------------------------------------------------------------------------
add_action('add_meta_boxes', 'simplekitsharing_add_meta_box');

function simplekitsharing_add_meta_box($post_type) {
    if (!in_array($post_type, simplekitsharing_post_types(), true)) {
        return;
    }

    // In the block editor the fields live in the document sidebar
    // (assets/editor.js); keep the meta box only for the classic editor.
    if (function_exists('get_current_screen')) {
        $screen = get_current_screen();
        if ($screen) {
            if (method_exists($screen, 'is_block_editor') && $screen->is_block_editor()) {
                return;
            }
            if (isset($screen->is_block_editor) && $screen->is_block_editor) {
                return;
            }
        }
    }

    add_meta_box(
        'simplekitsharing_meta_box',
        __('Simple Kit Sharing', 'simplekitsharing'),
        'simplekitsharing_render_meta_box',
        $post_type,
        'side',
        'default'
    );
}

function simplekitsharing_render_meta_box($post) {
    wp_nonce_field('simplekitsharing_meta_box', 'simplekitsharing_meta_nonce');

    $keys        = simplekitsharing_meta_keys();
    $icon        = get_post_meta($post->ID, $keys['icon'], true);
    $icon_id     = (int) get_post_meta($post->ID, $keys['icon_id'], true);
    $share_text  = get_post_meta($post->ID, $keys['share_text'], true);
    $share_image = get_post_meta($post->ID, $keys['share_image'], true);
    $image_id    = (int) get_post_meta($post->ID, $keys['share_image_id'], true);
    $tags        = get_post_meta($post->ID, $keys['tags'], true);
    ?>
    <p>
        <label for="simplekitsharing_icon_meta"><?php esc_html_e('Icon (Favicon)', 'simplekitsharing'); ?></label><br>
        <input type="text" id="simplekitsharing_icon_meta" name="simplekitsharing_icon_meta" value="<?php echo esc_attr($icon); ?>" class="widefat simplesharing-image-input" />
        <input type="hidden" id="simplekitsharing_icon_id_meta" name="simplekitsharing_icon_id_meta" value="<?php echo esc_attr((string) $icon_id); ?>" class="simplesharing-image-id" />
        <button type="button" class="button simplesharing-upload-btn" data-target="simplekitsharing_icon_meta" data-id-target="simplekitsharing_icon_id_meta" style="margin-top:4px; width:100%;"><?php esc_html_e('Upload', 'simplekitsharing'); ?></button>
        <?php if (!empty($icon)) : ?>
            <br><img src="<?php echo esc_url($icon); ?>" style="max-width:48px; max-height:48px; margin-top:6px; border:1px solid #ddd; border-radius:4px;" />
        <?php endif; ?>
    </p>
    <p>
        <label for="simplekitsharing_share_text_meta"><?php esc_html_e('Share Text', 'simplekitsharing'); ?></label><br>
        <textarea id="simplekitsharing_share_text_meta" name="simplekitsharing_share_text_meta" rows="3" class="widefat"><?php echo esc_textarea($share_text); ?></textarea>
    </p>
    <p>
        <label for="simplekitsharing_share_image_meta"><?php esc_html_e('Share Image', 'simplekitsharing'); ?></label><br>
        <input type="text" id="simplekitsharing_share_image_meta" name="simplekitsharing_share_image_meta" value="<?php echo esc_attr($share_image); ?>" class="widefat simplesharing-image-input" />
        <input type="hidden" id="simplekitsharing_share_image_id_meta" name="simplekitsharing_share_image_id_meta" value="<?php echo esc_attr((string) $image_id); ?>" class="simplesharing-image-id" />
        <button type="button" class="button simplesharing-upload-btn" data-target="simplekitsharing_share_image_meta" data-id-target="simplekitsharing_share_image_id_meta" style="margin-top:4px; width:100%;"><?php esc_html_e('Upload', 'simplekitsharing'); ?></button>
        <?php if (!empty($share_image)) : ?>
            <br><img src="<?php echo esc_url($share_image); ?>" style="max-width:180px; margin-top:6px; border:1px solid #ddd; border-radius:4px;" />
        <?php endif; ?>
    </p>
    <p>
        <label for="simplekitsharing_tags_meta"><?php esc_html_e('Tags (for articles)', 'simplekitsharing'); ?></label><br>
        <input type="text" id="simplekitsharing_tags_meta" name="simplekitsharing_tags_meta" value="<?php echo esc_attr($tags); ?>" class="widefat" />
    </p>
    <p class="description"><?php esc_html_e('Leave fields empty to use the general sharing settings.', 'simplekitsharing'); ?></p>
    <?php
}

// ---------------------------------------------------------------------------
// Save meta box data (classic editor)
// ---------------------------------------------------------------------------
add_action('save_post', 'simplekitsharing_save_meta_box');

function simplekitsharing_save_meta_box($post_id) {
    if (!isset($_POST['simplekitsharing_meta_nonce'])) {
        return;
    }
    if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['simplekitsharing_meta_nonce'])), 'simplekitsharing_meta_box')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $keys = simplekitsharing_meta_keys();

    $fields = [
        'simplekitsharing_icon_meta'        => [$keys['icon'], 'simplekitsharing_sanitize_url_meta'],
        'simplekitsharing_icon_id_meta'     => [$keys['icon_id'], 'simplekitsharing_sanitize_id_meta'],
        'simplekitsharing_share_text_meta'  => [$keys['share_text'], 'simplekitsharing_sanitize_textarea_meta'],
        'simplekitsharing_share_image_meta' => [$keys['share_image'], 'simplekitsharing_sanitize_url_meta'],
        'simplekitsharing_share_image_id_meta' => [$keys['share_image_id'], 'simplekitsharing_sanitize_id_meta'],
        'simplekitsharing_tags_meta'        => [$keys['tags'], 'simplekitsharing_sanitize_text_meta'],
    ];

    foreach ($fields as $post_key => $definition) {
        // Ignore missing or non-scalar payloads: an array here would be
        // sanitized to an empty string and wrongly clear the stored value.
        if (!isset($_POST[$post_key]) || !is_scalar($_POST[$post_key])) {
            continue;
        }

        list($meta_key, $sanitize_callback) = $definition;
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by the callback below.
        $value = call_user_func($sanitize_callback, wp_unslash($_POST[$post_key]));

        if ($value === '' || $value === 0 || $value === '0') {
            delete_post_meta($post_id, $meta_key);
            continue;
        }

        update_post_meta($post_id, $meta_key, $value);
    }
}
