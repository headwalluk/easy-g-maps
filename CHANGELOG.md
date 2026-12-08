# Changelog

All notable changes to Easy G Maps will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [2.1.0] — 2026-12-08

### Added

- **AI agents can add and edit maps**, through the WordPress Abilities API over REST or MCP. Seven abilities: `easy-g-maps/get-configuration`, `find-maps`, `list-maps`, `build-map-markup`, `add-map`, `update-map` and `remove-map`. They work on post content, blocks and shortcodes alike, can convert a shortcode to a block and back, and save through the normal post save, so every change leaves a revision. A user needs `edit_posts` (filter: `easy_g_maps_abilities_capability`) and can only change posts they could edit. See `docs/ai-agents.md`.

### Changed

- The block's labels are now translated. They were never loaded for translation before; they now come from PHP with context for translators, so wp-translate picks them up.

## [2.0.0] — 2026-12-01

**Breaking: the plugin now needs PHP 8.2 and WordPress 6.9.** Sites below either floor stop being offered updates.

### Added

- **Delete all plugin data when uninstalled**, a new setting, off by default. Deleting the plugin always clears its cached update check; with this ticked it also deletes the plugin's settings, including the API key.
- An invalid stored setting is logged, and the default is used in its place.

### Changed

- **The map container no longer carries a `style` attribute.** Its height and width travel in the `data-egm-map` config, under a new `size` key, and `assets/public/maps.js` applies them, so a strict Content Security Policy no longer blocks map sizing. Until the script runs, maps are 400px tall. Theme overrides of `easy-g-maps/map.php` keep working.
- The settings page saves through the WordPress Settings API.
- The GitHub updater is the current shared version. It passes each release's PHP and WordPress requirements to WordPress, refuses an auto-update the site can't run, withdraws a pending offer when `easy_g_maps_updater_enabled` returns false, and no longer sends the site's URL to GitHub.
- An `easy_g_maps_map_args` filter that returns something other than an array is logged, and the unfiltered config is used. A map whose config the browser can't read shows a short message in its place instead of an empty box.

### Removed

- `readme.txt`. The plugin isn't on wordpress.org; `README.md`, `CHANGELOG.md` and `docs/` cover it.

### Known issues

- In current versions of the block editor, the Easy G Map block's preview may not draw the map. Saved settings and the published page are unaffected. Since 1.0.0.

## [1.0.0] — 2026-06-01

### Added
- Single settings page (Settings → Easy G Maps) storing one Google Maps API key.
- Client-side **Test key** button that loads the Maps JS API in the browser, catches authentication failures, and probes the Maps JavaScript, Geocoding, and Places APIs (the correct way to validate a referrer-restricted key).
- `[egm_map]` shortcode with `map_name`, `address`, `lat`, `lng`, `place_id`, `zoom`, `height`, `width`, `map_type`, `marker`, `marker_title`, `marker_text`, and `marker_color` attributes.
- **Easy G Map** Gutenberg block (dynamic, no build step) with sidebar controls and a live `ServerSideRender` preview, reusing the shortcode renderer.
- Locate a map by address (geocoded in the browser), by `lat`/`lng`, or by Google Place ID.
- `easy_g_maps_markers` filter (keyed by `map_name`) for adding markers in code — multi-marker support — and `easy_g_maps_map_args` filter for the full map config.
- Lazy asset loading: the Google Maps script is only enqueued on pages that contain a map.
- Theme-overridable container template (`easy-g-maps/map.php` in the theme).
- Self-updates from GitHub Releases: the plugin checks its release feed and installs new versions through the normal WordPress plugin-update screen. Disable per-site with the `easy_g_maps_updater_enabled` filter.
- A tag-triggered release workflow that builds and attaches the distribution zip each release.

[Unreleased]: https://github.com/headwalluk/easy-g-maps/compare/v2.0.0...HEAD
[2.0.0]: https://github.com/headwalluk/easy-g-maps/releases/tag/v2.0.0
[1.0.0]: https://github.com/headwalluk/easy-g-maps/releases/tag/v1.0.0
