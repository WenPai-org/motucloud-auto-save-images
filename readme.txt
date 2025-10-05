=== MotuCloud Auto Save Images ===
Contributors: motucloud
Tags: upload, images, media, automation
Requires at least: 5.8
Tested up to: 6.6
Stable tag: 4.0.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Automatically detect external images in the post content and import them to your site, add them to the media library, and replace image URLs.

== Description ==

- Robust HTML updates using WP_HTML_Tag_Processor (with regex fallback)
- Streams downloads with timeout and size limits, proper User-Agent
- Avoids duplicate attachments even when resizing
- Uploads to a directory based on the post date
- Safer settings handling and new options (timeout, max download size)

== Installation ==

1. Upload the "motucloud-auto-save-images" directory to /wp-content/plugins/
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to Settings → MotuCloud Auto Save Images

== Changelog ==

= 4.0.0 =
* Initial MotuCloud fork with security and stability improvements
