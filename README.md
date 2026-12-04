# Advercio News Blocks

Gutenberg blocks for WordPress news portals, by Advercio. Twelve dynamic, server-rendered
blocks for building news home pages and section pages with the block editor:

Breaking News · Featured News · Latest News · Category News · Trending News · News Grid ·
News List · Video News · Photo Gallery · Special News · Advertisement · Section Heading

- Works with any block or classic theme; inherits theme.json fonts, spacing and palette.
- Global design settings output as CSS custom properties (`--anb-*`), with a VSK Awadh preset.
- Responsive from 320 px using container queries; readable Hindi text.
- Loads CSS and JavaScript only for the blocks on a page; no jQuery or libraries.
- Optional integration with [Advercio News Core](https://github.com/nirvanfreelancing-design/advercio-news-core)
  1.0.0+ (breaking headlines, featured list, trending views, editorial labels). Every block
  works without it.
- Updates from GitHub Releases.

**Requirements:** WordPress 6.6+, PHP 8.2+.

## Installation

Download `advercio-news-blocks.zip` from the latest
[release](https://github.com/nirvanfreelancing-design/advercio-news-blocks/releases) (not the
"Source code" archive) and upload it in Plugins → Add New → Upload Plugin. Later versions
arrive through Dashboard → Updates.

## Documentation

| Document | Contents |
|---|---|
| [docs/BLOCKS.md](docs/BLOCKS.md) | How to use each block and the global settings |
| [docs/INTEGRATION.md](docs/INTEGRATION.md) | Themes, CSS variables, PHP hooks, REST API, caching |
| [docs/COMPATIBILITY.md](docs/COMPATIBILITY.md) | Advercio News Core APIs used, fallbacks, version requirements |
| [docs/SECURITY-PERFORMANCE.md](docs/SECURITY-PERFORMANCE.md) | Security measures and performance measurements |
| [docs/TESTING.md](docs/TESTING.md) | What was tested, how, and the results |
| [docs/STAGING-CHECKLIST.md](docs/STAGING-CHECKLIST.md) | Checks before installing on the live site |
| [docs/RELEASING.md](docs/RELEASING.md) | How releases and automatic updates work |
| [CONTRIBUTING.md](CONTRIBUTING.md) | Development setup and conventions |
| [CHANGELOG.md](CHANGELOG.md) | Changes per version |

## Translations

All strings use the text domain `advercio-news-blocks` (PHP and JavaScript). No translation
files are included yet; a `.pot` file can be generated with `wp i18n make-pot . languages/advercio-news-blocks.pot`.
Block labels shown to visitors (for example the ticker label) can be set per block, in Hindi
or any language.

## License

GPL-2.0-or-later. Includes [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker) (MIT).
