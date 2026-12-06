=== Simple Kit Forms ===
Contributors: chokito76
Tags: forms, contact form, form builder
Requires at least: 6.8
Tested up to: 7.1
Stable tag: 1.4.4
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Donate link: https://www.paypal.com/donate?token=v4gcsUlC7vfpl1Ah1hB22_b3vEKPPsimiFHbrFsqccIAUPdaYtAy_f_UkJWTT7uoeEfRfX2QRUd8sRaY

Create forms and manage responses directly from WordPress.

== Description ==

Simple Kit Forms is a streamlined plugin for creating forms and managing responses directly from your WordPress installation. It manages its own database tables for forms and entries — all data stays on your server.

Forms can include text, e-mail, textarea, checkboxes, radio buttons, dropdown and **file upload** fields. A file field can define instructions, a maximum size in MB and an optional list of allowed extensions. Uploaded files are stored in the WordPress uploads directory (`uploads/simplekitforms/<form-id>/<response-id>/`) and are downloaded from the dashboard through a permission-checked link that opens in a new tab.

== Changelog ==

= 1.4.4 =
* Fix: notification e-mail failures are no longer silent. The mailer now returns the real error and the outcome of the last notification is shown in the form editor.
* New: "Send test e-mail" button on the form editor sends a sample notification and displays the exact SMTP/WordPress mailer error (e.g. `535 5.7.8 authentication failed`).
* Fix: the SMTP password is stored exactly as typed. It is no longer passed through `sanitize_text_field()`, which collapses repeated spaces and strips characters such as `<` and `>`, corrupting the stored password.
* Fix: SMTP authentication is only attempted when a username is configured, an empty password now returns a clear error, and the connection timeout is limited to 20 seconds.
* Fix: `wp_mail()` failures are captured through `wp_mail_failed` so the underlying reason is reported instead of a generic error.
* Uninstall now also removes the per-form notification status options.

= 1.4.3 =
* Fix: front-end submissions no longer fail with "Invalid parameter(s): nonce". The nonce is verified inside the REST callback (returning a specific `simplekitforms_invalid_nonce` error) instead of a validate_callback, and the form now requests a fresh nonce from the new `simplekitforms/v1/nonce` endpoint and retries once automatically when a page is cached or the nonce expired.
* Fix: the "session expired" message is translatable and shown when the automatic retry also fails.

= 1.4.2 =
* Fix: the form builder assets (field palette, drag-and-drop, options) are now enqueued on the form editor screen. The screen hook suffix is `sk-forms_page_simplekitforms-create`, so the previous hard-coded comparison never matched and the palette buttons did nothing.
* Fix: the builder no longer breaks if jQuery UI Sortable is unavailable.

= 1.4.1 =
* Security: file uploads now use a safe default extension list, always reject executable/dangerous extensions and keep WordPress core type/size validation enabled.
* Security: backup files use a protected random filename, backup import only accepts whitelisted columns/formats, and SMTP/reCAPTCHA secrets are encrypted at rest.
* Security: CSV exports neutralize spreadsheet formulas; client IPs only trust proxy headers when explicitly enabled.
* Security: fixed the Akismet integration (correct API class/signature and fail-closed behaviour).
* Lifecycle: activation restores the backup; deactivation aborts when the backup cannot be written; new uninstall.php removes tables, options, user meta, uploads and backups (multisite aware).
* Settings: protection/IP settings now use the Settings API; the reCAPTCHA secret is never printed and a blank field keeps the configured value.
* Admin: builder assets load only on the form editor screen; duplicate field names are made unique; required checkbox groups are validated.
* Block: added block.json metadata (apiVersion 3), register_block_type_from_metadata() and standard block supports.
* Block: edit() now uses useBlockProps() and the server render uses get_block_wrapper_attributes(), preserving custom classes and anchors.
* Block: shared frontend CSS/JS is loaded once; every form instance is initialized independently, fixing duplicate submissions when the same form appears twice.
* Block: custom CSS is now layered over the default stylesheet, scoped to the block instance, limited to administrators with unfiltered_html and sanitized (@import/url/expression removed).
* Block: custom_css defaults to an empty string; blocks that stored the old default stylesheet are migrated automatically.
* Block: the frontend now submits through the form submit event (keyboard and native validation work) and uses unique field IDs, fieldset/legend groups, aria-live messages and aria-describedby for file fields.
* Block: editor strings are translatable and the block editor only loads the form list on editor screens.

= 1.4.0 =
* Simple Kit plugins normalization

= 1.3.0 =
* Added the "File" field type to the form builder: a form can now contain one or more file upload fields, each with instructions, a maximum size (MB) and an optional list of allowed extensions.
* Uploaded files are stored under the WordPress uploads directory and downloaded from the dashboard through a permission-checked endpoint (links open in a new tab). Files are removed when the response or the form is deleted.
* The notification e-mail lists the file name for file fields.

= 1.2.0 =
* Added per-form SMTP settings (server, port, username, password and encryption), mirroring the per-list settings of Simple Kit Mailing.
* Notification e-mails are now sent through the form's SMTP settings using PHPMailer, falling back to the WordPress mailer when no SMTP server is configured.
* The forms table now stores the SMTP settings; existing installations are migrated automatically.

= 1.1.0 =
* Added a per-form notification e-mail: all received responses are now also sent to the configured address while still being stored in the dashboard.
* When the form contains one or more e-mail fields, the first one is used as the "Reply-To" of the notification message.

= 1.0.0 =
* Initial release.
