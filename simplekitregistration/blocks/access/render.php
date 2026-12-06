<?php
/**
 * Server render for the Simple Kit Registration access block.
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Block default content.
 * @var WP_Block $block      Block instance.
 */

defined('ABSPATH') or exit;

$attributes = isset($attributes) && is_array($attributes) ? $attributes : array();

echo simplekitregistration_render_access_block($attributes); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped internally.
