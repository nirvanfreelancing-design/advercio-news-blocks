# Block usage guide

All twelve blocks are in the block inserter under **Advercio News Blocks** (search for
"Advercio" or the block name). They are dynamic: the page stores only the settings, and
the articles are fetched when the page is viewed, so a home page never goes stale.

In the editor each block shows a live preview rendered by the server. Links in previews
are disabled so a click selects the block instead of leaving the editor. If a block has
nothing to show (for example a gallery without images), the editor shows a short
explanation; visitors see nothing.

## Settings shared by the article blocks

Latest News, Category News, Trending News, News Grid, News List and Special News share
these panels:

| Panel | Settings |
|---|---|
| **Articles** | Number of articles; categories and tags; order (newest, oldest, recently updated, title, most commented, random); skip the first *n*; **Exclude the article being viewed** (on by default, useful in sidebars on article pages); **Skip articles shown by earlier Advercio blocks** (avoids duplicates on a home page; it applies only to blocks *above* this one). |
| **Display** | *Use global display settings* (on by default; follows News Blocks → Settings) or the block's own toggles: image, excerpt, date, author, category, editorial label; excerpt length in words. |
| **Layout** | Columns for desktop, tablet and mobile (0 = global default); image aspect ratio (16:9, 4:3, 3:2, 1:1, 3:4, 21:9, original or global default); image size; headline size. |
| **Block supports** | Alignment (wide/full), spacing (margin and padding), anchor and additional CSS class from the standard WordPress panels. |

Columns adapt to the space the block actually has (CSS container queries), so a 4-column
grid placed in a narrow sidebar automatically shows fewer columns.

## The blocks

### Breaking News
A ticker for the site header or the top of the home page.
- **Source:** *Advercio News Core* (headlines managed in the core, in their priority order, respecting start/end times); *Latest posts* (optionally from categories); *Selected posts* (pick and order headlines by hand). Without the core, "Advercio News Core" falls back to latest posts.
- **Mode:** *Scroll* (continuous marquee; speed in pixels per second) or *Static* (one headline at a time; interval in seconds).
- Label text (e.g. "ब्रेकिंग न्यूज़"), label icon, pause on hover, and colours for the label and the ticker.
- Visitors get a pause button. With "reduce motion" enabled in their system, the ticker shows one headline at a time instead of scrolling.

### Featured News
A hero slider.
- **Source:** *Advercio News Core* featured list; *Selected posts*; *Sticky posts* (filled up with the latest posts); *Latest posts*.
- **Layout:** *Overlay* (text on the image) or *Split* (image beside text on wide screens).
- Arrows, dots, optional autoplay (with interval; pauses on hover, on focus and when the tab is hidden), overlay colour, aspect ratio, image size, headline size.
- Swipe on touch screens; Left/Right arrow keys when the slider has focus. The first image is loaded eagerly with high priority; the others are lazy-loaded.

### Latest News
- **Layout:** grid, list or compact (headlines only).
- **Pagination:** none, numbered pages, or a **Load more** button. Each block gets its own page parameter (`?anb-page-<id>=2`, a duplicated block gets a new id), so several blocks on one page page independently.
- **Category filter tabs:** "All" plus one tab per selected category; switching tabs loads articles without reloading the page.
- Optional title, "View all" link and text.

### Category News
A home-page section for one category.
- Category, include sub-categories, title (defaults to the category name; can be overridden), category description, "View all" link (to the category archive), accent colour.
- **Layout:** *Lead* (one large story with a list), *Grid*, *List*.

### Trending News
- **Period:** today, last 7 days, last 30 days, all time. Optional **period tabs** let visitors switch.
- **Layout:** numbered, list, grid. Rank numbers and view counts can be turned off.
- With Advercio News Core: ranking and view counts come from the core's view tracking (the blocks do not track views themselves).
- Without it: **Fallback** "most commented" ranks articles published in the period by comment count and hides view counts; "none" shows nothing.

### News Grid
- 2–6 columns (with tablet and mobile overrides), *Large first article* option, aspect ratio, typography, categories, excerpt, date and author.
- **Source:** query (categories/tags/order) or *Selected posts*.

### News List
- Image left or right; image width small/medium/large; compact rows; dividers; date and category; excerpt.

### Video News
- **Videos added by hand:** paste a YouTube or Vimeo URL, or choose a video from the Media Library; set the title, duration (`m:ss` or `h:mm:ss`) and an optional custom thumbnail. Any other https link is shown as a thumbnail that opens the link.
- **Or articles:** show posts (for example from a "Video" category) with their featured images.
- **Play:** *inline* (the player loads only after the visitor presses play: YouTube from `youtube-nocookie.com`, Vimeo with "do not track") or *open link*.
- The block embeds players; it never copies or downloads videos.

### Photo Gallery
- Choose images from the Media Library (reorder them in the media gallery dialog) and add a caption (defaults to the image's caption) and a credit per image.
- **Layout:** grid, featured (first image large) or masonry.
- **Lightbox:** opens in a dialog; Left/Right arrow keys and swipe to move, Escape to close, focus stays in the dialog and returns to the image afterwards.

### Special News
For campaigns and special coverage ("चुनाव 2027", "महाकुंभ").
- **Source:** editorial label from Advercio News Core, category, tag or selected posts.
- Banner with title, subtitle, image and link; special label text shown on each article; section background, text and accent colours.

### Advertisement
- **Image ad:** image, link (opens in a new tab by default, with `rel="sponsored noopener noreferrer"`), alt text.
- **Ad code:** choose an ad code created under **News Blocks → Ad codes** (administrators with the `unfiltered_html` capability only). The code is never stored in the page and never runs inside the editor (a placeholder is shown).
- Alignment, maximum width, minimum height (reserves space to avoid layout shift), "Advertisement" label, and visibility per device: mobile (< 600px), tablet (600–1023px), desktop (≥ 1024px). Hidden devices still download the markup; use ad-network targeting to avoid loading the ad itself.

### Section Heading
- Title, subtitle, heading level (h2–h4), accent style (bar, underline, left border, none), icon (news, flame, video, camera, star, megaphone, flag, globe), alignment, "View all" link and text, and colours. Font size and family come from the standard Typography panel.

## Global settings (News Blocks → Settings)

| Section | Settings |
|---|---|
| Brand colours | Preset (*VSK Awadh*: navy #142B45, saffron #ED7015, red #A51D16, white, light #F7F8FA; *Neutral*; *Custom*) and seven colours |
| Typography | Headline and body font families (empty = theme fonts; no web fonts are loaded), base size, line height, headline weight |
| Layout | Image aspect ratio, corner radius, gap, maximum content width, columns for desktop/tablet/mobile |
| Display defaults | Image, excerpt, date, author, category, label; excerpt length; date format (site format or relative, e.g. "2 hours ago") |
| Advanced | Print CSS variables, load front-end CSS, GitHub updates, delete data on uninstall |

The settings are printed as CSS custom properties on `:root` (for example
`--anb-color-accent`, `--anb-radius`), so a theme can override any of them:

```css
body { --anb-color-accent: #c2410c; }
.site-sidebar { --anb-cols: 1; }
```
