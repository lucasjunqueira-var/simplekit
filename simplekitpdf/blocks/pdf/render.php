<?php
/**
 * Server render for the Simple Kit PDF block.
 *
 * @package SimpleKitPDF
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Saved content (unused for this dynamic block).
 * @var WP_Block $block      Block instance.
 */

defined('ABSPATH') || exit;

echo simplekitpdf_render_block($attributes, $content, $block); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the renderer.
