# Advercio News Core compatibility report

This report records what was found when the core plugin was inspected before
Advercio News Blocks was built, and exactly which parts of it the blocks use.
Nothing in the core plugin was modified.

| | |
|---|---|
| Inspected | `nirvanfreelancing-design/advercio-news-core`, commit `d91d48b` ("Prepare release 1.0.0"), version 1.0.0 |
| Core requirements | WordPress 6.2+, PHP 7.4+ |
| Blocks requirements | WordPress 6.6+, PHP 8.2+ (stricter; see "Version requirements") |
| Minimum core version used | 1.0.0 (`Core_Integration::MIN_VERSION`) |

## Naming

The brief calls the core plugin **"VSK News Core"**. The plugin that exists is named
**"Advercio News Core"** (slug `advercio-news-core`, text domain `advercio-news-core`,
function prefix `advercio_news_core_`). There is no plugin, constant or function
named "VSK News Core". Advercio News Blocks integrates with Advercio News Core under
its real names. Please confirm this is the plugin meant by "VSK News Core".

## What the core plugin provides

### Constants

| Constant | Value in 1.0.0 | Used by the blocks |
|---|---|---|
| `ADVERCIO_NEWS_CORE_VERSION` | `1.0.0` | Yes: detection and minimum version check |
| `ADVERCIO_NEWS_CORE_DB_VERSION`, `_FILE`, `_PATH`, `_URL`, `_BASENAME`, `_MIN_PHP`, `_MIN_WP` | | No |

### Public functions (`includes/functions.php`, documented as template tags in the core README)

| Function | Returns | Used by the blocks |
|---|---|---|
| `advercio_news_core_get_meta( $key, $post = null )` | `string\|int` | Yes: reporter name (`reporter`) for the author line |
| `advercio_news_core_get_views( $post = null )` | `int` all-time views | Yes: view counts (feature flag) |
| `advercio_news_core_get_label( $post = null )` | `WP_Term\|null` | Yes: editorial label badge; also part of detection |
| `advercio_news_core_label_badge( $post = null )` | HTML | No (the blocks build their own badge markup) |
| `advercio_news_core_reading_time( $post = null )` | `int` minutes | No |
| `advercio_news_core_breaking_ticker()` | prints | No (the Breaking News block has its own ticker) |
| `advercio_news_core_is_featured()`, `advercio_news_core_is_breaking()` | `bool` | No |

### REST API (`/wp-json/advercio-news-core/v1`)

| Method | Route | Access | Used by the blocks |
|---|---|---|---|
| GET | `/breaking` | Public | Yes, dispatched internally with `rest_do_request()` (no HTTP request) |
| GET | `/trending?period=day\|week\|month\|all&count=1–20&category=` | Public | Yes, internally; `count` is capped at 20 by the core |
| POST | `/views/{id}` | Public | **No.** The blocks never record views; view tracking stays in the core |
| POST | `/breaking/order`, `/featured/order` | Editors | No |
| GET | `/posts/search` | Authors+ | No (the editor uses the WordPress REST API) |

### Hooks

