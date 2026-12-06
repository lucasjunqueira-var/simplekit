=== Simple Kit Mailing ===
Contributors: chokito76
Tags: newsletter, email, mailing, subscribers, smtp
Requires at least: 6.8
Tested up to: 7.1
Stable tag: 1.4.3
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Donate link: https://www.paypal.com/donate?token=v4gcsUlC7vfpl1Ah1hB22_b3vEKPPsimiFHbrFsqccIAUPdaYtAy_f_UkJWTT7uoeEfRfX2QRUd8sRaY

Manage contact registration and send messages to limited numbers of recipients.

== Description ==

Simple Kit Mailing allows you to manage mailing lists, collect subscribers via Gutenberg blocks, and send email messages directly from your WordPress site using your SMTP service.

== Changelog ==

= 1.4.3 =
* Fix: re-saving the SMTP settings with an empty password field no longer encrypts the stored (already encrypted) password a second time, which made the saved password undecryptable and caused `535 authentication failed` on send.
* Fix: the SMTP password is stored exactly as typed instead of being passed through `sanitize_text_field()`.

= 1.4.2 =
* Backup files moved to `uploads/simplekitmailing/backups/`, which denies direct access; the export file is deleted after the download.
* Backup import validates every row against a column whitelist, runs in a transaction, caps the file size and requires an explicit confirmation.
* Deactivation only drops the tables after a verified snapshot, activation restores it, and a new `uninstall.php` removes every trace of the plugin (multisite-aware).
* SMTP passwords and reCAPTCHA secret keys are encrypted at rest; leaving the field blank keeps the stored secret.
* Privacy policy text plus a personal data exporter and eraser cover the subscriber e-mail address.
* Subscriber CSV export neutralizes spreadsheet formulas and streams the file instead of writing it to uploads.
* `List-Unsubscribe` carries a signed token, pause/cancel/resume require `manage_options`, and batch sending uses a subscriber cursor plus a run lock to avoid duplicates.
* The public collect endpoint is throttled per address and IP; proxy headers are ignored unless explicitly enabled.
* reCAPTCHA verification checks action/hostname and fails closed; SMTP authentication follows the configured username.

= 1.4.1 =
* The three blocks are now registered from `block.json` with `apiVersion` 3 and server-side render files.
* Editor and frontend use the standard wrapper helpers, preserving anchor, alignment and custom class names.
* Custom CSS is restricted to users allowed to post unfiltered HTML, sanitized and scoped to the block instance.
* Default styles moved to `assets/frontend.css`; defaults previously copied into block attributes are cleared.
* The Collect form runtime moved to `assets/frontend.js`, supports multiple blocks per page, uses labels, `aria-live` and a `<noscript>` fallback.
* reCAPTCHA is enqueued once with a plugin-prefixed handle; the AJAX endpoint returns a clear message when the nonce expired.
* Unsubscribe links now carry a stateless HMAC token and the Unsubscribe block refuses requests without it.
* The Confirm block shows a confirmation button; confirmation only happens after the POST, so e-mail scanners cannot consume the link. Codes expire after 7 days.
* Editor data loads only on editor screens, JS translations are registered and the text domain is loaded.

= 1.4.0 =
* Simple Kit plugins normalization

= 1.0.0 =
* Initial release
