# Staging checklist

Use a staging copy of vskawadh.com, never the live site. Install the plugin from the release
ZIP (or the CI artifact), not from the source repository. Tick each item and note the result.

## Before installing

- [ ] Staging is a recent copy of live (database, uploads, theme, plugins) and not indexed by search engines.
- [ ] Backup of staging taken.
- [ ] PHP version is 8.2 or newer; WordPress 6.6 or newer. Record both: ______
- [ ] Advercio News Core is active and at 1.0.0 or newer (it is the plugin the brief calls "VSK News Core"; confirm). Record version: ______
- [ ] `WP_DEBUG` and `WP_DEBUG_LOG` enabled, `WP_DEBUG_DISPLAY` off; debug.log emptied.
- [ ] Note page-cache, CDN, optimisation (minify/combine/defer/lazy-load) and security plugins in use: ______

## Install and settings

- [ ] Upload the ZIP through Plugins → Add New → Upload; activate. No errors, no notices.
- [ ] No "Advercio News Core is not active" notice (the core is active).
- [ ] News Blocks → Settings: choose the *VSK Awadh* preset; save; notice shown; values kept.
- [ ] Fonts: leave empty to use the theme's Hindi font, or set the font the theme uses; check headlines and body text.

## Blocks on a test page (draft, then a private page)

For each block: insert, configure, preview in the editor, publish, view as a visitor.

- [ ] Breaking News: core source shows the same headlines and order as the core's admin; label "ब्रेकिंग न्यूज़"; scroll and static modes; pause button.
- [ ] Featured News: core featured list in editorial order; expired items absent; overlay and split; arrows, dots, swipe on a phone.
- [ ] Latest News: grid/list/compact; load more; numbered pages; filter tabs with real categories.
- [ ] Category News: each main category; sub-categories; view-all link.
- [ ] Trending News: today / 7 days / 30 days; view counts match the core's reports; tabs.
- [ ] News Grid, News List: columns on desktop, tablet, phone; aspect ratios; long Hindi headlines.
- [ ] Video News: real YouTube and Vimeo URLs; thumbnails load; play inline.
- [ ] Photo Gallery: real photos with captions and credits; lightbox on phone and desktop.
- [ ] Special News: a real editorial label (for example a campaign); banner and colours.
- [ ] Advertisement: an image ad; an ad code from the real ad network (created by an administrator); device visibility; reserved height prevents layout shift; ads.txt/consent unaffected.
- [ ] Section Heading: every accent style and icon with the theme.
- [ ] Rebuild the home page layout on a copy of the home page and compare with the current home page.

## Theme and plugins

- [ ] Blocks inherit the theme's fonts and look consistent in the header, content and sidebar areas.
- [ ] No overflow or overlapping with the theme's header, sticky menus or sidebars.
- [ ] Page cache: pages cache and purge normally; load more works on a cached page.
- [ ] Optimisation plugins: block scripts still work if JS is deferred/combined; CSS not broken by combining. Exclude `advercio-news-blocks` files if needed.
- [ ] Security/firewall plugin does not block `/wp-json/advercio-news-blocks/v1/latest`.
- [ ] Core shortcodes/blocks already on the site still work beside the new blocks.

## Devices and browsers

- [ ] Real Android phone (Chrome), iPhone (Safari), tablet, desktop Chrome, Firefox, Safari, Edge.
- [ ] 320 px width: no sideways scrolling anywhere on the page.
- [ ] Hindi text readable; conjuncts and matras not clipped in headlines, tickers and badges.
- [ ] Keyboard only: tab through ticker, slider, tabs, gallery; focus visible.
- [ ] Screen reader spot check (TalkBack or VoiceOver) on the ticker, slider and gallery.

## Performance

- [ ] PageSpeed Insights / Lighthouse (mobile) for the home page before and after: LCP ______ → ______, CLS ______ → ______, INP ______ → ______.
- [ ] Query Monitor on the new home page: query count and time; no slow queries from the plugin.
- [ ] A page without blocks loads no `advercio-news-blocks` files.

## Updates and uninstall

- [ ] Once a GitHub release exists: Dashboard → Updates shows it on a staging copy with an older version; update succeeds; settings kept.
- [ ] Deactivate and reactivate: content and settings kept.
- [ ] Deactivate the core: blocks fall back without errors; admin notice appears; reactivate the core.

## Finish

- [ ] debug.log has no entries from `advercio-news-blocks`.
- [ ] Results recorded and shared; problems filed as issues.
- [ ] Approval to install on live given by: ______ on ______
