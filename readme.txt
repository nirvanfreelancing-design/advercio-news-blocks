=== Advercio News Blocks ===
Contributors: advercio
Tags: news, blocks, gutenberg, news ticker, magazine
Requires at least: 6.6
Tested up to: 7.1
Requires PHP: 8.2
Stable tag: 1.0.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Gutenberg blocks for news portals: breaking ticker, featured slider, latest, category, trending, grid, list, video, gallery, special coverage, ads and section headings.

== Description ==

Advercio News Blocks adds twelve dynamic blocks for building news home pages and section pages with the block editor. Every block is rendered on the server, so content is always current and works with any block theme or classic theme that supports the block editor.

Blocks:

* **Breaking News** – scrolling or rotating ticker with pause control.
* **Featured News** – hero slider with arrows, dots, keyboard and swipe support.
* **Latest News** – grid, list or compact layout, category filter tabs, numbered pagination or "Load more".
* **Category News** – section for one category with a lead story, grid or list.
* **Trending News** – today, 7 days, 30 days or all time, with ranks and view counts.
* **News Grid** – 2 to 6 columns with an optional large first article.
* **News List** – image left or right, compact rows.
* **Video News** – YouTube (privacy-enhanced), Vimeo, Media Library or link-out videos, click-to-play.
* **Photo Gallery** – Media Library images with captions, credits and an accessible lightbox.
* **Special News** – special coverage sections with a banner, label and custom colours.
* **Advertisement** – image ads or administrator-approved ad codes, per-device visibility.
* **Section Heading** – title, subtitle, accent styles, icons and a "View all" link.

= Advercio News Core integration =

When [Advercio News Core](https://github.com/nirvanfreelancing-design/advercio-news-core) 1.0.0 or newer is active, blocks can use its breaking headlines, featured list, trending ranking with view counts, editorial labels and reporter names. Without it, the blocks use WordPress data instead (latest posts, sticky posts, most-commented posts) and an admin notice explains what is missing.

= Privacy =

The plugin does not track visitors and sets no cookies. YouTube videos load from youtube-nocookie.com and Vimeo videos with "do not track", only after the visitor presses play. Video thumbnails for YouTube are loaded from i.ytimg.com.

== Installation ==

1. Download `advercio-news-blocks.zip` from the GitHub Releases page (not "Source code").
2. In WordPress go to Plugins → Add New → Upload Plugin, choose the ZIP and activate.
3. Optional: install and activate Advercio News Core.
4. Adjust colours and defaults under News Blocks → Settings.

== Frequently Asked Questions ==

= Does it require Advercio News Core? =

No. All blocks work on a standard WordPress installation. Features that depend on the core (core breaking headlines, featured list, view counts, editorial labels) show a notice in the editor when it is missing.

= Who can add ad code? =

Only administrators who also have the `unfiltered_html` capability. Code is printed only while the administrator who saved it still has that capability. Ad codes are never run inside the editor.

== Changelog ==

= 1.0.1 =
* Added a translation template (languages/advercio-news-blocks.pot).
* The plugin package no longer contains unused empty script files.

= 1.0.0 =
* First release.
