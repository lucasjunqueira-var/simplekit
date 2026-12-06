<?php
defined('ABSPATH') or exit;

// ---------------------------------------------------------------------------
// Helper: resolve an uploaded image URL to a favicon-sized version
// ---------------------------------------------------------------------------
function simplekitsharing_resolve_favicon_url($url, $attachment_id = 0) {
    if (empty($url) && !$attachment_id) {
        return '';
    }

    $attachment_id = (int) $attachment_id;
    if (!$attachment_id && $url !== '') {
        $attachment_id = (int) attachment_url_to_postid($url);
    }

    if ($attachment_id) {
        $sized = wp_get_attachment_image_src($attachment_id, [32, 32], true);
        if ($sized && !empty($sized[0])) {
            return $sized[0];
        }

        $thumb = wp_get_attachment_image_src($attachment_id, 'thumbnail', true);
        if ($thumb && !empty($thumb[0])) {
            return $thumb[0];
        }
    }

    return $url;
}

// ---------------------------------------------------------------------------
// Get sharing data for current page / post
// ---------------------------------------------------------------------------
function simplekitsharing_get_current_data() {
    $general = simplekitsharing_get_general_settings();
    $data    = $general;

    if (is_singular(simplekitsharing_post_types())) {
        $post_id = (int) get_queried_object_id();
        $keys    = simplekitsharing_meta_keys();

        $post_icon        = get_post_meta($post_id, $keys['icon'], true);
        $post_icon_id     = (int) get_post_meta($post_id, $keys['icon_id'], true);
        $post_share_text  = get_post_meta($post_id, $keys['share_text'], true);
        $post_share_image = get_post_meta($post_id, $keys['share_image'], true);
        $post_image_id    = (int) get_post_meta($post_id, $keys['share_image_id'], true);
        $post_tags        = get_post_meta($post_id, $keys['tags'], true);

        if (!empty($post_icon)) {
            $data['icon']    = $post_icon;
            $data['icon_id'] = $post_icon_id;
        }
        if (!empty($post_share_text)) {
            $data['share_text'] = $post_share_text;
        }
        if (!empty($post_share_image)) {
            $data['share_image']    = $post_share_image;
            $data['share_image_id'] = $post_image_id;
        }
        if (!empty($post_tags)) {
            $data['tags'] = $post_tags;
        }
    }

    /**
     * Filter the sharing data before it is printed.
     *
     * @param array $data Icon, share text, share image, tags and their IDs.
     */
    return (array) apply_filters('simplekitsharing_meta_tags_data', $data);
}

// ---------------------------------------------------------------------------
// Get the share title
// ---------------------------------------------------------------------------
function simplekitsharing_get_share_title() {
    if (is_front_page() || is_home()) {
        $name = wp_strip_all_tags((string) get_bloginfo('name'));
        if ($name !== '') {
            return $name;
        }
    }

    if (is_singular()) {
        $title = wp_strip_all_tags(get_the_title(get_queried_object_id()));
        if ($title !== '') {
            return $title;
        }
    }

    return wp_strip_all_tags(wp_get_document_title());
}

// ---------------------------------------------------------------------------
// Get the share description
// ---------------------------------------------------------------------------
function simplekitsharing_get_share_description($data) {
    if (!empty($data['share_text'])) {
        return wp_strip_all_tags((string) $data['share_text']);
    }

    if (is_singular()) {
        $post = get_post(get_queried_object_id());
        if ($post) {
            if (!empty($post->post_excerpt)) {
                return wp_strip_all_tags($post->post_excerpt);
            }

            $content = wp_strip_all_tags(strip_shortcodes((string) $post->post_content));
            if ($content !== '') {
                return wp_trim_words($content, 55, '…');
            }
        }
    }

    return wp_strip_all_tags((string) get_bloginfo('description'));
}

// ---------------------------------------------------------------------------
// Get the current page URL
// ---------------------------------------------------------------------------
function simplekitsharing_get_current_url() {
    if (is_singular()) {
        $permalink = get_permalink(get_queried_object_id());
        if ($permalink) {
            $page = (int) get_query_var('page');
            if ($page > 1) {
                return trailingslashit($permalink) . user_trailingslashit($page, 'single_paged');
            }

            return $permalink;
        }
    }

    if (is_front_page() || is_home()) {
        return home_url('/');
    }

    if (is_search() || is_archive() || is_home()) {
        $page = max(1, (int) get_query_var('paged'), (int) get_query_var('page'));
        $url  = get_pagenum_link($page, false);
        if ($url) {
            return $url;
        }
    }

    global $wp;
    $request = isset($wp->request) ? (string) $wp->request : '';

    return home_url(add_query_arg([], $request));
}

// ---------------------------------------------------------------------------
// Resolve the share image (meta, featured image or global default)
// ---------------------------------------------------------------------------
function simplekitsharing_get_share_image_data($data) {
    $image = [
        'url'    => '',
        'width'  => 0,
        'height' => 0,
        'alt'    => '',
    ];

    $attachment_id = !empty($data['share_image_id']) ? (int) $data['share_image_id'] : 0;
    $url           = !empty($data['share_image']) ? (string) $data['share_image'] : '';

    if (!$url && !$attachment_id && is_singular() && has_post_thumbnail(get_queried_object_id())) {
        $attachment_id = (int) get_post_thumbnail_id(get_queried_object_id());
    }

    if ($attachment_id) {
        $src = wp_get_attachment_image_src($attachment_id, 'large');
        if ($src) {
            $image['url']    = $src[0];
            $image['width']  = (int) $src[1];
            $image['height'] = (int) $src[2];
            $image['alt']    = (string) get_post_meta($attachment_id, '_wp_attachment_image_alt', true);
        }
    }

    if ($image['url'] === '' && $url !== '') {
        $image['url'] = $url;
    }

    return $image;
}

