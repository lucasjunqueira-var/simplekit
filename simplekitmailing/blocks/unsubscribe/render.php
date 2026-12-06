<?php
/**
 * Server render for the Simple Kit Mailing Unsubscribe block.
 *
 * @package SimpleKitMailing
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Saved content (unused for this dynamic block).
 * @var WP_Block $block      Block instance.
 */

defined('ABSPATH') || exit;

echo simplekitmailing_render_unsubscribe_block($attributes, $content, $block); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the renderer.
