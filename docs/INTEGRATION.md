# Integration guide (themes and developers)

## Theme independence and theme.json

The blocks work with any theme that supports the block editor (block themes and classic
themes), and they inherit from the theme wherever the theme has an opinion:

| Aspect | Behaviour |
|---|---|
| Fonts | Inherit the theme's fonts (theme.json `typography.fontFamilies` / theme CSS) unless fonts are set in News Blocks → Settings. The plugin never loads web fonts. |
| Width and alignment | Wide and full alignment use the theme's `layout.contentSize` / `wideSize`. |
| Spacing | Margin and padding controls use the theme's spacing presets. |
| Colours in block controls | Colour pickers in the blocks show the theme palette (theme.json `color.palette`) and allow custom colours. |
| Section Heading typography | Font size, line height, family and weight controls use the theme's presets; the default size uses `--wp--preset--font-size--x-large` when the theme defines it. |
| Brand colours, radius, gap, columns | Plugin settings, printed as CSS custom properties on `:root`, so the theme can override them. |

## CSS custom properties

Printed once per page (only on pages with a block, as an inline style attached to the shared
stylesheet):

| Property | From setting |
|---|---|
| `--anb-color-primary`, `--anb-color-accent`, `--anb-color-highlight`, `--anb-color-background`, `--anb-color-surface`, `--anb-color-text`, `--anb-color-muted` | Brand colours |
| `--anb-font-heading`, `--anb-font-body`, `--anb-font-size`, `--anb-line-height`, `--anb-heading-weight` | Typography |
| `--anb-radius`, `--anb-gap`, `--anb-aspect`, `--anb-content-width` | Layout |
| `--anb-cols`, `--anb-cols-tablet`, `--anb-cols-mobile` | Default columns |

Override them in the theme with a more specific selector:

```css
/* Theme stylesheet */
body { --anb-color-accent: var(--wp--preset--color--accent); --anb-radius: 0; }
.sidebar .anb-block { --anb-cols: 1; }
```

To print nothing and style everything in the theme, turn off *Print CSS variables* and
*Load front-end CSS* in News Blocks → Settings → Advanced.

All block markup uses BEM-style classes prefixed `anb-` (`.anb-card`, `.anb-card__title`,
`.anb-ticker__item`, …) plus the standard `wp-block-advercio-news-blocks-{block}` class.

## PHP hooks

| Hook | Type | Purpose |
|---|---|---|
| `advercio_news_blocks_loaded` | action | Fires after the plugin has booted (`Plugin` instance as argument). |
| `advercio_news_blocks_core_active` | filter `( bool $active )` | Force the Advercio News Core integration on or off. |
| `advercio_news_blocks_css_variables` | filter `( array $vars )` | Change the CSS custom properties. Names must match `--anb-[a-z0-9-]+`; values containing `< > { } ; \` are dropped. |
| `advercio_news_blocks_primary_category` | filter `( WP_Term\|false $term, WP_Post $post, WP_Term[] $terms )` | Choose the category badge shown on cards (default: the first of the post's categories). Return a `WP_Term` or `null`. |
| `advercio_news_blocks_ad_code` | filter `( string $code, int $id )` | Change or suppress an ad code right before output (for example consent management). |
| `advercio_news_blocks_admin_capability` | filter `( string $cap )` | Capability for the settings screen and ad codes (default `manage_options`). Ad code saving also always requires `unfiltered_html`. |
| `advercio_news_blocks_update_repository` | filter `( string $url )` | GitHub repository checked for updates. |

Example: never show the parent category "देश" as the badge when a more specific one exists.

```php
add_filter( 'advercio_news_blocks_primary_category', function ( $term, $post, $terms ) {
	foreach ( $terms as $candidate ) {
		if ( 'desh' !== $candidate->slug ) {
			return $candidate;
		}
	}
	return $term;
}, 10, 3 );
```

## REST API

`GET /wp-json/advercio-news-blocks/v1/latest` is used by "Load more" and the category tabs
of the Latest News block. It is public and read-only, returns only published,
non-password-protected posts, accepts a whitelisted subset of block attributes (`query`,
max 2,000 characters, JSON), `page` (1–100) and `category`, and responds with
`{ html, page, pages }` and `Cache-Control: public, max-age=300`. It is not intended as a
general API and may change between minor versions.

Editor previews use the standard WordPress block renderer endpoint
(`/wp/v2/block-renderer/...`), which requires a logged-in user who can edit posts.

## Advercio News Core

See [COMPATIBILITY.md](COMPATIBILITY.md) for every core API used and the fallbacks.

## Caching and page caches

| Data | Cache |
|---|---|
| Core breaking headlines | Transient, 60 s; cleared when the core fires `advercio_news_core_breaking_changed` |
| Core trending ranking | Transient per period/count/category, 5 min |
| Everything else | WordPress object cache (queries prime post, term, meta and thumbnail caches) |

The blocks are compatible with full-page caches (no cookies, no per-visitor output). With a
page cache, the ticker and trending lists update when the cached page expires; "Load more"
responses can be cached by a CDN for 5 minutes.
