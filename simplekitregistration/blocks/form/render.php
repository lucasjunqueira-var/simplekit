<?php
/**
 * Server render for the Simple Kit Registration form block.
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Block default content.
 * @var WP_Block $block      Block instance.
 */

defined('ABSPATH') or exit;

$attributes = isset($attributes) && is_array($attributes) ? $attributes : array();
$form       = simplekitregistration_resolve_form_from_attributes($attributes);

if (!$form) {
    if (is_user_logged_in() && current_user_can('edit_posts')) {
        echo '<p class="skr-message error">' . esc_html__('Form not found.', 'simplekitregistration') . '</p>';
        return;
    }

    echo '<p>' . esc_html__('Form not found.', 'simplekitregistration') . '</p>';
    return;
}

echo simplekitregistration_render_form( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped internally.
    $form,
    get_block_wrapper_attributes(array('class' => 'skr-form-block'))
);
