<?php
/**
 * Server render for the Simple Kit Form block.
 *
 * @package SimpleKitForms
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Saved content (unused for this dynamic block).
 * @var WP_Block $block      Block instance.
 */

defined('ABSPATH') || exit;

$simplekitforms_form_id = isset($attributes['form_id']) && is_scalar($attributes['form_id'])
    ? absint($attributes['form_id'])
    : 0;

if (!$simplekitforms_form_id) {
    return;
}

$simplekitforms_instance_id = wp_unique_id('simplekitforms-block-');
$simplekitforms_custom_css  = isset($attributes['custom_css']) && is_scalar($attributes['custom_css'])
    ? (string) $attributes['custom_css']
    : '';
$simplekitforms_wrapper     = get_block_wrapper_attributes(
    simplekitforms_form_container_attributes($simplekitforms_form_id, $simplekitforms_instance_id)
);
$simplekitforms_post_id     = isset($block->context['postId']) ? (int) $block->context['postId'] : (int) get_the_ID();

echo simplekitforms_render_form($simplekitforms_form_id, $simplekitforms_custom_css, $simplekitforms_wrapper, $simplekitforms_instance_id, $simplekitforms_post_id); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with escaped values in simplekitforms_render_form().
