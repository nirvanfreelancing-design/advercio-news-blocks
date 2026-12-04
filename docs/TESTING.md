# Testing

This file separates the kinds of testing that were done, and records the **actual
results** of the last run for version 1.0.0 (2026-12-04). Nothing is listed as passed
unless it was run.

| Level | What it proves | Status for 1.0.0 |
|---|---|---|
| 1. Syntax and static analysis | Code parses, follows coding standards, types are consistent | Run, passing |
| 2. Unit tests | Individual PHP classes and JS helpers behave correctly, with WordPress mocked | Run, passing |
| 3. Build and package | Assets compile; the production ZIP contains only what it should | Run, passing |
| 4. WordPress integration | The ZIP installs and works in a real WordPress, with and without Advercio News Core | Run in a throwaway local site, passing |
| 5. Browser and editor | Front end at 320–1920 px, interactions, block editor | Run in headless Chromium against that site, passing |
| 6. Staging | The real vskawadh.com theme, content, plugins, CDN, ad networks, devices | **Not done**; see [STAGING-CHECKLIST.md](STAGING-CHECKLIST.md) |

## 1. Syntax and static analysis

| Check | Command | Result |
|---|---|---|
| PHP syntax | `php -l` on every PHP file (CI: PHP 8.2, 8.3, 8.4) | Locally PHP 8.3.6: no errors (also run by `bin/build-zip.sh` on the packaged files). PHP 8.2 and 8.4: passed in GitHub Actions (first run on `main`, together with PHPCS, PHPStan and PHPUnit on 8.2 and 8.4). |
| PHP coding standards | `vendor/bin/phpcs` (WordPress Coding Standards, PHPCompatibilityWP 8.2+) | No errors, no warnings |
| PHP static analysis | `vendor/bin/phpstan analyse` (level 8, WordPress stubs) | No errors |
| JavaScript lint | `npm run lint:js` | No errors |
| CSS/SCSS lint | `npm run lint:css` | No errors |
| Version consistency | `bin/check-version.sh 1.0.0` | Consistent (header, constant, readme, package.json, CHANGELOG) |
| Composer | `composer validate --strict` | Runs in CI |

## 2. Unit tests

| Suite | Command | Result |
|---|---|---|
| PHPUnit + Brain Monkey (`tests/php`) | `vendor/bin/phpunit` | **71 tests, 281 assertions, OK** |
| Vitest (`tests/js`) | `npm run test:js` | **11 tests passed** |

Covered: settings validation and CSS variable sanitising, template helpers (escaping,
choices, display flags), query building and clamping, video URL parsing, REST argument
validation, ad code capability rules, the autoloader, section heading icons, core
integration detection; JS helpers for YouTube ids and list editing.

## 3. Build and package

| Check | Result |
|---|---|
| `npm run build` (`@wordpress/scripts`) | OK |
| `bin/build-zip.sh` | `dist/advercio-news-blocks.zip`, 276 entries, 830,460 bytes uncompressed; SHA-256 written next to it |
| ZIP contents | Only the plugin file, `uninstall.php`, `readme.txt`, `LICENSE`, `includes/`, `assets/`, `languages/`, `build/` (no source maps) and production `vendor/` (Plugin Update Checker). No `src/`, `tests/`, `node_modules/`, dev configuration or credentials. Checked by the script and again in CI. |

## 4. WordPress integration (local throwaway site)

Environment: WordPress 7.1.5, PHP 8.3.6, SQLite database, built-in PHP web server, no
internet access. The site was reset to a fresh install before each run and the plugin was
installed **from the production ZIP**. Advercio News Core 1.0.0 was an unmodified copy of
the core repository. No live site was touched.

Fixtures (`tests/integration/setup.php`): Hindi categories and 14 Hindi test posts with
generated images, a sticky post, hidden posts (draft, private, password-protected,
scheduled), comments, gallery images, an image ad and an ad code saved through the real admin
handler. With the core: breaking headlines, featured posts, view counts, an editorial label and
reporter names, all created through the core's own functions. The fixtures are clearly marked
test content and exist only in the throwaway site.

