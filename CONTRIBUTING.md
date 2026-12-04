# Contributing

## Setup

Requirements: PHP 8.2+, Composer 2, Node.js 22+.

```bash
composer install
```

```bash
npm ci
```

```bash
npm start
```

`npm start` rebuilds `build/` on change. Symlink or copy the folder into a **local** WordPress
site's `wp-content/plugins` to try it.

## Layout

| Path | Contents |
|---|---|
| `advercio-news-blocks.php` | Plugin header, constants, requirement checks, boot |
| `includes/` | PHP classes (namespace `Advercio\NewsBlocks`, autoloaded); `includes/blocks/` one render class per block |
| `src/blocks/<block>/` | `block.json`, editor code (`edit.js`), styles (`style.scss`), front-end script (`frontend.js`) |
| `src/common`, `src/components`, `src/editor`, `src/utils` | Shared styles, editor components and helpers |
| `assets/` | Admin screen CSS/JS (not built) |
| `tests/php`, `tests/js` | Unit tests (PHPUnit + Brain Monkey, Vitest) |
| `tests/integration` | Scripts for a disposable WordPress site; see [docs/TESTING.md](docs/TESTING.md) |
| `bin/` | `build-zip.sh` (production ZIP), `check-version.sh` |

## Conventions

- WordPress Coding Standards; PHPStan level 8; `@wordpress/scripts` ESLint and Stylelint rules.
- Blocks are dynamic (`save` returns `null`); all markup is rendered in PHP and escaped at output.
- Treat block attributes as untrusted input in PHP: whitelist, clamp, sanitise.
- CSS classes are prefixed `anb-`, custom properties `--anb-`, PHP hooks `advercio_news_blocks_`.
- Use only documented Advercio News Core APIs, through `Core_Integration`, and always provide a
  WordPress-only fallback. Never write to the core's data. See [docs/COMPATIBILITY.md](docs/COMPATIBILITY.md).
- All user-facing strings are translatable with the text domain `advercio-news-blocks`.
- No secrets, tokens or real production data in the repository.

## Before opening a pull request

```bash
vendor/bin/phpcs && vendor/bin/phpstan analyse && vendor/bin/phpunit
```

```bash
npm run lint && npm run test:js && npm run build
```

The *Tests* workflow runs the same checks on PHP 8.2–8.4 and builds the ZIP. Add a line to
`CHANGELOG.md` under an `Unreleased` heading. Releases are described in
[docs/RELEASING.md](docs/RELEASING.md).