// ---------------------------------------------------------------------------
// Output social sharing meta tags in <head>
// ---------------------------------------------------------------------------
add_action('wp_head', 'simplekitsharing_output_meta_tags', (int) apply_filters('simplekitsharing_meta_tags_priority', 1));

function simplekitsharing_output_meta_tags() {
    if (is_feed()) {
        return;
    }

    /**
     * Whether the plugin should print its sharing meta tags.
     *
     * Integrations (SEO plugins, custom head managers) can return false to
     * avoid duplicated Open Graph and Twitter Card tags.
     *
     * @param bool $enabled Default true.
     */
    if (!apply_filters('simplekitsharing_output_meta_tags', true)) {
        return;
    }

    $data        = simplekitsharing_get_current_data();
    $title       = simplekitsharing_get_share_title();
    $description = simplekitsharing_get_share_description($data);
    $url         = simplekitsharing_get_current_url();
    $image       = simplekitsharing_get_share_image_data($data);
    $icon_url    = !empty($data['icon']) ? (string) $data['icon'] : '';
    $icon_id     = !empty($data['icon_id']) ? (int) $data['icon_id'] : 0;
    $tags        = !empty($data['tags']) ? (string) $data['tags'] : '';
    $site_name   = get_bloginfo('name');
    $locale      = str_replace('-', '_', (string) get_bloginfo('language'));

    $og_type = is_singular('post') ? 'article' : 'website';

    $twitter_site = trim((string) get_option('simplekitsharing_twitter_site', ''));
    if ($twitter_site !== '' && strpos($twitter_site, '@') !== 0) {
        $twitter_site = '@' . ltrim($twitter_site, '@');
    }

    echo "\n<!-- Simple Kit Sharing Meta Tags -->\n";

    // Favicon / Icon – resolved to a properly sized version for browser tabs.
    // Skipped when the site already uses the core Site Icon, to avoid duplicate
    // rel="icon" tags.
    if ($icon_url !== '' && !get_site_icon_url()) {
        $favicon_url = simplekitsharing_resolve_favicon_url($icon_url, $icon_id);
        if ($favicon_url !== '') {
            echo '<link rel="icon" href="' . esc_url($favicon_url) . '" sizes="32x32" />' . "\n";
            echo '<link rel="shortcut icon" href="' . esc_url($favicon_url) . '" />' . "\n";
        }
    }

    // Article tags – one element per tag, as expected by the Open Graph spec.
    if ($tags !== '') {
        foreach (array_filter(array_map('trim', explode(',', $tags))) as $tag) {
            echo '<meta property="article:tag" content="' . esc_attr($tag) . '" />' . "\n";
        }
    }

    // Open Graph
    echo '<meta property="og:title" content="' . esc_attr($title) . '" />' . "\n";
    echo '<meta property="og:description" content="' . esc_attr($description) . '" />' . "\n";
    echo '<meta property="og:url" content="' . esc_url($url) . '" />' . "\n";
    echo '<meta property="og:site_name" content="' . esc_attr($site_name) . '" />' . "\n";
    echo '<meta property="og:type" content="' . esc_attr($og_type) . '" />' . "\n";

    if ($locale !== '') {
        echo '<meta property="og:locale" content="' . esc_attr($locale) . '" />' . "\n";
    }

    if ($image['url'] !== '') {
        echo '<meta property="og:image" content="' . esc_url($image['url']) . '" />' . "\n";

        if ($image['width'] > 0 && $image['height'] > 0) {
            echo '<meta property="og:image:width" content="' . (int) $image['width'] . '" />' . "\n";
            echo '<meta property="og:image:height" content="' . (int) $image['height'] . '" />' . "\n";
        }

        if ($image['alt'] !== '') {
            echo '<meta property="og:image:alt" content="' . esc_attr($image['alt']) . '" />' . "\n";
        }
    }

    // Twitter Cards
    echo '<meta name="twitter:card" content="' . ($image['url'] !== '' ? 'summary_large_image' : 'summary') . '" />' . "\n";
    echo '<meta name="twitter:title" content="' . esc_attr($title) . '" />' . "\n";
    echo '<meta name="twitter:description" content="' . esc_attr($description) . '" />' . "\n";

    if ($twitter_site !== '') {
        echo '<meta name="twitter:site" content="' . esc_attr($twitter_site) . '" />' . "\n";
    }

    if ($image['url'] !== '') {
        echo '<meta name="twitter:image" content="' . esc_url($image['url']) . '" />' . "\n";

        if ($image['alt'] !== '') {
            echo '<meta name="twitter:image:alt" content="' . esc_attr($image['alt']) . '" />' . "\n";
        }
    }

    echo "<!-- / Simple Kit Sharing Meta Tags -->\n\n";
}
