<?php
/**
 * Simple Kit PDF - bundled pdf.js asset handler.
 *
 * Browsers refuse to evaluate a module script (and a module worker) whose
 * response does not carry a JavaScript MIME type. Several hosts do not know the
 * ".mjs" extension and fall back to "text/plain", which produces this error
 * before any PDF is rendered:
 *
 *   Loading module from ".../assets/pdfjs/build/pdf.mjs" was blocked because
 *   of a disallowed MIME type ("text/plain").
 *
 * This handler streams the bundled pdf.js modules with
 * "Content-Type: text/javascript" so the viewer works even when the web server
 * MIME table cannot be edited. It runs before WordPress on purpose: no
 * bootstrap, no database, no cookies, no translations.
 *
 * The URL format is:
 *   /wp-content/plugins/simplekitpdf/serve-pdfjs.php?skpdf_asset=pdf&ver=4.10.38
 *
 * Only the files listed in includes/pdfjs-modules.php are served, and only
 * ".js"/".mjs" extensions are accepted.
 *
 * @package SimpleKitPDF
 */

$simplekitpdf_method = isset($_SERVER['REQUEST_METHOD'])
    ? strtoupper((string) $_SERVER['REQUEST_METHOD'])
    : 'GET';

if ($simplekitpdf_method !== 'GET' && $simplekitpdf_method !== 'HEAD') {
    header('HTTP/1.1 405 Method Not Allowed');
    header('Allow: GET, HEAD');
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Method Not Allowed';
    exit;
}

require_once __DIR__ . '/includes/pdfjs-modules.php';

$simplekitpdf_base = realpath(__DIR__ . '/assets/pdfjs');
$simplekitpdf_key  = isset($_GET['skpdf_asset']) ? $_GET['skpdf_asset'] : '';
$simplekitpdf_map  = simplekitpdf_pdfjs_modules();

if (!is_string($simplekitpdf_key) || $simplekitpdf_key === '' || !isset($simplekitpdf_map[$simplekitpdf_key]) || !$simplekitpdf_base) {
    header('HTTP/1.1 404 Not Found');
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not Found';
    exit;
}

$simplekitpdf_path = realpath($simplekitpdf_base . DIRECTORY_SEPARATOR . $simplekitpdf_map[$simplekitpdf_key]);

// The resolved path must stay inside assets/pdfjs/ (defense in depth, even
// though the keys are already whitelisted above).
if (
    !$simplekitpdf_path
    || strpos($simplekitpdf_path, $simplekitpdf_base . DIRECTORY_SEPARATOR) !== 0
    || !is_file($simplekitpdf_path)
) {
    header('HTTP/1.1 404 Not Found');
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not Found';
    exit;
}

$simplekitpdf_extension = strtolower((string) pathinfo($simplekitpdf_path, PATHINFO_EXTENSION));
if ($simplekitpdf_extension !== 'mjs' && $simplekitpdf_extension !== 'js') {
    header('HTTP/1.1 403 Forbidden');
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Forbidden';
    exit;
}

// Drop any buffer opened by the web server / opcache so the file is streamed
// instead of being copied into memory.
while (ob_get_level() > 0) {
    ob_end_clean();
}

$simplekitpdf_mtime = (int) filemtime($simplekitpdf_path);
$simplekitpdf_size  = (int) filesize($simplekitpdf_path);
$simplekitpdf_etag  = sprintf('"skpdf-%x-%x"', $simplekitpdf_mtime, $simplekitpdf_size);

header('ETag: ' . $simplekitpdf_etag);
header('Cache-Control: public, max-age=31536000, immutable');

$simplekitpdf_if_none_match = isset($_SERVER['HTTP_IF_NONE_MATCH'])
    ? trim((string) $_SERVER['HTTP_IF_NONE_MATCH'])
    : '';

if (
    $simplekitpdf_if_none_match !== ''
    && (
        $simplekitpdf_if_none_match === $simplekitpdf_etag
        || $simplekitpdf_if_none_match === 'W/' . $simplekitpdf_etag
    )
) {
    http_response_code(304);
    exit;
}

header('Content-Type: text/javascript; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $simplekitpdf_mtime) . ' GMT');
header('Content-Length: ' . $simplekitpdf_size);

if ($simplekitpdf_method !== 'HEAD') {
    readfile($simplekitpdf_path);
}

exit;
