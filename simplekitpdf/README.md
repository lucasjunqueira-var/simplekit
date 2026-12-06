# Simple Kit PDF

Use this plugin to easily and quickly display PDFs on your pages and posts.

## Highlights

- Quick import of PDFs using the block editor.
- Display customization.

## How the plugin works

On your page or post, include the PDF importer block.

<img width="1920" height="913" alt="pdf" src="https://github.com/user-attachments/assets/3988249d-1ac0-462a-9ccd-f523fbe03ff8" />

Select the file to display from your media folder or specify the URL of a PDF file hosted on your website. After that, make some adjustments:
1. What is the display height? A fixed size? The height of the first page? The size of the entire PDF content?
2. Should the PDF viewer toolbar appear, with pagination, zoom, and other tools?
3. If the toolbar is displayed, include a button to download the PDF?

## Mozilla pdf.js

This plugin uses the Mozilla pdf.js project to display content. This project is licensed under Apache-2.0. To learn more, visit: https://mozilla.github.io/pdf.js/

The bundled build (`assets/pdfjs/`) is made of ES modules, so browsers require a JavaScript MIME type for
`pdf.mjs`, `pdf.worker.mjs` and `pdf_viewer.mjs`. Because several hosts answer `.mjs` requests with
`text/plain` - which makes the browser block the module with a "disallowed MIME type" error - the plugin
streams those three files through [`serve-pdfjs.php`](serve-pdfjs.php:1), which sends
`Content-Type: text/javascript`.

`assets/pdfjs/.htaccess` and `assets/pdfjs/web.config` declare the same MIME type for servers that can be
configured that way (Apache/LiteSpeed and IIS). When the server is already correct, the handler can be
skipped:

```php
add_filter( 'simplekitpdf_use_pdfjs_asset_handler', '__return_false' );
```
