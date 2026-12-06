<?php
defined('ABSPATH') or exit;

// ---------------------------------------------------------------------------
// Legacy default CSS.
//
// The styles themselves live in assets/frontend.css. These strings are kept so
// blocks saved by older versions (where the editor copied the default CSS into
// the custom_css attribute) can be detected and cleaned up.
// ---------------------------------------------------------------------------

function simplekitmailing_get_default_collect_css() {
    return '.simplekitmailing-collect-block {' .
        'max-width: 400px;' .
        'margin: 20px 0;' .
        'padding: 20px;' .
        'border: 1px solid #ddd;' .
        'border-radius: 8px;' .
        'background: #f9f9f9;' .
    '}' .
    '.simplekitmailing-collect-block h3 {' .
        'margin-top: 0;' .
    '}' .
    '.simplekitmailing-collect-block .sm-field {' .
        'margin-bottom: 12px;' .
    '}' .
    '.simplekitmailing-collect-block .sm-field input[type="email"],' .
    '.simplekitmailing-collect-block .sm-field input[type="text"],' .
    '.simplekitmailing-collect-block .sm-field input[type="tel"] {' .
        'width: 100%;' .
        'padding: 10px;' .
        'border: 1px solid #ccc;' .
        'border-radius: 4px;' .
        'box-sizing: border-box;' .
    '}' .
    '.simplekitmailing-collect-block .sm-field label {' .
        'display: flex;' .
        'align-items: flex-start;' .
        'gap: 8px;' .
        'font-size: 14px;' .
        'cursor: pointer;' .
    '}' .
    '.simplekitmailing-collect-block .sm-field label input[type="checkbox"] {' .
        'margin-top: 2px;' .
    '}' .
    '.simplekitmailing-collect-block .sm-submit {' .
        'background: #0073aa;' .
        'color: #fff;' .
        'border: none;' .
        'padding: 10px 20px;' .
        'border-radius: 4px;' .
        'cursor: pointer;' .
        'font-size: 16px;' .
    '}' .
    '.simplekitmailing-collect-block .sm-submit:hover {' .
        'background: #005a87;' .
    '}' .
    '.simplekitmailing-collect-block .sm-submit:disabled {' .
        'opacity: 0.6;' .
        'cursor: not-allowed;' .
    '}' .
    '.simplekitmailing-collect-block .sm-message {' .
        'margin-top: 10px;' .
        'padding: 8px 12px;' .
        'border-radius: 4px;' .
        'display: none;' .
    '}' .
    '.simplekitmailing-collect-block .sm-message.error {' .
        'display: block;' .
        'background: #f8d7da;' .
        'color: #721c24;' .
        'border: 1px solid #f5c6cb;' .
    '}' .
    '.simplekitmailing-collect-block .sm-message.success {' .
        'display: block;' .
        'background: #d4edda;' .
        'color: #155724;' .
        'border: 1px solid #c3e6cb;' .
    '}';
}

function simplekitmailing_get_default_unsubscribe_css() {
    return '.simplekitmailing-unsubscribe-block {' .
        'max-width: 500px;' .
        'margin: 40px auto;' .
        'padding: 30px;' .
        'border: 1px solid #ddd;' .
        'border-radius: 8px;' .
        'background: #f9f9f9;' .
        'text-align: center;' .
    '}' .
    '.simplekitmailing-unsubscribe-block h2 {' .
        'margin-top: 0;' .
        'color: #333;' .
    '}' .
    '.simplekitmailing-unsubscribe-block .sm-unsubscribed {' .
        'color: #155724;' .
        'background: #d4edda;' .
        'border: 1px solid #c3e6cb;' .
        'padding: 15px;' .
        'border-radius: 4px;' .
        'margin-top: 20px;' .
    '}' .
    '.simplekitmailing-unsubscribe-block .sm-no-email {' .
        'color: #856404;' .
        'background: #fff3cd;' .
        'border: 1px solid #ffeeba;' .
        'padding: 15px;' .
        'border-radius: 4px;' .
        'margin-top: 20px;' .
    '}';
}