| Hook | Type | Used by the blocks |
|---|---|---|
| `advercio_news_core_breaking_changed` | action | Yes: clears the blocks' 60-second breaking cache |
| `advercio_news_core_featured_changed` | action | Not needed (featured posts are not cached by the blocks) |
| `advercio_news_core_loaded`, `_migrated`, `_view_recorded` | actions | No |
| `advercio_news_core_editor_capability`, `_admin_capability`, `_breaking_items`, `_bot_pattern`, `_client_ip`, `_update_repository` | filters | No (`_breaking_items` applies inside the core's own REST response, so customisations carry over) |

### Data

| Data | Storage | Used by the blocks |
|---|---|---|
| Editorial labels | Taxonomy `advercio_label`; colour in term meta `advercio_label_color` | Yes: Special News "by label" source, label badges and colours, editor label list |
| Article metadata | Post meta `_advercio_subtitle`, `_advercio_reporter`, `_advercio_editor`, `_advercio_image_caption`, `_advercio_image_credit`, `_advercio_update_note`, `_advercio_reading_time`, `_advercio_priority`, `_advercio_breaking` | Only `reporter`, and only through `advercio_news_core_get_meta()`; meta keys are never read directly |
| Breaking headlines | Private post type `advercio_breaking` (+ `_advercio_bn_*` meta) | Only through `GET /breaking` |
| Featured list | Post meta `_advercio_featured`, `_advercio_featured_order`, `_advercio_featured_expiry` | Only through `Featured_News::get_posts()` (below) |
| View counts | Tables `{prefix}advercio_views_daily`, `{prefix}advercio_views_total` | Only through `GET /trending` and `advercio_news_core_get_views()`; tables are never queried directly |
| Settings | Option `advercio_news_core_settings` | No |

### Shortcodes and blocks

The core registers 5 shortcodes (`advercio_breaking_news`, `advercio_featured_news`,
`advercio_trending_news`, `advercio_latest_news`, `advercio_category_news`) and
5 blocks (`advercio-news-core/*`, category `advercio-news`). Advercio News Blocks does not
use or replace them; its blocks use the separate namespace `advercio-news-blocks/*` and the
category `advercio-news-blocks`, so both sets can be used on the same site.

## The one non-template-tag API used

The featured list has no template tag or REST route. Its ordering, enabled flag and
expiry logic live in `\Advercio\NewsCore\Featured_News::get_posts( $limit = 0, $category_id = 0 )`,
a `public static` method documented in the source as returning published, enabled,
unexpired featured posts in editorial order. The blocks call it only after
`is_callable()` succeeds, and fall back to sticky posts if it is missing or returns
something unexpected. **Recommendation for the core:** document this method (or add a
`advercio_news_core_get_featured_posts()` template tag) as public API so it is covered
by its backwards-compatibility promise.

## Detection

`Core_Integration::is_active()` returns true only when:

1. `ADVERCIO_NEWS_CORE_VERSION` is defined and is at least 1.0.0, and
2. `advercio_news_core_get_label()` exists.

The result can be forced with the `advercio_news_blocks_core_active` filter (for
example `add_filter( 'advercio_news_blocks_core_active', '__return_false' )` to test fallbacks).
Our plugin boots at `plugins_loaded` priority 20, after the core (priority 10).

## Behaviour with and without the core

| Feature | Core active | Core missing |
|---|---|---|
| Breaking News (source "core") | Core headlines, in core priority order, respecting schedules and the enabled flag | Latest posts (optionally from chosen categories) |
| Featured News (source "core") | Core featured list in editorial order, without expired items | Sticky posts, then latest posts to fill the slides |
| Trending News | Core ranking by views for today / 7 days / 30 days / all time, with view counts | Most-commented posts published in the period; view counts hidden; or nothing (fallback "none") |
| Special News (source "label") | Posts with the chosen editorial label | Nothing on the site; a message in the editor |
| Label badges | Shown with the label colour | Hidden |
| Author line | Core reporter name, else the WordPress author | WordPress author |
| Admin notice | None | Dismissible notice on Dashboard, Plugins and the News Blocks settings page |

All other blocks (Latest, Category, Grid, List, Video, Gallery, Advertisement, Section
Heading) use only WordPress data and behave the same either way.

## Version requirements

The blocks require PHP 8.2 and WordPress 6.6, higher than the core's PHP 7.4 / WordPress 6.2.
WordPress 6.6 is needed for the `react-jsx-runtime` script that the editor bundle built by
`@wordpress/scripts` depends on. A site that runs the core on PHP 7.4–8.1 must upgrade PHP
before activating the blocks; the blocks then show an admin notice instead of running.

## Verified

The integration was tested against the real core plugin (1.0.0, unmodified copy) in a
throwaway WordPress 7.1.5 site; see [TESTING.md](TESTING.md). The tests created core data
only through the core's own functions (`Breaking_News::save_item()`, `Featured_News::add()`,
`Trending_News::record()`) and checked that the blocks show it, then deactivated the core and
checked that every block falls back without errors.
