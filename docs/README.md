# Easy G Maps — Documentation

Everything you need to install, configure, and extend Easy G Maps.

These guides are for **site owners** placing maps on their pages and for **developers** integrating with or extending the plugin. For internal build notes and the project roadmap, see [`../dev-notes/`](../dev-notes/00-project-tracker.md).

## Getting started

1. **[Installation](installation.md)** — install and activate the plugin.
2. **[Google API key](google-api-key.md)** — create, enable, and *secure* the key the plugin needs. **Do this before placing a map.**

## Placing a map

- **[Shortcode reference](shortcode.md)** — `[egm_map]` and every attribute it accepts.
- **[Block guide](block.md)** — the **Easy G Map** Gutenberg block and its sidebar controls.

## For developers

- **[Hooks & filters](hooks.md)** — add multiple markers in code, modify the map config, and override the container template.
- **[Troubleshooting](troubleshooting.md)** — what to check when a map doesn't appear or the key test fails.

## At a glance

| | |
|---|---|
| **Shortcode** | `[egm_map address="…"]` |
| **Block** | Easy G Map (`easy-g-maps/map`) |
| **Settings** | Settings → Easy G Maps |
| **Required APIs** | Maps JavaScript, Places, Geocoding |
| **Locate a map by** | `address`, `lat`/`lng`, or `place_id` |
| **Filters** | `easy_g_maps_markers`, `easy_g_maps_map_args` |
| **Template override** | `easy-g-maps/map.php` in your theme |