function simplekitmailing_get_default_confirm_css() {
    return '.simplekitmailing-confirm-block {' .
        'max-width: 500px;' .
        'margin: 40px auto;' .
        'padding: 30px;' .
        'border: 1px solid #ddd;' .
        'border-radius: 8px;' .
        'background: #f9f9f9;' .
        'text-align: center;' .
    '}' .
    '.simplekitmailing-confirm-block h2 {' .
        'margin-top: 0;' .
        'color: #333;' .
    '}' .
    '.simplekitmailing-confirm-block .sm-confirm-success {' .
        'color: #155724;' .
        'background: #d4edda;' .
        'border: 1px solid #c3e6cb;' .
        'padding: 15px;' .
        'border-radius: 4px;' .
        'margin-top: 20px;' .
    '}' .
    '.simplekitmailing-confirm-block .sm-confirm-error {' .
        'color: #721c24;' .
        'background: #f8d7da;' .
        'border: 1px solid #f5c6cb;' .
        'padding: 15px;' .
        'border-radius: 4px;' .
        'margin-top: 20px;' .
    '}';
}

/**
 * Detect the CSS copied into custom_css by older versions of the editor.
 *
 * @param string $css  Stored custom CSS.
 * @param string $type collect|unsubscribe|confirm.
 * @return bool
 */
function simplekitmailing_is_legacy_default_css($css, $type) {
    $defaults = [
        'collect'     => simplekitmailing_get_default_collect_css(),
        'unsubscribe' => simplekitmailing_get_default_unsubscribe_css(),
        'confirm'     => simplekitmailing_get_default_confirm_css(),
    ];

    if (!isset($defaults[$type])) {
        return false;
    }

    $normalize = static function ($value) {
        return preg_replace('/\s+/', '', (string) $value);
    };

    return $normalize($css) === $normalize($defaults[$type]);
}

// ---------------------------------------------------------------------------
// Assets
// ---------------------------------------------------------------------------
add_action('init', 'simplekitmailing_register_block_assets', 5);

function simplekitmailing_register_block_assets() {
    wp_register_style(
        'simplekitmailing-frontend',
        SIMPLEKITMAILING_PLUGIN_URL . 'assets/frontend.css',
        [],
        SIMPLEKITMAILING_VERSION
    );

    wp_register_script(
        'simplekitmailing-frontend',
        SIMPLEKITMAILING_PLUGIN_URL . 'assets/frontend.js',
        [],
        SIMPLEKITMAILING_VERSION,
        true
    );

    wp_register_script(
        'simplekitmailing-block',
        SIMPLEKITMAILING_PLUGIN_URL . 'assets/block.js',
        ['wp-blocks', 'wp-element', 'wp-i18n', 'wp-components', 'wp-block-editor'],
        SIMPLEKITMAILING_VERSION,
        true
    );

    wp_set_script_translations('simplekitmailing-block', 'simplekitmailing', SIMPLEKITMAILING_PLUGIN_DIR . 'languages');
    wp_set_script_translations('simplekitmailing-frontend', 'simplekitmailing', SIMPLEKITMAILING_PLUGIN_DIR . 'languages');
}

/**
 * Enqueue the shared frontend style/script and localize its runtime data once.
 */
