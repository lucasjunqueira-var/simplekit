<?php
/**
 * Simple Kit PDF - bundled pdf.js ES modules.
 *
 * Maps a short key to the relative path of every file that browsers load as a
 * JavaScript module. Those files must be served with a JavaScript MIME type,
 * which is exactly what serve-pdfjs.php does.
 *
 * This file intentionally has no WordPress dependency: it is also required by
 * serve-pdfjs.php, which answers asset requests without bootstrapping the CMS.
 * Accessing it directly outputs nothing.
 *
 * @package SimpleKitPDF
 */

/**
 * Returns the bundled pdf.js modules that need a JavaScript MIME type.
 *
 * @return array<string, string> Key => path relative to assets/pdfjs/.
 */
function simplekitpdf_pdfjs_modules() {
    return array(
        'pdf'        => 'build/pdf.mjs',
        'pdf-worker' => 'build/pdf.worker.mjs',
        'pdf-viewer' => 'web/pdf_viewer.mjs',
    );
}
