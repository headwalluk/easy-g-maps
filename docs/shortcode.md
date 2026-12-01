# Shortcode reference: `[egm_map]`

The `[egm_map]` shortcode drops a map into any content that accepts shortcodes — the classic editor, a Shortcode block, an Elementor Shortcode widget, a GeneratePress element, theme template tags via `do_shortcode()`, and so on.

A map needs a **location** and that's it; everything else has a sensible default.

## Quick examples

```text
[egm_map address="Trafalgar Square, London"]
[egm_map address="Eiffel Tower, Paris" zoom="16" marker_title="The Eiffel Tower"]
[egm_map lat="51.5034" lng="-0.1276" zoom="15" height="500"]
[egm_map place_id="ChIJ68f-Lil2dkgR-vsB4PII8oA"]
[egm_map lat="40.6892" lng="-74.0445" map_type="hybrid" marker="no"]
```

## Locating the map

Provide **one** of these. If you give more than one, all are attached to the marker, but coordinates take precedence for centring.

| Attribute | Description |
|-----------|-------------|
| `address` | A human-readable address, geocoded in the browser via the Geocoding API. |
| `lat` + `lng` | Explicit coordinates. The most efficient option — no API lookup, and it sets the map centre directly. |
| `place_id` | A Google [Place ID](https://developers.google.com/maps/documentation/places/web-service/place-id), resolved via the Places API. |

## All attributes

| Attribute | Default | Description |
|-----------|---------|-------------|
| `address` | *(empty)* | Address to geocode. See "Locating the map". |
| `lat` | *(empty)* | Latitude. Use with `lng`. |
| `lng` | *(empty)* | Longitude. Use with `lat`. |
| `place_id` | *(empty)* | Google Place ID. |
| `zoom` | `14` | Initial zoom level (roughly 1 = whole world, 20 = building). |
| `height` | `400px` | Container height. A bare number is treated as pixels (`height="500"` → `500px`); CSS units like `60vh` are kept as-is. |
| `width` | `100%` | Container width. Same bare-number / CSS-unit rule as `height`. |
| `map_type` | `roadmap` | One of `roadmap`, `satellite`, `hybrid`, `terrain`. An unrecognised value falls back to `roadmap`. |
| `marker` | `yes` | Whether to drop a pin at the location. Accepts truthy/falsy values (`yes`/`no`, `true`/`false`, `1`/`0`). Set `no` for an unmarked map centred on the location. |
| `marker_title` | *(empty)* | Tooltip shown on marker hover, and the heading of the info window. |
| `marker_text` | *(empty)* | Body text shown in the info window when the marker is clicked. |
| `marker_color` | *(empty)* | **Reserved.** Collected and exposed to the `easy_g_maps_markers` filter, but **not yet drawn** — the default Google pin is always used. See [hooks and filters](developers/hooks-and-filters.md). |
| `map_name` | auto (`egm-map-N`) | A name used to target this map from the `easy_g_maps_markers` filter. Auto-generated if you don't set one. Set it explicitly when you want to [add markers in code](developers/hooks-and-filters.md). |

## Multiple maps on one page

You can place as many `[egm_map]` shortcodes on a page as you like. Each becomes an independent map. If you intend to target a specific map with the marker filter, give it a unique `map_name`.

## Adding more than one marker

The shortcode places a **single** marker. To show several markers on one map, give the map a `map_name` and add markers in PHP with the `easy_g_maps_markers` filter — see **[Hooks and filters](developers/hooks-and-filters.md)**.

## Block equivalent

Prefer a visual editor? The **Easy G Map** block exposes the same options (minus `width` and `marker_color`) in the sidebar — see the **[Block guide](block.md)**.
