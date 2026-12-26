=== Conversill Comments ===
Contributors: conversill
Tags: comments, privacy, gdpr, lightweight, gutenberg
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight (<10 KB), zero-cookie, EU-native comments powered by Conversill for Classic and Block (FSE) WordPress themes.

== Description ==

Conversill Comments replaces WordPress's native comment form with the fast, privacy-first [Conversill](https://conversill.com) comment widget.

**Highlights**

* **Ultra-lightweight**: Loads a deferred `<10 KB` web component (`embed.js`) with zero external assets in `wp-admin`.
* **Zero cookies & EU-native**: Privacy-friendly commenting without cross-site trackers or cookie banners.
* **Safe by default**: Native WordPress comments are never replaced until you configure a valid Site ID under **Settings → Conversill**.
* **One-click Classic & Block (FSE) replacement**: Automatically replaces `comments_template` and `core/comments` blocks once a Site ID is saved — with optional non-destructive disabling of native form, REST API, Pingback, RSS, and wp-admin comment clutter (existing comments remain untouched for WXR export).
* **Custom placement when needed**: Also includes a zero-build **Conversill Comments** Gutenberg block and `[conversill_comments]` shortcode with automatic deduplication.
* **Flexible thread mapping**: Map threads by URL pathname, WordPress Post ID (`wp-post-ID`), canonical URL pathname, or full URL.
* **Flexible delivery endpoints**: Use the default 100% EU endpoint (`embed.conversill.com`), opt in to Global CDN (`embed-global.conversill.com` via Cloudflare), or point to your own reverse proxy.
* **Optional live comment counts**: Hydrate comment counts on archive and index pages via `data-conversill-count`.
* **Clean core asset handling**: Optionally dequeue `comment-reply.js` on singular posts where Conversill is active.

== Installation ==

1. Upload the `conversill-comments` folder to `/wp-content/plugins/`, or upload `conversill-comments.zip` via **Plugins → Add New → Upload Plugin**.
2. Activate **Conversill Comments** through the **Plugins** screen in WordPress.
3. Navigate to **Settings → Conversill** and enter your **Site ID** from your Conversill dashboard.
4. *(Classic & Block / FSE themes)* Comments are automatically replaced on enabled post types once a Site ID is saved, and native WordPress comment endpoints are disabled non-destructively (your existing comments remain intact for migration).
5. *(Optional)* To place Conversill in a custom location or override a thread slug/theme, use the **Conversill Comments** Gutenberg block or the `[conversill_comments]` shortcode.

== Frequently Asked Questions ==

= Does this replace my native comments immediately upon activation? =

No. Native WordPress comments remain untouched until you enter and save a valid Site ID under **Settings → Conversill**.

= Does the plugin phone home or load external scripts in wp-admin? =

No. The plugin never phones home on activation and never enqueues external scripts on WordPress admin screens.

= Can I migrate my existing WordPress comments? =

Yes. Export your site via **Tools → Export** (WXR XML) and convert the export using the [Conversill WordPress Converter](https://conversill.com/tools/wordpress-converter).

= What shortcode attributes are supported? =

You can use `[conversill_comments]` with optional overrides: `slug`, `theme` (`auto`, `light`, or `dark`), `mapping`, and `post_id`. Providing `slug` switches the widget to `specific` mapping for that thread.

= Can I switch between EU-Only, Global CDN, or a custom embed proxy? =

Yes. Under **Settings → Conversill → Delivery & Advanced**, choose **EU-Only (Default)** (`https://embed.conversill.com`), **Global CDN (Cloudflare)** (`https://embed-global.conversill.com`) for lower North America & APAC latency, or **Custom / Reverse Proxy** with your own **Custom Embed Base URL**. When left at the EU-Only default, no `data-api` attribute is emitted.

== External services ==

This plugin connects to the Conversill embed service (`https://embed.conversill.com` by default — 100% EU via BunnyCDN EU, the opt-in `https://embed-global.conversill.com` via Cloudflare global edge, or a custom **Custom Embed Base URL** if configured) solely on public-facing front-end pages after a Site ID is saved:

* **What is sent**: The configured Site ID, the current page's thread identifier (URL pathname, canonical pathname, full URL, or `wp-post-ID`), optional theme preference, and standard browser request headers required to fetch `v1/embed.js`, thread comments, reactions, and optional comment counts. When a visitor submits a comment, the comment content and author details they provide are sent to Conversill.
* **When it is sent**: Only on front-end views where Conversill is active (or on archive pages when live comment count replacement is enabled). Nothing is sent from `wp-admin` or on plugin activation.
* **Service provider**: Conversill — [Privacy Policy](https://conversill.com/privacy) | [Terms of Service](https://conversill.com/terms).

== Changelog ==

= 0.1.0 =
* Initial release with Settings API configuration, Classic theme `comments_template` replacement, Gutenberg block (`conversill/comments`), `[conversill_comments]` shortcode, optional `comment-reply.js` dequeue, and optional live comment count badges.
