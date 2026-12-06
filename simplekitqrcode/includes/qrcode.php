<?php
/**
 * Simple Kit QRCode - QR Code Generator
 *
 * Uses the bundled MIT-licensed QR encoder (psyon/php-qrcode lineage) for local
 * QR code generation. Pure PHP plus GD, no external API calls.
 *
 * @package SimpleKitQRCode
 * @version 1.1.0
 */
defined('ABSPATH') || exit;

/**
 * Generate a QR code matrix.
 *
 * @param string $data Data to encode.
 * @return array|WP_Error 2D binary matrix (0 = white, 1 = black) or an error.
 */
function simplekitqrcode_encode($data) {
    if (!is_string($data) || '' === $data) {
        return new WP_Error(
            'simplekitqrcode_empty',
            __('No data was provided for the QR code.', 'simplekitqrcode')
        );
    }

    if (!function_exists('imagecreatetruecolor') || !function_exists('imagecolorat')) {
        return new WP_Error(
            'simplekitqrcode_gd_missing',
            __('The PHP GD extension is required to generate QR codes.', 'simplekitqrcode')
        );
    }

    // Load the library only when a QR code is actually requested. It declares the
    // prefixed SimpleKitQRCode_QRCode class, which avoids collisions with other
    // plugins that bundle a global QRCode class.
    require_once SIMPLEKITQRCODE_PLUGIN_DIR . 'includes/qrcode_lib.php';

    if (!class_exists('SimpleKitQRCode_QRCode')) {
        return new WP_Error(
            'simplekitqrcode_lib_missing',
            __('The QR code library could not be loaded.', 'simplekitqrcode')
        );
    }

    try {
        // M level error correction (15%), scale 1 (one pixel per module), no padding.
        $qr = new SimpleKitQRCode_QRCode($data, array(
            's'  => 'qrm',
            'sf' => 1,
            'p'  => 0,
        ));

        $image = $qr->render_image();
        if (!$image) {
            return new WP_Error(
                'simplekitqrcode_render',
                __('Could not render the QR code image.', 'simplekitqrcode')
            );
        }

        // Read pixels to build the binary matrix.
        $width  = imagesx($image);
        $height = imagesy($image);
        $matrix = array();

        for ($y = 0; $y < $height; $y++) {
            $matrix[$y] = array();
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($image, $x, $y);
                $colors = imagecolorsforindex($image, $rgb);
                $brightness = ($colors['red'] + $colors['green'] + $colors['blue']) / 3;
                $matrix[$y][$x] = $brightness < 128 ? 1 : 0;
            }
        }

        imagedestroy($image);

        return $matrix;
    } catch (Throwable $e) {
        return new WP_Error(
            'simplekitqrcode_encode_failed',
            __('Could not encode the QR code.', 'simplekitqrcode')
        );
    }
}