function simplekitmailing_enqueue_frontend_assets() {
    static $localized = false;

    if (!wp_style_is('simplekitmailing-frontend', 'registered')) {
        simplekitmailing_register_block_assets();
    }

    wp_enqueue_style('simplekitmailing-frontend');
    wp_enqueue_script('simplekitmailing-frontend');

    if (!$localized) {
        wp_localize_script('simplekitmailing-frontend', 'simplekitmailingForms', [
            'ajaxUrl'  => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('simplekitmailing_collect_nonce'),
            'messages' => [
                'agree'        => __('You need to agree to our terms to register your email.', 'simplekitmailing'),
                'email'        => __('Please check the email address provided.', 'simplekitmailing'),
                'name'         => __('Please fill in your name.', 'simplekitmailing'),
                'phone'        => __('Please fill in your phone / WhatsApp.', 'simplekitmailing'),
                'generic'      => __('Error registering. Please try again.', 'simplekitmailing'),
                'connection'   => __('Connection error. Please try again.', 'simplekitmailing'),
                'recaptcha'    => __('The anti-spam check could not be completed. Please reload the page and try again.', 'simplekitmailing'),
                'expired'      => __('Your session expired. Please reload the page and try again.', 'simplekitmailing'),
            ],
        ]);
        $localized = true;
    }
}

/**
 * Enqueue reCAPTCHA once and mark the script tag as async/defer.
 *
 * @param string $site_key reCAPTCHA v3 site key.
 */
function simplekitmailing_enqueue_recaptcha($site_key) {
    static $enqueued = false;

    if ($site_key === '' || $enqueued) {
        return;
    }

    $enqueued = true;

    wp_enqueue_script(
        'simplekitmailing-recaptcha',
        'https://www.google.com/recaptcha/api.js?render=' . rawurlencode($site_key),
        [],
        null,
        true
    );

    add_filter('script_loader_tag', 'simplekitmailing_recaptcha_script_tag', 10, 2);
}

function simplekitmailing_recaptcha_script_tag($tag, $handle) {
    if ($handle === 'simplekitmailing-recaptcha') {
        return str_replace(' src', ' async defer src', $tag);
    }

    return $tag;
}

// ---------------------------------------------------------------------------
// Editor data (editor screens only)
// ---------------------------------------------------------------------------
add_action('enqueue_block_editor_assets', 'simplekitmailing_block_editor_assets');

function simplekitmailing_block_editor_assets() {
    $lists   = simplekitmailing_get_lists();
    $options = [];

    foreach ($lists as $list) {
        $options[] = [
            'value' => (string) (int) $list->id,
            'label' => (string) $list->name,
        ];
    }

    $titles = [
        'simplekitmailing/collect'     => __('Simple Kit Mailing Collect', 'simplekitmailing'),
        'simplekitmailing/unsubscribe' => __('Simple Kit Mailing Unsubscribe', 'simplekitmailing'),
        'simplekitmailing/confirm'     => __('Simple Kit Mailing Confirm', 'simplekitmailing'),
    ];

    $descriptions = [
        'simplekitmailing/collect'     => __('Email collection form for newsletter signup.', 'simplekitmailing'),
        'simplekitmailing/unsubscribe' => __('Email unsubscribe block. Should be placed on the page configured in Simple Kit Mailing > Settings.', 'simplekitmailing'),
        'simplekitmailing/confirm'     => __('Subscription confirmation block for double opt-in. Should be placed on the page configured in Simple Kit Mailing > Settings.', 'simplekitmailing'),
    ];

    $metadata = [];

    foreach (['collect', 'unsubscribe', 'confirm'] as $slug) {
        $meta = wp_json_file_decode(
            SIMPLEKITMAILING_PLUGIN_DIR . 'blocks/' . $slug . '/block.json',
            ['associative' => true]
        );

        if (!is_array($meta) || empty($meta['name'])) {
            continue;
        }

        if (isset($titles[$meta['name']])) {
            $meta['title'] = $titles[$meta['name']];
        }
        if (isset($descriptions[$meta['name']])) {
            $meta['description'] = $descriptions[$meta['name']];
        }

        $metadata[$meta['name']] = $meta;
    }

    wp_localize_script('simplekitmailing-block', 'simplekitmailing_block_data', [
        'lists'        => $options,
        'metadata'     => $metadata,
        'canCustomCss' => current_user_can('unfiltered_html'),
        'legacyCss'    => [
            'collect'     => simplekitmailing_get_default_collect_css(),
            'unsubscribe' => simplekitmailing_get_default_unsubscribe_css(),
            'confirm'     => simplekitmailing_get_default_confirm_css(),
        ],
    ]);
}

