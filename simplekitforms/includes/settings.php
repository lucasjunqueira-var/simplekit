<?php
defined('ABSPATH') or exit;

// ---------------------------------------------------------------------------
// Página de Configurações
// ---------------------------------------------------------------------------
function simplekitforms_page_settings() {
    if (!current_user_can('manage_options')) {
        wp_die('Access denied.');
    }

    $protection      = get_option('simplekitforms_protection', 'none');
    $recaptcha_site  = get_option('simplekitforms_recaptcha_site_key', '');
    $recaptcha_secret = simplekitforms_decrypt_value(get_option('simplekitforms_recaptcha_secret_key', ''));
    $collect_ip      = (bool) get_option('simplekitforms_collect_ip', true);

    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Simple Kit Forms Settings', 'simplekitforms'); ?></h1>
        <hr class="wp-header-end">

        <?php settings_errors(); ?>

        <form method="post" action="options.php">
            <?php settings_fields('simplekitforms_settings'); ?>

            <h2>Submission protection</h2>
            <p class="description">Choose how to protect the forms against spam and automated submissions.</p>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="protection">Protection type</label></th>
                    <td>
                        <select id="protection" name="simplekitforms_protection" onchange="toggleRecaptchaFields(this.value);">
                            <option value="none" <?php selected($protection, 'none'); ?>>No protection</option>
                            <option value="akismet" <?php selected($protection, 'akismet'); ?>>Akismet</option>
                            <option value="recaptcha" <?php selected($protection, 'recaptcha'); ?>>reCAPTCHA</option>
                        </select>
                        <p class="description">Akismet requires the Akismet plugin to be installed and active. reCAPTCHA requires valid site and secret keys from Google.</p>
                    </td>
                </tr>
            </table>

            <div id="recaptcha-settings" style="<?php echo $protection === 'recaptcha' ? '' : 'display:none;'; ?>">
                <h3>reCAPTCHA Keys</h3>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="recaptcha_site_key">Site key</label></th>
                        <td><input type="text" id="recaptcha_site_key" name="simplekitforms_recaptcha_site_key" value="<?php echo esc_attr($recaptcha_site); ?>" class="regular-text" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="recaptcha_secret_key">Secret key</label></th>
                        <td>
                            <input type="password" id="recaptcha_secret_key" name="simplekitforms_recaptcha_secret_key" value="" class="regular-text" autocomplete="new-password" placeholder="<?php echo $recaptcha_secret !== '' ? esc_attr__('Configured — leave empty to keep it', 'simplekitforms') : esc_attr__('Paste the secret key', 'simplekitforms'); ?>" />
                            <p class="description">Leave empty to keep the current key. Fill in to change it.</p>
                        </td>
                    </tr>
                </table>
            </div>

            <h2>Data collection</h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">Collect IP address</th>
                    <td>
                        <input type="hidden" name="simplekitforms_collect_ip" value="0" />
                        <label for="collect_ip">
                            <input type="checkbox" id="collect_ip" name="simplekitforms_collect_ip" value="1" <?php checked($collect_ip, true); ?> />
                            Record the visitor's IP address when saving form submissions
                        </label>
                    </td>
                </tr>
            </table>

            <script>
            function toggleRecaptchaFields(value) {
                var div = document.getElementById('recaptcha-settings');
                if (div) {
                    div.style.display = (value === 'recaptcha') ? '' : 'none';
                }
            }
            </script>

            <?php submit_button('Save settings'); ?>
        </form>
    </div>
    <?php
}

// ---------------------------------------------------------------------------
// Settings API registration
// ---------------------------------------------------------------------------
add_action('admin_init', 'simplekitforms_register_settings');

