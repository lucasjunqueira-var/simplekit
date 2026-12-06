=== Simple Kit Sharing ===
Contributors: chokito76
Tags: sharing, social sharing, open graph, twitter cards, meta tags
Requires at least: 6.8
Tested up to: 7.1
Stable tag: 1.4.2
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Donate link: https://www.paypal.com/donate?token=v4gcsUlC7vfpl1Ah1hB22_b3vEKPPsimiFHbrFsqccIAUPdaYtAy_f_UkJWTT7uoeEfRfX2QRUd8sRaY

Manage social sharing meta tags (Open Graph, Twitter Cards) for pages and posts.

== Description ==

Simple Kit Sharing automatically inserts Open Graph and Twitter Card meta tags into the head section of your pages, ensuring proper link previews when shared on social media platforms.

= Features =

* Open Graph (og:) meta tags for title, description, image, and more
* Twitter Card meta tags for rich link previews
* Per-page override via meta box in the post/page editor
* Custom favicon / icon support with automatic size optimization
* Article tag support for content categorization
* Lightweight — no external dependencies

== Installation ==

1. Upload the `simplekitsharing` folder to `/wp-content/plugins/` (or install it from Plugins > Add New).
2. Activate the plugin through the Plugins screen.
3. Open **SK Sharing > Global** to set the default icon, share text, share image, tags and the optional Twitter/X account.
4. Edit any post or page: in the block editor use the **Sharing** panel in the document sidebar; in the classic editor use the **Simple Kit Sharing** box.

== Frequently Asked Questions ==

= What are the best image formats for icons and sharing? =
Icons work best with 512x512 pixel PNG images, which can contain transparency. The recommended format for sharing images is 1200x630 pixel JPEGs with a quality of around 60%.

== Screenshots ==

1. Plugin global sharing configuration.
2. Plugin individual page configuration.

== Upgrade Notice ==

= 1.4.2 =
Settings now show the "Settings saved" notice, the media library only loads where it is used, the Donate form no longer exposes a personal e-mail, the icon is skipped when the core Site Icon is set, and `twitter:image:alt` is emitted. Existing settings and post meta are unchanged.

= 1.4.1 =
Adds a "Sharing" panel to the block editor, registers the sharing fields in the REST API and fixes the generated Open Graph/Twitter tags (canonical URL, excerpt and featured-image fallbacks, og:locale, image dimensions, opt-out filter). Existing meta boxes and saved values keep working.

= 1.4.0 =
Initial release.

== Changelog ==

= 1.4.2 =
* The settings page now prints `settings_errors()` ("Settings saved") and no longer calls `do_settings_sections()` without registered sections.
* The media library is enqueued only on the Global settings page and on the classic editor screens; `assets/admin.js` is no longer loaded in the block editor where the media picker is not rendered.
* Donate form uses the same PayPal donation token as the readme (no personal e-mail in the page source), opens with `rel="noopener noreferrer"` and the donation notice sanitizes the `page` parameter.
* The meta box save handler ignores non-scalar payloads instead of clearing the stored value.
* Favicon links are skipped when the core Site Icon is configured, avoiding duplicate `rel="icon"` tags; `og:url` now follows `<!--nextpage-->` pagination and `twitter:image:alt` is emitted.
* No-op activation/deactivation hooks removed; lifecycle cleanup stays in `uninstall.php`.
* `readme.txt` gained an Installation section and a fixed FAQ, and `README.md` documents the block editor panel.

= 1.4.1 =
* New "Sharing" document settings panel in the block editor: the four share fields are registered with `register_post_meta()` (REST + `edit_post` capability) and edited through `useEntityProp`, with `MediaUpload` controls that keep the attachment ID.
* The classic meta box is hidden in the block editor and preserved for the classic editor; the fields are saved with the right sanitizer per type (textarea keeps line breaks, image URLs use `esc_url_raw`, attachment IDs stored).
* The media library is only enqueued on the post types that expose the fields, `assets/admin.js` declares the media dependency and the admin/editor scripts now load their translations.
* `og:url` uses the post permalink (and the paginated link on archives), `og:title` strips HTML, `og:description` falls back to the excerpt/content and `og:image` falls back to the featured image (with `og:image:width/height/alt`).
* Added `og:locale`, repeated `article:tag` elements, `twitter:site` (new setting) and `twitter:card` that degrades to `summary` when there is no image.
* New filters `simplekitsharing_output_meta_tags` (disable the output), `simplekitsharing_meta_tags_priority`, `simplekitsharing_meta_tags_data` and `simplekitsharing_post_types` to avoid conflicts with SEO plugins and support custom post types.
* The donation notice no longer prints an inline script, and the plugin now removes its options, post meta and user meta on uninstall.

= 1.4.0 =
* Simple Kit plugins normalization

= 1.0.0 =
* Initial release