// ---------------------------------------------------------------------------
// Registration from metadata
// ---------------------------------------------------------------------------
add_action('init', 'simplekitmailing_register_blocks', 10);

function simplekitmailing_register_blocks() {
    foreach (['collect', 'unsubscribe', 'confirm'] as $slug) {
        register_block_type_from_metadata(SIMPLEKITMAILING_PLUGIN_DIR . 'blocks/' . $slug);
    }
}

// ---------------------------------------------------------------------------
// Custom CSS policy
// ---------------------------------------------------------------------------
function simplekitmailing_can_use_custom_css($post_id = 0) {
    $post_id = $post_id ? (int) $post_id : (int) get_the_ID();
    if (!$post_id) {
        return false;
    }

    $author_id = (int) get_post_field('post_author', $post_id);

    return $author_id > 0 && user_can($author_id, 'unfiltered_html');
}

function simplekitmailing_sanitize_block_css($css) {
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

/**
 * Scoped custom CSS of one block instance, or '' when it must not be printed.
 *
 * @param array  $attributes  Block attributes.
 * @param string $instance_id Instance class.
 * @param string $type        collect|unsubscribe|confirm.
 * @param int    $post_id     Post that contains the block.
 * @return string
 */
function simplekitmailing_get_scoped_css($attributes, $instance_id, $type, $post_id = 0) {
    $css = isset($attributes['custom_css']) && is_scalar($attributes['custom_css'])
        ? (string) $attributes['custom_css']
        : '';

    if ($css === '' || simplekitmailing_is_legacy_default_css($css, $type)) {
        return '';
    }

    if (!simplekitmailing_can_use_custom_css($post_id)) {
        return '';
    }

    $css = simplekitmailing_sanitize_block_css($css);
    if ($css === '') {
        return '';
    }

    return '<style>.' . esc_attr($instance_id) . " {\n" . $css . "\n}</style>";
}

/**
 * Resolve the post ID that contains the block being rendered.
 *
 * @param WP_Block|null $block Block instance.
 * @return int
 */
function simplekitmailing_block_post_id($block) {
    if (is_object($block) && isset($block->context['postId'])) {
        return (int) $block->context['postId'];
    }

    return (int) get_the_ID();
}

// ---------------------------------------------------------------------------
// Frontend rendering: Collect
// ---------------------------------------------------------------------------
function simplekitmailing_render_block($attributes, $content = '', $block = null) {
    $list_id = isset($attributes['list_id']) ? (int) $attributes['list_id'] : 0;

    // If no list_id defined, use the first list.
    if (!$list_id) {
        $lists   = simplekitmailing_get_lists();
        $list_id = !empty($lists) ? (int) $lists[0]->id : 0;
    }

    $block_title       = !empty($attributes['title']) ? $attributes['title'] : simplekitmailing_get_block_text($list_id, 'block_title', __('Receive our news', 'simplekitmailing'));
    $email_placeholder = simplekitmailing_get_block_text($list_id, 'email_placeholder', __('Enter your email', 'simplekitmailing'));
    $name_placeholder  = simplekitmailing_get_block_text($list_id, 'name_placeholder', __('Enter your name', 'simplekitmailing'));
    $phone_placeholder = simplekitmailing_get_block_text($list_id, 'phone_placeholder', __('Enter your phone / WhatsApp', 'simplekitmailing'));
    $agree_text        = simplekitmailing_get_block_text($list_id, 'agree_text', __('I agree with the terms of registration', 'simplekitmailing'));
    $submit_text       = simplekitmailing_get_block_text($list_id, 'submit_text', __('Subscribe', 'simplekitmailing'));
    $sending_text      = simplekitmailing_get_block_text($list_id, 'sending_text', __('Sending...', 'simplekitmailing'));
    $success_message   = simplekitmailing_get_block_text($list_id, 'success_message', __('Registration successful!', 'simplekitmailing'));

    $collect_name  = simplekitmailing_get_collect_name($list_id);
    $collect_phone = simplekitmailing_get_collect_phone($list_id);

    $protection     = simplekitmailing_get_protection($list_id);
    $recaptcha_key  = ($protection === 'recaptcha') ? simplekitmailing_get_recaptcha_site_key($list_id) : '';
    $use_recaptcha  = ($recaptcha_key !== '');

    $post_id     = simplekitmailing_block_post_id($block);
    $instance_id = wp_unique_id('simplekitmailing-');
    $wrapper     = get_block_wrapper_attributes([
        'class' => 'simplekitmailing-collect-block ' . $instance_id,
    ]);

    simplekitmailing_enqueue_frontend_assets();

    if ($use_recaptcha) {
        simplekitmailing_enqueue_recaptcha($recaptcha_key);
    }

    $scoped_css  = simplekitmailing_get_scoped_css($attributes, $instance_id, 'collect', $post_id);
    $email_id    = $instance_id . '-email';
    $name_id     = $instance_id . '-name';
    $phone_id    = $instance_id . '-phone';
    $message_id  = $instance_id . '-message';

    $form_data = [
        'data-skm-collect'       => '1',
        'data-list-id'           => (string) $list_id,
        'data-required-name'     => $collect_name ? '1' : '0',
        'data-required-phone'    => $collect_phone ? '1' : '0',
        'data-success-message'   => (string) $success_message,
        'data-submit-text'       => (string) $submit_text,
        'data-sending-text'      => (string) $sending_text,
        'data-recaptcha-key'     => (string) $recaptcha_key,
    ];

    $attributes_html = '';
    foreach ($form_data as $key => $value) {
        $attributes_html .= ' ' . $key . '="' . esc_attr($value) . '"';
    }

    ob_start();
    ?>
    <div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
        <?php echo $scoped_css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized above. ?>

        <?php if (!empty($block_title)) : ?>
            <h3><?php echo esc_html($block_title); ?></h3>
        <?php endif; ?>

        <form class="simplekitmailing-form" method="post"<?php echo $attributes_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>>
            <div class="sm-field">
                <label class="screen-reader-text" for="<?php echo esc_attr($email_id); ?>">
                    <?php esc_html_e('Email address', 'simplekitmailing'); ?>
                </label>
                <input type="email" id="<?php echo esc_attr($email_id); ?>" name="sm_email"
                       placeholder="<?php echo esc_attr($email_placeholder); ?>"
                       aria-describedby="<?php echo esc_attr($message_id); ?>" required />
            </div>

            <?php if ($collect_name) : ?>
                <div class="sm-field">
                    <label class="screen-reader-text" for="<?php echo esc_attr($name_id); ?>">
                        <?php esc_html_e('Name', 'simplekitmailing'); ?>
                    </label>
                    <input type="text" id="<?php echo esc_attr($name_id); ?>" name="sm_name"
                           placeholder="<?php echo esc_attr($name_placeholder); ?>"
                           aria-describedby="<?php echo esc_attr($message_id); ?>" required />
                </div>
            <?php endif; ?>

            <?php if ($collect_phone) : ?>
                <div class="sm-field">
                    <label class="screen-reader-text" for="<?php echo esc_attr($phone_id); ?>">
                        <?php esc_html_e('Phone / WhatsApp', 'simplekitmailing'); ?>
                    </label>
                    <input type="tel" id="<?php echo esc_attr($phone_id); ?>" name="sm_phone"
                           placeholder="<?php echo esc_attr($phone_placeholder); ?>"
                           aria-describedby="<?php echo esc_attr($message_id); ?>" required />
                </div>
            <?php endif; ?>

            <div class="sm-field">
                <label>
                    <input type="checkbox" name="sm_agree" value="1" required />
                    <span><?php echo esc_html($agree_text); ?></span>
                </label>
            </div>

            <?php if ($use_recaptcha) : ?>
                <input type="hidden" name="sm_recaptcha_token" value="" />
            <?php endif; ?>

            <div class="sm-field">
                <button type="submit" class="sm-submit"><?php echo esc_html($submit_text); ?></button>
            </div>

            <div class="sm-message" id="<?php echo esc_attr($message_id); ?>" role="status" aria-live="polite"></div>

            <noscript>
                <p class="sm-message error"><?php esc_html_e('JavaScript is required to subscribe. Please enable it and try again.', 'simplekitmailing'); ?></p>
            </noscript>
        </form>
    </div>
    <?php
    return ob_get_clean();
}

// ---------------------------------------------------------------------------
// Frontend rendering: Unsubscribe
// ---------------------------------------------------------------------------
function simplekitmailing_render_unsubscribe_block($attributes, $content = '', $block = null) {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The signed token is verified below before any change.
    $email = isset($_GET['em']) ? sanitize_email(wp_unslash($_GET['em'])) : '';
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The signed token is verified below before any change.
    $list_id = isset($_GET['list_id']) ? absint($_GET['list_id']) : 0;
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The signed token is verified below before any change.
    $token = isset($_GET['skm_token']) ? sanitize_text_field(wp_unslash($_GET['skm_token'])) : '';

    $unsub_title         = !empty($attributes['title']) ? $attributes['title'] : simplekitmailing_get_block_text($list_id, 'unsub_title', __('Unsubscribe email', 'simplekitmailing'));
    $unsub_message       = !empty($attributes['message']) ? $attributes['message'] : simplekitmailing_get_block_text($list_id, 'unsub_message', __('Your email has been removed from our mailing list.', 'simplekitmailing'));
    $unsub_error_message = !empty($attributes['error_message']) ? $attributes['error_message'] : simplekitmailing_get_block_text($list_id, 'unsub_error_message', __('The email address was not found in our mailing list.', 'simplekitmailing'));
    $unsub_no_email      = simplekitmailing_get_block_text($list_id, 'unsub_no_email', __('No email provided for unsubscription.', 'simplekitmailing'));
    $unsub_invalid       = __('This unsubscribe link is invalid or has expired. Please use the link from the most recent email.', 'simplekitmailing');

    $state = 'no-email';

    if ($email !== '' && is_email($email)) {
        $state = 'invalid';

        if (function_exists('simplekitmailing_verify_unsubscribe_token')
            && simplekitmailing_verify_unsubscribe_token($email, $list_id, $token)
        ) {
            global $wpdb;

            $table_subscribers = $wpdb->prefix . 'sm_subscribers';
            $table_removed     = $wpdb->prefix . 'sm_removed';
            $table_pending     = $wpdb->prefix . 'sm_pending';
            $deleted_total     = 0;

            if ($list_id) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
                $deleted = $wpdb->delete($table_subscribers, ['email' => $email, 'list_id' => $list_id]);
                if ($deleted !== false) {
                    $deleted_total += $deleted;
                }
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
                $deleted = $wpdb->delete($table_pending, ['email' => $email, 'list_id' => $list_id]);
                if ($deleted !== false) {
                    $deleted_total += $deleted;
                }

                if ($deleted_total > 0) {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
                    $wpdb->replace($table_removed, ['list_id' => $list_id, 'email' => $email]);
                    $state = 'success';
                }
            } else {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
                $subs = $wpdb->get_results($wpdb->prepare("SELECT DISTINCT list_id FROM %i WHERE email = %s", $table_subscribers, $email));

                foreach ((array) $subs as $sub) {
                    $lid = $sub->list_id ?: 0;

                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
                    $deleted = $wpdb->delete($table_subscribers, ['email' => $email, 'list_id' => $lid]);
                    if ($deleted !== false) {
                        $deleted_total += $deleted;
                    }
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
                    $deleted = $wpdb->delete($table_pending, ['email' => $email, 'list_id' => $lid]);
                    if ($deleted !== false) {
                        $deleted_total += $deleted;
                    }
                }

                if ($deleted_total > 0) {
                    foreach ((array) $subs as $sub) {
                        $lid = $sub->list_id ?: 0;
                        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
                        $wpdb->replace($table_removed, ['list_id' => $lid, 'email' => $email]);
                    }
                    $state = 'success';
                }
            }
        }
    }

    $post_id     = simplekitmailing_block_post_id($block);
    $instance_id = wp_unique_id('simplekitmailing-');
    $wrapper     = get_block_wrapper_attributes([
        'class' => 'simplekitmailing-unsubscribe-block ' . $instance_id,
    ]);

    simplekitmailing_enqueue_frontend_assets();

    $scoped_css = simplekitmailing_get_scoped_css($attributes, $instance_id, 'unsubscribe', $post_id);

    ob_start();
    ?>
    <div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
        <?php echo $scoped_css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized above. ?>

        <?php if (!empty($unsub_title)) : ?>
            <h2><?php echo esc_html($unsub_title); ?></h2>
        <?php endif; ?>

        <?php if ($state === 'success') : ?>
            <div class="sm-unsubscribed">
                <p><?php echo esc_html($unsub_message); ?></p>
                <p><strong><?php echo esc_html($email); ?></strong></p>
            </div>
        <?php elseif ($state === 'invalid') : ?>
            <div class="sm-no-email">
                <p><?php echo esc_html($unsub_invalid); ?></p>
            </div>
        <?php elseif ($state === 'no-email') : ?>
            <div class="sm-no-email">
                <p><?php echo esc_html($unsub_no_email); ?></p>
                <p><?php echo esc_html($unsub_error_message); ?></p>
            </div>
        <?php else : ?>
            <div class="sm-no-email">
                <p><?php echo esc_html($unsub_error_message); ?></p>
                <p><strong><?php echo esc_html($email); ?></strong></p>
            </div>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

// ---------------------------------------------------------------------------
// Frontend rendering: Confirm (double opt-in)
// ---------------------------------------------------------------------------
function simplekitmailing_render_confirm_block($attributes, $content = '', $block = null) {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display of the POST handler result.
    $result_status = isset($_GET['sm_confirm']) ? sanitize_key(wp_unslash($_GET['sm_confirm'])) : '';
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display of the POST handler result.
    $result_email = isset($_GET['sm_email']) ? sanitize_email(wp_unslash($_GET['sm_email'])) : '';
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The confirmation code is only a value of the POST form built below.
    $email = isset($_GET['sm_email']) ? sanitize_email(wp_unslash($_GET['sm_email'])) : '';
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The confirmation code is only a value of the POST form built below.
    $code = isset($_GET['sm_code']) ? sanitize_text_field(wp_unslash($_GET['sm_code'])) : '';
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The confirmation code is only a value of the POST form built below.
    $list_id = isset($_GET['list_id']) ? absint($_GET['list_id']) : 0;

    $title           = !empty($attributes['title']) ? $attributes['title'] : __('Confirm your subscription', 'simplekitmailing');
    $success_message = !empty($attributes['success_message']) ? $attributes['success_message'] : __('Your email has been confirmed! You are now subscribed to our mailing list.', 'simplekitmailing');
    $error_message   = !empty($attributes['error_message']) ? $attributes['error_message'] : __('Invalid or expired confirmation link. Please try registering again.', 'simplekitmailing');
    $removed_message = !empty($attributes['removed_message']) ? $attributes['removed_message'] : __('This email is in our removed list and cannot be subscribed.', 'simplekitmailing');

    $state = 'error';

    if ($result_status === 'confirmed') {
        $state = 'success';
    } elseif ($result_status === 'removed') {
        $state = 'removed';
    } elseif ($email !== '' && $code !== '' && is_email($email)) {
        $state = 'confirm';
    }

    $post_id     = simplekitmailing_block_post_id($block);
    $instance_id = wp_unique_id('simplekitmailing-');
    $wrapper     = get_block_wrapper_attributes([
        'class' => 'simplekitmailing-confirm-block ' . $instance_id,
    ]);

    simplekitmailing_enqueue_frontend_assets();

    $scoped_css = simplekitmailing_get_scoped_css($attributes, $instance_id, 'confirm', $post_id);
    $redirect   = $post_id ? get_permalink($post_id) : '';
    if (!$redirect) {
        $redirect = home_url('/');
    }

    ob_start();
    ?>
    <div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
        <?php echo $scoped_css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized above. ?>

        <?php if (!empty($title)) : ?>
            <h2><?php echo esc_html($title); ?></h2>
        <?php endif; ?>

        <?php if ($state === 'success') : ?>
            <div class="sm-confirm-success">
                <p><?php echo esc_html($success_message); ?></p>
                <?php if ($result_email !== '') : ?>
                    <p><strong><?php echo esc_html($result_email); ?></strong></p>
                <?php endif; ?>
            </div>
        <?php elseif ($state === 'removed') : ?>
            <div class="sm-confirm-error">
                <p><?php echo esc_html($removed_message); ?></p>
            </div>
        <?php elseif ($state === 'confirm') : ?>
            <form class="simplekitmailing-confirm-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="simplekitmailing_confirm" />
                <input type="hidden" name="sm_email" value="<?php echo esc_attr($email); ?>" />
                <input type="hidden" name="sm_code" value="<?php echo esc_attr($code); ?>" />
                <input type="hidden" name="list_id" value="<?php echo esc_attr((string) $list_id); ?>" />
                <input type="hidden" name="redirect_to" value="<?php echo esc_url($redirect); ?>" />
                <?php wp_nonce_field('simplekitmailing_confirm_' . $code, 'skm_confirm_nonce'); ?>
                <p><?php esc_html_e('Click the button below to confirm your subscription.', 'simplekitmailing'); ?></p>
                <button type="submit" class="sm-submit"><?php esc_html_e('Confirm subscription', 'simplekitmailing'); ?></button>
            </form>
        <?php else : ?>
            <div class="sm-confirm-error">
                <p><?php echo esc_html($error_message); ?></p>
            </div>
        <?php endif; ?>

        <p class="sm-home-link">
            <a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Back to home', 'simplekitmailing'); ?></a>
        </p>
    </div>
    <?php
    return ob_get_clean();
}

// ---------------------------------------------------------------------------
// Confirmation form handler (POST only, so link scanners cannot confirm)
// ---------------------------------------------------------------------------
add_action('admin_post_simplekitmailing_confirm', 'simplekitmailing_handle_confirm_request');
add_action('admin_post_nopriv_simplekitmailing_confirm', 'simplekitmailing_handle_confirm_request');

function simplekitmailing_handle_confirm_request() {
    $email      = isset($_POST['sm_email']) ? sanitize_email(wp_unslash($_POST['sm_email'])) : '';
    $code       = isset($_POST['sm_code']) ? sanitize_text_field(wp_unslash($_POST['sm_code'])) : '';
    $list_id    = isset($_POST['list_id']) ? absint($_POST['list_id']) : 0;
    $nonce      = isset($_POST['skm_confirm_nonce']) ? sanitize_text_field(wp_unslash($_POST['skm_confirm_nonce'])) : '';
    $redirect   = isset($_POST['redirect_to']) ? esc_url_raw(wp_unslash($_POST['redirect_to'])) : '';

    $redirect = wp_validate_redirect($redirect, home_url('/'));

    if ($code === '' || !is_email($email) || !wp_verify_nonce($nonce, 'simplekitmailing_confirm_' . $code)) {
        wp_safe_redirect(add_query_arg('sm_confirm', 'expired', $redirect));
        exit;
    }

    $result = simplekitmailing_confirm_subscription($email, $code, $list_id);
    $status = in_array($result, ['confirmed', 'removed'], true) ? $result : 'error';

    wp_safe_redirect(add_query_arg([
        'sm_confirm' => $status,
        'sm_email'   => rawurlencode($email),
    ], $redirect));
    exit;
}
