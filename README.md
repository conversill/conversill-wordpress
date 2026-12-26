# Conversill Comments for WordPress

Lightweight (<10 KB), zero-cookie, EU-native comments powered by [Conversill](https://conversill.com). Works cleanly with both Classic and Block (FSE) WordPress themes.

- **Zero build step**: Plain PHP 7.4+ and vanilla WordPress block editor JS (WP 6.0+).
- **Safe default**: Native WordPress comments are not replaced until a Site ID is configured.
- **Admin-clean**: Never phones home on activation and never loads external scripts in `wp-admin`.

## Installation

### From ZIP
1. Download the packaged release asset [`conversill-comments.zip`](https://github.com/conversill/conversill-wordpress/releases/latest/download/conversill-comments.zip) (do **not** download GitHub's raw `Source code (zip)` or `master.zip`, because those rename the top-level folder and break in-place WordPress upgrades).
2. Go to **Plugins → Add New → Upload Plugin** in WordPress and upload `conversill-comments.zip`.
3. Activate **Conversill Comments**.

### Classic themes
1. Go to **Settings → Conversill**.
2. Enter your **Site ID** from the Conversill dashboard and save.
3. Comments are automatically replaced on enabled post types (default: `post`).

### Block (FSE) themes
1. Go to **Settings → Conversill**, enter your **Site ID**, and save.
2. With **Automatically replace theme comments** enabled (default), `core/comments` blocks are replaced automatically — no Site Editor edits required.
3. *(Optional)* For custom layouts, replace the core **Comments** block with **Conversill Comments** in **Appearance → Editor → Templates → Single Post** and configure any per-block **Thread Slug Override** or **Theme Override**.

## Settings

Under **Settings → Conversill**:

- **Site ID**: Required to activate Conversill on the front end.
- **Native Comments**:
  - **Automatically replace theme comments (Classic & Block/FSE themes)** (default: on) — swaps `comments_template` and `core/comments` blocks automatically once a Site ID is saved, with per-request deduplication.
  - **Disable native WordPress comments (non-destructive, recommended)** (default: on) — blocks `wp-comments-post.php`, REST API comment inserts, Pingbacks/Trackbacks, and comment RSS feeds, and hides the wp-admin Comments menu, Admin Bar icon, and Recent Comments dashboard widget. Never alters `wp_posts.comment_status`, `comments_open()`, or historical `wp_comments` rows so per-post toggles and WXR export continue working.
- **Thread Mapping**: `pathname` (default), `post_id` (`wp-post-ID`), `canonical`, or `url`.
- **Theme**: `auto` (default), `light`, or `dark`.
- **Enabled Post Types**: Post types that automatically swap native comments on Classic themes.
- **Behavior**:
  - Respect per-post "Allow comments" setting (default: on).
  - Dequeue WordPress `comment-reply.js` when Conversill is active (default: on).
  - Replace theme comment count labels with live `<span data-conversill-count="...">0</span>` badges (default: off).
- **Delivery Endpoint**:
  - **EU-Only (Default)**: `https://embed.conversill.com` (BunnyCDN EU → Hetzner EU, 100% EU visitor path).
  - **Global CDN (Cloudflare)**: `https://embed-global.conversill.com` (Cloudflare global edge → Hetzner EU, lower latency for North America & APAC).
  - **Custom / Reverse Proxy**: Use your own **Custom Embed Base URL** for self-hosted or first-party reverse proxies.

## Shortcode

```text
[conversill_comments]
```

With optional overrides:

```text
[conversill_comments slug="custom-thread" theme="dark" mapping="specific"]
```

Providing `slug` automatically sets `data-mapping="specific"`.

## Migrating from WordPress Comments

1. Go to **Tools → Export** in WordPress and download your WXR XML export.
2. Convert it with the [Conversill WordPress Converter](https://conversill.com/tools/wordpress-converter).
3. Import the converted file into your Conversill site.

## Packaging

Build a WordPress-ready ZIP (`dist/conversill-comments.zip` with top-level folder `conversill-comments/`):

```bash
./scripts/build-zip.sh
```

Excludes `.git`, `.github`, `dist`, `scripts`, `README.md`, and `.gitignore`.

### Automated GitHub Releases

Push a `v*` tag to lint, build, checksum, and publish `conversill-comments.zip` automatically via `.github/workflows/release.yml`:

```bash
git tag v0.1.0 && git push --tags
```

Permanent latest download URL:

```text
https://github.com/conversill/conversill-wordpress/releases/latest/download/conversill-comments.zip
```

## License

GPLv2 or later. See [LICENSE](LICENSE).
