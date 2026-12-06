=== Simple Kit Downloads ===
Contributors: lucasjunqueira
Tags: downloads, download manager, statistics, files, gutenberg
Requires at least: 6.8
Tested up to: 7.1
Stable tag: 1.4.2
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Donate link: https://www.paypal.com/donate?token=v4gcsUlC7vfpl1Ah1hB22_b3vEKPPsimiFHbrFsqccIAUPdaYtAy_f_UkJWTT7uoeEfRfX2QRUd8sRaY

Create download buttons for files hosted on your site and track download statistics per version.

== Description ==

Simple Kit Downloads registers downloads identified by a name. Each download can contain any number of versions, numbered with a single number or with dotted numbers such as 25, 25.1 or 25.0.1.

Each version can be:

* A file uploaded through the plugin, stored in `wp-content/uploads/simplekitdownloads/`.
* A URL on the same domain of the site. In this case the file is served from its original location and is not copied to the uploads folder.

Downloads are exposed through a Gutenberg block or the `[simplekitdownloads]` shortcode. The button can point to a specific version or to "current", which always resolves to the latest version when the button is clicked. This makes the button work correctly even on cached pages.

Features:

* Files page with search, version management and file replacement.
* Statistics page with totals and the oldest/newest download per download and per version.
* CSV export of the current view and an optional full log export with one line per download.
* Statistics records are preserved when a download or version is deleted.
* Setup page with button texts, global CSS and an option to record the visitor IP address.
* JSON backup including settings, downloads, versions and statistics.
* Privacy tools: policy text, personal data exporter and eraser for recorded IP addresses.

== Frequently Asked Questions ==

= How does "current" work? =

The download URL stores the word `current`. When the button is clicked, the plugin resolves the highest version available at that moment. Publishing a new version immediately updates every existing "current" button, even on cached pages.

= What happens to statistics when a download is deleted? =

The statistics are kept. Download and version names are copied into each statistics record, so the history remains available on the Statistics page and in the CSV exports.

= Are uploaded files included in the backup? =

No. The JSON backup contains settings, downloads, versions and statistics. Versions registered by URL keep working because only the URL is stored. Uploaded files must be backed up separately from the uploads folder.

= Can the download URL point to another site? =

No. Only URLs on the same domain of the site are accepted, in order to avoid open redirects and traffic hijacking.

= Which files can be uploaded? =

Server executable file types (PHP, CGI, shell scripts) and browser-active types (HTML, SVG, XML, JavaScript) are blocked, because a download folder inside `uploads/` could otherwise be rendered by the browser. All other files are accepted, limited by the maximum upload size configured on the server.

= Where are uploaded files stored? =

Files are stored in `wp-content/uploads/simplekitdownloads/` and are served only through the plugin download endpoint. The folder contains an `.htaccess` file that denies direct access on Apache and LiteSpeed. On nginx, add an equivalent rule to the server configuration so the folder is not served directly.

= How are IP addresses handled? =

IP recording is optional. When enabled, the address is stored with each download record. The plugin registers privacy policy text plus a personal data exporter and eraser, and the Statistics screen has a maintenance form that deletes records older than a chosen number of days.

== Changelog ==

= 1.4.2 =
* Backup files are written to a protected folder that denies direct access: the Backup screen uses a random name and deletes the file after the download, and the deactivation snapshot is stored there too.
* Deactivation now writes a JSON snapshot and removes the plugin tables; activation restores the snapshot, including on multisite.
* New `uninstall.php` removes tables, options, user meta, uploaded files and backups.
* Backup import validates every row first and runs inside a transaction, with a size limit and an explicit confirmation checkbox.
* Uploaded HTML, SVG, XML and JavaScript files are rejected and direct access to the plugin uploads folder is denied.
* Download statistics ignore repeated requests from the same address within two seconds and report insert failures.
* Privacy policy text, personal data exporter/eraser and a retention action on the Statistics screen.
* Global button CSS now uses the same sanitizer as the block CSS.
* Setup screen shows the settings save notice; translations are loaded automatically by WordPress from the `languages` folder.
* Schema version is stored separately from the plugin version, the versions table gains a `(download_id, version_sort)` index and timestamps are written with the site timezone.
* Server-side file repair only scans the uploads folder when the recorded file is missing; suffix HTTP ranges are handled correctly.
* The donation notice script moved to an enqueued inline script.

= 1.4.1 =
* Block is now registered from `block.json` with `apiVersion` 3 and a server-side `render.php`.
* Block wrapper now uses the standard `get_block_wrapper_attributes()` contract, so alignment, anchor and custom class names are preserved.
* Custom button CSS set in the block is scoped to the block instance and is only accepted from users allowed to post unfiltered HTML.
* `%version%` is now replaced inside custom button texts, matching the label preview in the editor.
* Deleted versions no longer leave the block pointing to a broken download; the block falls back to the current version.
* Editor data is loaded once with two queries instead of one query per download, and block strings are now translatable.
* Editor and front-end blocks share a single rendering function, so the block and the `[simplekitdownloads]` shortcode always produce the same markup.

= 1.4.0 =
* Simple Kit plugins normalization

= 1.0.0 =
* Initial release.
