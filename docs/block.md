# The Easy G Map block

If you build pages in the block editor (Gutenberg), use the **Easy G Map** block instead of the shortcode. It renders through the same engine, so the front-end result is identical — but you get sidebar controls and a **live preview** while editing.

## Inserting the block

1. Edit a post or page in the block editor.
2. Click the **+** inserter and search for **Easy G Map** (it lives in the **Embed** category; its icon is a location pin).
3. With the block selected, open the **Settings sidebar** (the gear icon) to configure it.

## Sidebar controls

The controls are grouped into three panels.

### Location

Set **one** of the following to tell the block where to centre:

- **Address** — a street address or place name, geocoded in the browser.
- **Latitude** / **Longitude** — explicit coordinates (most efficient; no lookup).
- **Google Place ID** — a Google Place ID, resolved via the Places API.

### Map

- **Zoom** — slider from 1 (world) to 21 (building); default 14.
- **Map type** — Road map, Satellite, Hybrid, or Terrain.
- **Height** — e.g. `400px` or `60vh`. Default `400px`.
- **Map name** — optional; used by PHP filters to [add more markers in code](developers/hooks-and-filters.md).

### Marker

- **Show marker** — toggle the pin on or off.
- **Marker title** — tooltip on hover and the info-window heading.
- **Marker text** — info-window body text shown when the pin is clicked.

## Live preview

- **No API key saved** — the block shows a notice prompting you to add your key in **Settings → Easy G Maps**. Save a key, then reload the editor.
- **No location set** — the block prompts you to enter an address, coordinates, or a Place ID.
- **Key + location present** — the block renders a live preview using the real map renderer.

> **Known issue:** in current versions of the block editor the preview may not draw the map. The settings still save, and the map shows correctly on the published page. A fix is planned for a later release.

## Differences from the shortcode

The block intentionally exposes a slightly smaller option set than the [shortcode](shortcode.md):

| | Shortcode | Block |
|---|:---:|:---:|
| `width` | ✅ | ❌ — block maps are always full width (`100%`) |
| `marker_color` | ✅ (reserved/filter-only) | ❌ |

If you need a fixed pixel width, use the `[egm_map]` shortcode (you can drop it into a Shortcode block). Everything else — location modes, zoom, map type, height, marker title/text, and the `map_name` for marker filters — is available in both.
