# Changelog

All notable changes to Advercio News Blocks are documented here.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## [1.0.1] - 2026-12-05

### Changed
- The plugin ZIP no longer contains the empty JavaScript stubs (about 1 KB each) that the build creates for blocks without front-end scripts; they were never loaded.

### Added
- Translation template `languages/advercio-news-blocks.pot` (generated during the build) for translating the plugin, for example into Hindi.

## [1.0.0] - 2026-12-04

First release.

### Added
- Twelve dynamic, server-rendered blocks in the "Advercio News Blocks" category: Breaking News, Featured News, Latest News, Category News, Trending News, News Grid, News List, Video News, Photo Gallery, Special News, Advertisement and Section Heading.
- Optional integration with Advercio News Core 1.0.0+ (breaking headlines, featured list, trending ranking and view counts, editorial labels, reporter name). Every block keeps working without it, using WordPress-only fallbacks.
- Global design settings (News Blocks → Settings): colour presets (VSK Awadh, Neutral, Custom), typography, image aspect ratio, radius, spacing, content width, responsive columns and display defaults, output as overridable CSS custom properties.
- Ad codes: administrator-only storage for third-party ad scripts; the block references an ad code by ID and never stores code in post content.
- Public read-only REST endpoint `advercio-news-blocks/v1/latest` for "Load more" and category filter tabs.
- Updates from GitHub Releases through Plugin Update Checker.
