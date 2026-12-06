<?php
/**
 * Server render for the Simple Kit Download block.
 *
 * @package SimpleKitDownloads
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Saved content (unused for this dynamic block).
 * @var WP_Block $block      Block instance.
 */

defined('ABSPATH') || exit;

$simplekitdownloads_download_id = isset($attributes['download_id']) && is_scalar($attributes['download_id'])
    ? absint($attributes['download_id'])
    : 0;

if (!$simplekitdownloads_download_id) {
    return;
}

$simplekitdownloads_instance_id = wp_unique_id('simplekitdownloads-');
$simplekitdownloads_wrapper     = get_block_wrapper_attributes([
    'class' => 'simplekitdownloads-block ' . $simplekitdownloads_instance_id,
]);
$simplekitdownloads_post_id     = isset($block->context['postId']) ? (int) $block->context['postId'] : (int) get_the_ID();

echo simplekitdownloads_render_button($attributes, $simplekitdownloads_wrapper, $simplekitdownloads_instance_id, $simplekitdownloads_post_id); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in simplekitdownloads_render_button().
