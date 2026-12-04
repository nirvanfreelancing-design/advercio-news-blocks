# Security and performance report

Version 1.0.0. Figures were measured in the throwaway test site described in
[TESTING.md](TESTING.md) (WordPress 7.1.5, PHP 8.3, SQLite, no persistent object cache).
They are indicative, not production benchmarks.

## Security

### Output and input

| Area | Measure |
|---|---|
| Output escaping | Every value is escaped at output (`esc_html`, `esc_attr`, `esc_url`); images come from `wp_get_attachment_image()`. PHPCS (WordPress Coding Standards, including `WordPress.Security.EscapeOutput`) passes. The plugin code has five documented `phpcs:ignore` lines: read-only pagination from `$_GET` (clamped to an integer), one taxonomy query, the raw ad code save (see below) and the uninstall cleanup query. |
| Block attributes | Treated as untrusted on every render: enums are whitelisted (`Template::choice`), numbers clamped (`Query::clamp`), ids reduced to positive integers, colours accept hex only, URLs only `http`, `https`, site-relative paths and `#anchors` (`javascript:` and `data:` are dropped). |
| Inline styles | Built only from `--anb-*` custom properties whose values cannot contain `< > { } ; " \`. The same rule applies to the global CSS variables, including values added through the filter. |
| Settings | Single option validated against a schema on save **and** on read (a tampered option cannot inject CSS). Saved through the Settings API (nonce + `manage_options`, filterable). |
| Queries | Only `post_status = publish`, `has_password = false`, `post_type = post`. At most 50 posts per block; offsets and pages bounded; `orderby` whitelisted. Drafts, private, scheduled and password-protected posts never appear (verified, including requests that name a draft's id). |

### Public endpoint `GET /advercio-news-blocks/v1/latest`

- Read-only; returns only what the public site already shows.
- `page` 1–100, `query` max 2,000 characters, JSON decoded and reduced to a whitelist of
  presentation attributes. Manual post selection, exclusion flags that depend on the
  current page, and random order are not accepted.
- Cached for 5 minutes (`Cache-Control: public, max-age=300`). Cost per request: one bounded
  `WP_Query`. Rate limiting, if needed, belongs in the CDN/WAF.

### Ad codes (custom HTML)

Ad code is the only place where raw HTML/JavaScript is printed. The design follows the
WordPress capability model for unfiltered HTML:

1. Ad codes are a private post type (`advercio_ad_code`): not public, not queryable, not in
   REST, all capabilities mapped to the admin capability (`manage_options`).
2. The code is saved only if the user has the admin capability **and** `unfiltered_html`
   (which WordPress removes on multisite for non-super-admins and with
   `DISALLOW_UNFILTERED_HTML`), with a nonce, not on autosave. The saving user is recorded.
3. The code is printed only if the ad code is published **and the user who saved it still has
   `unfiltered_html`**. Demoting or deleting that user stops the code.
4. Blocks store only the ad code's id; code never enters post content, revisions or the REST
   API, and editors without these rights cannot see or change it.
5. Code is never run inside the block editor (a placeholder is shown).
6. `advercio_news_blocks_ad_code` filter allows consent tools to suppress output.

Verified in WordPress: an editor cannot edit an ad code or change it through the save
handler; code stops printing when the saver loses `unfiltered_html`; the editor preview never
contains the code; the ad code text is never sent to the editor.

### Front end

- No cookies, no tracking, no third-party requests until a visitor presses play on a video.
- Video players are created only for `www.youtube-nocookie.com` and `player.vimeo.com` URLs
  produced by the server; YouTube uses the privacy-enhanced domain, Vimeo `dnt=1`.
- External image-ad links use `rel="sponsored noopener noreferrer"` (sponsored is optional).
- The only HTML inserted by JavaScript is a static lightbox template and server-rendered
  HTML from the plugin's own same-origin endpoint; captions are inserted as text.

### Distribution and updates

- Updates come from public GitHub Releases through Plugin Update Checker 5.7 and accept only
  the release asset `advercio-news-blocks.zip` (never the source archive). No tokens or
  credentials are stored in the code; the repository is public.
- The release workflow requires a version tag on `main`, matching versions everywhere, the full
  test suite, and (optionally) a human approval through the `release` environment. The ZIP is
  built from an allowlist and published with a SHA-256 checksum.
- Uninstall deletes data only when the administrator opted in, and never touches posts,
  media or Advercio News Core data.

### Static analysis

PHPCS (WordPress Coding Standards 3, PHPCompatibilityWP for PHP 8.2+), PHPStan level 8 with
WordPress stubs, ESLint and Stylelint (`@wordpress/scripts` configurations): all pass.

### Residual risks and recommendations

- Ad network code is trusted third-party code by nature. Only add codes from trusted
  networks; consider a Content Security Policy at the server level.
- The public endpoint can be called by anyone (like any public page); keep the CDN in front of it.
- A security review by a second person before the first production release is recommended.

## Performance

### Assets

| Asset | Size (minified) | Gzipped | Loaded |
|---|---|---|---|
| Shared front-end CSS (`style-common.css`) | 7.5 KB | 2.2 KB | Only on pages with at least one block |
| Per-block CSS | 0.2–3.4 KB each | | Only for blocks on the page |
| Per-block JS (ticker, slider, latest, trending, video, gallery) | 1.8–3.7 KB each | 1.0–1.6 KB | Only for those blocks; `defer` (block.json `viewScript`); no jQuery, no libraries |
| Editor bundle | 85 KB | | Editor only |

Verified over HTTP: a page without blocks loads no plugin file; a page with one News List
block loads only `style-common.css` and the News List stylesheet. Inline CSS variables are
attached to the shared stylesheet, so they are printed only where blocks are used.

### Server

| Page | Database queries | Render time |
|---|---|---|
| One News List block | 9 | 6–8 ms |
| All 12 blocks (14 instances, Advercio News Core active), cold transients | 91 | 93 ms |
| Same page, warm | 62 | 45–58 ms |

- Each block is one bounded `WP_Query` (`no_found_rows` unless pagination needs totals), with
  post meta, term and thumbnail caches primed in bulk (no per-card queries for images).
- Core breaking headlines are cached for 60 s (cleared by the core's change action) and core
  trending rankings for 5 min; core data is read through internal REST dispatch, not HTTP.
- No queries run on pages without blocks; nothing runs on `init` except registration.
- With a persistent object cache (Redis/Memcached) most remaining queries disappear.

### Browser

- Images: `srcset`/`sizes` from WordPress, `loading="lazy"` except the first slider image,
  which is loaded eagerly with `fetchpriority="high"` (it is usually the largest element).
- Aspect ratios are fixed with CSS `aspect-ratio`, and ad slots can reserve a minimum
  height, preventing layout shift.
- Layout uses CSS grid and container queries; no JavaScript is needed for layout. Without
  JavaScript every article remains visible and linked.
- The ticker and slider animate with CSS transforms and scroll-snap, pause when hidden or
  hovered, and respect `prefers-reduced-motion`.
- Videos load no third-party resources except the thumbnail until a visitor presses play.

### Not measured

Real-device Core Web Vitals (LCP/CLS/INP) on vskawadh.com with its theme, CDN and ad networks
must be measured on staging; see [STAGING-CHECKLIST.md](STAGING-CHECKLIST.md).
