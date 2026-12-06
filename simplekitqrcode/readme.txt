=== Simple Kit QRCode ===
Contributors: chokito76
Tags: qr code, qrcode, sharing, tracking, social
Requires at least: 6.8
Tested up to: 7.1
Stable tag: 1.4.1
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Donate link: https://www.paypal.com/donate?token=v4gcsUlC7vfpl1Ah1hB22_b3vEKPPsimiFHbrFsqccIAUPdaYtAy_f_UkJWTT7uoeEfRfX2QRUd8sRaY

Generate QR codes for WordPress posts and pages with download and access tracking.

== Description ==

Simple Kit QRCode generates QR codes for your WordPress posts and pages, making it easy to share links via print materials, posters, business cards, or any offline medium. Each QR code includes a tracking URL that lets you monitor how many times it has been accessed.

== Frequently Asked Questions ==

* Does QR code generation use any external service or API?
No, all image generation is done by the plugin itself. For this, it's important that your web server has the PHP GD2 extension enabled (which is common).

* I lost the QR code image for a page, how do I download it again?
Simply generate the code for the same page again. The usage statistics for this new code will be added to those you already have recorded for it.

== Changelog ==

= 1.4.1 =
* Security: QR tracking URLs now use signed (HMAC) tokens and scans are redirected to the clean permalink.
* Security: backup import only accepts known columns and validates the uploaded file.
* Fixed: activation restores the JSON backup written on deactivation.
* Fixed: deactivation no longer drops the table when the backup cannot be written.
* Fixed: the per-post cache is invalidated when a statistic is deleted.
* Fixed: missing GD or image allocation failures now return a clear error instead of a fatal error.
* Added: uninstall.php removes the table, the dismissed-notice user meta and the backup file.
* Removed: unused Python helper; the bundled QR library class is now plugin-prefixed.
* Note: QR codes generated before 1.4.1 used unsigned tracking tokens. Regenerate them to keep access tracking working.

= 1.4.0 =
* Simple Kit plugins normalization
