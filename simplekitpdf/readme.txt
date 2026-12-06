=== Simple Kit PDF ===
Contributors: chokito76
Tags: pdf, pdf.js, embed, document viewer, gutenberg
Requires at least: 6.8
Tested up to: 7.1
Stable tag: 1.4.2
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Donate link: https://www.paypal.com/donate?token=v4gcsUlC7vfpl1Ah1hB22_b3vEKPPsimiFHbrFsqccIAUPdaYtAy_f_UkJWTT7uoeEfRfX2QRUd8sRaY

Embed PDF files in posts and pages with pdf.js, with an optional toolbar and download control.

== Description ==

Simple Kit PDF adds the "Simple Kit PDF" block to the WordPress editor. The block embeds a PDF file
that is rendered in the visitor browser by pdf.js, the open source PDF viewer maintained by Mozilla.
No external service is contacted and the file is never uploaded anywhere else.

The PDF can come from the Media Library or from a URL pointing to a file hosted on the same site. URLs
from other domains are refused.

Block settings:

* Height mode: fixed height in pixels (default 600, limited to 100-2000), first page only, or the full
  document measured from every page plus the spacing between them.
* Show toolbar (disabled by default): previous/next page, page number, zoom, fit width.
* Allow download (disabled by default, requires the toolbar): adds a download button.

The block always occupies the full width available to it. pdf.js is only loaded on pages that contain
the block, and only when the block approaches the viewport.

== Frequently Asked Questions ==

= Does the plugin send the PDF to an external server? =

No. The PDF file is fetched from your own site and rendered locally by the visitor browser. pdf.js is
bundled with the plugin, so no CDN or third-party request is involved.

= Can I embed a PDF hosted on another domain? =

No. Only files hosted on the same domain as the site can be embedded. This is validated in the block
editor and again when the page is rendered.

= Does disabling the download button protect the file? =

No. The download control is a display policy: the button and the no-JavaScript fallback link are not
printed, but a determined visitor can still read the file URL from the page source. Use a membership or
protected-files solution if the document must be restricted.

= Why are some characters missing in a PDF? =

The bundled pdf.js build leaves out the optional CJK character maps (cmaps) and standard font
fallbacks to keep the plugin small. If you add `assets/pdfjs/cmaps/` and `assets/pdfjs/standard_fonts/`,
the plugin detects them and passes the matching URLs to pdf.js automatically. PDFs that embed the fonts
avoid the issue entirely.

= How is pdf.js updated? =

The library is bundled unmodified in `assets/pdfjs/`. To update it, copy the new `build/pdf.mjs`,
`build/pdf.worker.mjs`, `web/pdf_viewer.mjs` and `web/pdf_viewer.css` files, update
`SIMPLEKITPDF_PDFJS_VERSION` and the number in `VERSION.txt`, then retest the toolbar, auto-height and
the viewer options in `assets/viewer.js` before shipping.

= The block keeps showing "Loading PDF...". =

pdf.js is loaded as a JavaScript module and uses a module worker. Some security plugins and strict
Content-Security-Policy rules block module workers. Check the browser console and allow the plugin files
to be loaded, especially assets/pdfjs/build/pdf.worker.mjs.

= The console says the pdf.js module was blocked because of a disallowed MIME type ("text/plain"). =

Some hosts do not map the `.mjs` extension to a JavaScript MIME type, so `assets/pdfjs/build/pdf.mjs`
and `assets/pdfjs/build/pdf.worker.mjs` are delivered as `text/plain`. Browsers refuse to evaluate a
module with that type and the viewer never starts.

The plugin does not depend on the server MIME table: the modules are streamed by `serve-pdfjs.php`,
which sends `Content-Type: text/javascript`. The URLs look like
`/wp-content/plugins/simplekitpdf/serve-pdfjs.php?skpdf_asset=pdf&ver=4.10.38`.

If you prefer to serve the files straight from `assets/pdfjs/`, add the MIME type to the server
(`AddType text/javascript .mjs` on Apache/LiteSpeed, or `mimeMap` on IIS - the bundled `assets/pdfjs/.htaccess`
and `assets/pdfjs/web.config` already do that) and then disable the handler:

    add_filter( 'simplekitpdf_use_pdfjs_asset_handler', '__return_false' );

Mixed caches (page cached before the update) can keep the old URLs until the page cache is purged.

== Installation ==

1. Upload the plugin folder to /wp-content/plugins/.
2. Activate the plugin through the Plugins screen.
3. Add the "Simple Kit PDF" block to a post or page.

== Changelog ==

= 1.4.2 =
* Fixed the "module blocked because of a disallowed MIME type (text/plain)" error on hosts that do not map `.mjs` to JavaScript: the pdf.js modules are now streamed by `serve-pdfjs.php` with `Content-Type: text/javascript` instead of being requested from `assets/pdfjs/`.
* `assets/viewer.js` imports the pdf.js bundles from the localized URLs (`pdfModuleUrl`, `pdfViewerModuleUrl`) instead of static relative paths, so the module URLs can change without touching the wrapper.
* If the handler cannot be reached, the wrapper retries the plain `assets/pdfjs/` URLs, keeping the viewer usable on servers that already send the right MIME type.
* New `simplekitpdf_use_pdfjs_asset_handler` filter to bypass the handler when the server already serves `.mjs` correctly; `assets/pdfjs/.htaccess` and `assets/pdfjs/web.config` cover Apache/LiteSpeed and IIS.
* The asset handler validates a whitelist of files, rejects `.`/`..` traversal and answers `304` to `If-None-Match`, with long lived immutable caching.

= 1.4.1 =
* The block is registered from `block.json` with `apiVersion` 3, textdomain, keywords, supports and server render.
* The frontend wrapper uses `get_block_wrapper_attributes()`, preserving `className` and anchor.
* Editor strings are translatable (`wp_set_script_translations`) and the POT includes the block strings.
* Styles/script are declared in the block metadata, so they load in `wp_head` even for reusable blocks and template parts.
* Visitors without a usable PDF get an accessible fallback instead of empty output, and the viewer has a labelled region.
* Attachment MIME and URL scheme/port/.pdf extension are validated; relative paths respect subdirectory installs.
* The editor mounts the media picker once and warns about HTTPS/port/.pdf mismatches.
* pdf.js receives the CMap/standard-font URLs when those folders exist, `enableXfa` is explicit, and the PDF height moved to a CSS variable.
* `[simplekitpdf]` keeps working through the same renderer and assets.

= 1.4.0 =
* Simple Kit plugins normalization

= 1.0.0 =
* Initial release.
* Simple Kit PDF block with Media Library and same-domain URL sources.
* Optional pdf.js toolbar with page navigation, zoom and fit width.
* Optional download button.

== Credits ==

This plugin bundles pdf.js 4.10.38, developed by Mozilla and contributors.
Project: https://mozilla.github.io/pdf.js/
License: Apache License 2.0 - https://www.apache.org/licenses/LICENSE-2.0
The bundled library is distributed unmodified in assets/pdfjs/, together with its LICENSE file.
