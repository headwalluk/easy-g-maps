# Easy G Maps — Documentation

Everything you need to install, configure, and extend Easy G Maps.

These guides are for **site owners** placing maps on their pages and for **developers** integrating with or extending the plugin.

## Getting started

1. **[Getting started](getting-started.md)** — requirements, installing, updating and uninstalling.
2. **[Google API key](google-api-key.md)** — create, enable, and *secure* the key the plugin needs. **Do this before placing a map.**

## Placing a map

- **[Shortcode reference](shortcode.md)** — `[egm_map]` and every attribute it accepts.
- **[Block guide](block.md)** — the **Easy G Map** Gutenberg block and its sidebar controls.

## When something goes wrong

- **[Troubleshooting](troubleshooting.md)** — what to check when a map doesn't appear or the key test fails.

## For developers

- **[Hooks and filters](developers/hooks-and-filters.md)** — add multiple markers in code, modify the map config, switch off updates, and override the container template.
- **[Changelog](../CHANGELOG.md)** — every release, with breaking changes stated at the top of their entry.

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