| Run | Command | Result |
|---|---|---|
| Core not installed | `php tests/integration/run.php <wp> --core=0` | **156 passed, 0 failed** |
| Core 1.0.0 active | `php tests/integration/run.php <wp> --core=1` | **161 passed, 0 failed** |
| Core deactivated after its data existed | `run.php --core=0` | **156 passed, 0 failed**; the page with all blocks returns HTTP 200 |
| Uninstall, default | Delete the plugin | Settings and ad codes kept; posts (18 → 18) and core options untouched |
| Uninstall, opt-in deletion | Enable *Delete data on uninstall*, delete | All plugin options, transients and ad codes removed; posts (18 → 18) and the core's 4 options untouched |
| Updater bootstrap | `Updater` loads PUC 5.7 | Library loaded, enabled, repository URL correct, release assets required (`REQUIRE_RELEASE_ASSETS`). **No real update was performed** (no release exists, no network). |
| debug.log | After every run | No entries from this plugin (only WordPress core's own update checks failing offline) |

`run.php` checks: registration of all 12 blocks; every block renders valid markup with
default and configured attributes; no hidden posts anywhere; breaking sources and modes;
featured sources, order and eager first image; latest pagination, load more, filter tabs and
the REST endpoint (paging, caching headers, validation, hidden posts); category children;
trending with core views and the fallback; grid/list layouts; labels; video embed URLs and
escaping; gallery captions and alt text; ad links, ad code saving, printing and permissions;
editor previews (permissions, no ad code execution); settings validation; the admin notice.

## 5. Browser and editor (headless Chromium)

| Run | Command | Core absent | Core active |
|---|---|---|---|
| Front end | `node tests/integration/browser-check.js <url> [shots]` | **91 passed, 0 failed** | **91 passed, 0 failed** |
| Block editor | `node tests/integration/editor-check.js <url> <user> <password> [shots]` | **25 passed, 0 failed** | **25 passed, 0 failed** |

Front end (Chromium via Playwright): at 320, 360, 375, 414, 430, 600, 768, 1024, 1280, 1440
and 1920 px wide, no horizontal overflow, no element wider than the viewport, Hindi text at
least 13 px, all tabs visible, no JavaScript errors; ticker scrolls and pauses; slider
arrows, dots and keyboard; load more; filter tabs; trending tabs with keyboard; video click
inserts a nocookie iframe; gallery lightbox with keys, focus trap and Escape; reduced motion;
works with JavaScript disabled. Screenshots of each width are saved when a directory is given.

Editor: login; settings save keeps the colour and shows a notice; 12 blocks in the inserter
category; ad code content is not sent to the editor; every block inserts and previews; the
ad code is not executed in the editor; a duplicated Latest News block gets a new id; inspector
panels open; the post saves and reloads with no invalid blocks; no JavaScript errors.

Not covered here: real phones and tablets, Safari/Firefox, screen readers, YouTube thumbnails
and Gravatar images (the sandbox had no internet), the vskawadh.com theme.

## 6. Staging

Not done. Requires a staging copy of vskawadh.com; see
[STAGING-CHECKLIST.md](STAGING-CHECKLIST.md).

## Running the tests

```bash
composer install && npm ci
```

```bash
vendor/bin/phpcs && vendor/bin/phpstan analyse && vendor/bin/phpunit
```

```bash
npm run lint:js && npm run lint:css && npm run test:js && npm run build
```

```bash
bin/build-zip.sh
```

The integration scripts need a **disposable** WordPress site. `setup.php` refuses to run
unless the site title is exactly "Advercio Blocks Test", because it deletes and creates content:

```bash
php tests/integration/setup.php /path/to/test-wp [--with-core]
```

```bash
php tests/integration/create-pages.php /path/to/test-wp
```

```bash
php tests/integration/run.php /path/to/test-wp --core=0
```

The browser scripts need Playwright with Chromium (`CHROMIUM_PATH` can point to a browser
binary). Never run any of these scripts against a live or staging site with real content.