function simplekitforms_register_settings() {
    register_setting('simplekitforms_settings', 'simplekitforms_protection', [
        'type'              => 'string',
        'sanitize_callback' => 'simplekitforms_sanitize_protection_option',
        'default'           => 'none',
        'show_in_rest'      => false,
    ]);

    register_setting('simplekitforms_settings', 'simplekitforms_recaptcha_site_key', [
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default'           => '',
        'show_in_rest'      => false,
    ]);

    register_setting('simplekitforms_settings', 'simplekitforms_recaptcha_secret_key', [
        'type'              => 'string',
        'sanitize_callback' => 'simplekitforms_sanitize_secret_option',
        'default'           => '',
        'show_in_rest'      => false,
    ]);

    register_setting('simplekitforms_settings', 'simplekitforms_collect_ip', [
        'type'              => 'string',
        'sanitize_callback' => 'simplekitforms_sanitize_collect_ip_option',
        'default'           => '1',
        'show_in_rest'      => false,
    ]);
}

function simplekitforms_sanitize_protection_option($value) {
    $value = sanitize_text_field((string) $value);

    return in_array($value, ['none', 'akismet', 'recaptcha'], true) ? $value : 'none';
}

function simplekitforms_sanitize_secret_option($value) {
    $value = sanitize_text_field((string) $value);

    if ($value === '') {
        // Keep the configured secret when the password field is blank.
        return get_option('simplekitforms_recaptcha_secret_key', '');
    }

    return simplekitforms_encrypt_value($value);
}

function simplekitforms_sanitize_collect_ip_option($value) {
    return (string) $value === '1' ? '1' : '0';
}

// ---------------------------------------------------------------------------
// At-rest encryption for secrets (reCAPTCHA and SMTP passwords)
// ---------------------------------------------------------------------------
/**
 * Encryption key stored with the plugin data so a backup can be restored on
 * another site. The backup file is protected and uses a random filename.
 *
 * @return string Raw 32-byte key.
 */
function simplekitforms_get_encryption_key() {
    $stored  = get_option('simplekitforms_encryption_key', '');
    $decoded = is_string($stored) ? base64_decode($stored, true) : false;

    if (false === $decoded || strlen($decoded) !== 32) {
        $decoded = random_bytes(32);
        update_option('simplekitforms_encryption_key', base64_encode($decoded), false);
    }

    return $decoded;
}

function simplekitforms_encrypt_value($value) {
    if (!is_string($value) || $value === '') {
        return '';
    }

    if (!function_exists('openssl_encrypt') || !function_exists('random_bytes')) {
        return $value;
    }

    $key    = simplekitforms_get_encryption_key();
    $iv     = random_bytes(16);
    $cipher = openssl_encrypt($value, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);

    if (false === $cipher) {
        return $value;
    }

    return 'skfenc:' . base64_encode($iv . $cipher);
}

function simplekitforms_decrypt_value($value) {
    if (!is_string($value) || strpos($value, 'skfenc:') !== 0) {
        return $value;
    }

    $payload = base64_decode(substr($value, 7), true);
    if (false === $payload || strlen($payload) <= 16) {
        return '';
    }

    if (!function_exists('openssl_decrypt')) {
        return '';
    }

    $iv     = substr($payload, 0, 16);
    $cipher = substr($payload, 16);
    $plain  = openssl_decrypt($cipher, 'aes-256-cbc', simplekitforms_get_encryption_key(), OPENSSL_RAW_DATA, $iv);

    // Fallback for values encrypted by the first implementation (site salt).
    if (false === $plain) {
        $plain = openssl_decrypt($cipher, 'aes-256-cbc', hash('sha256', wp_salt('auth'), true), OPENSSL_RAW_DATA, $iv);
    }

    return false === $plain ? '' : $plain;
}

// ---------------------------------------------------------------------------
// Privacy policy suggestion
// ---------------------------------------------------------------------------
add_action('admin_init', 'simplekitforms_register_privacy_content');

function simplekitforms_register_privacy_content() {
    if (!function_exists('wp_add_privacy_policy_content')) {
        return;
    }

    $content  = '<p>' . esc_html__('Simple Kit Forms stores the responses submitted through the site forms, including any uploaded files. If IP collection is enabled, the visitor IP address is stored with the response.', 'simplekitforms') . '</p>';
    $content .= '<p>' . esc_html__('Form notification e-mails are sent to the address configured in each form. Uploaded files are stored in the WordPress uploads directory and are downloadable only by administrators through a permission-checked link.', 'simplekitforms') . '</p>';

    wp_add_privacy_policy_content('Simple Kit Forms', $content);
}
