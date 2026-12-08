# Abilities API

Easy G Maps registers seven abilities with the WordPress Abilities API (WordPress 6.9+), in the `easy-g-maps` category. Each is shown in REST and marked public for the MCP Adapter. Site operators: see [AI agents](../ai-agents.md).

Ability names, input fields and output fields are public contracts. They change only with a major version, and a field is added rather than renamed.

## Calling them

Read-only abilities are called with `GET`, their input in the `input` query parameter; the rest with `POST` and a JSON body:

```
GET  /wp-json/wp-abilities/v1/abilities/easy-g-maps/list-maps/run?input[post_id]=42

POST /wp-json/wp-abilities/v1/abilities/easy-g-maps/add-map/run
{"input": {"post_id": 42, "attributes": {"address": "Trafalgar Square, London", "zoom": 15}}}
```

From PHP:

```php
$ability = wp_get_ability( 'easy-g-maps/add-map' );
$result  = $ability instanceof WP_Ability
	? $ability->execute( array( 'post_id' => 42, 'attributes' => array( 'address' => 'Leeds' ) ) )
	: null;
```

## Permission

The caller needs `edit_posts`, or the capability returned by [`easy_g_maps_abilities_capability`](hooks-and-filters.md#easy_g_maps_abilities_capability). When the input has a `post_id` for a post that exists, the caller must also be able to `edit_post` it. Refusals are `easy_g_maps_ability_forbidden`, which the Abilities API reports as `ability_invalid_permissions`.

## Map attributes

Attributes use the [shortcode's](../shortcode.md) snake_case names, whether the map is a shortcode or a block. Input attributes:

| Field | Type | Notes |
|-------|------|-------|
| `map_name` | string | Letters, digits, `-` and `_` |
| `address` | string | Geocoded in the browser |
| `lat`, `lng` | number | Given together; -90 to 90 and -180 to 180 |
| `place_id` | string | Letters, digits, `-` and `_` |
| `zoom` | integer | 1 to 21 |
| `height` | string | A number with an optional unit: `px`, `%`, `em`, `rem`, `vh`, `vw`, `vmin`, `vmax`, `svh`, `lvh`, `dvh` |
| `width` | string | As `height`. Shortcode only |
| `map_type` | string | `roadmap`, `satellite`, `hybrid` or `terrain` |
| `marker` | boolean | |
| `marker_title`, `marker_text` | string | Plain text, up to 500 characters |
| `marker_color` | string | `#rgb` to `#rrggbbaa`, or a colour name. Shortcode only, and not yet drawn |

A map needs a location: `address`, `place_id`, or both `lat` and `lng`. Text can't hold line breaks, control characters, `<` or `>`; in a shortcode it also can't hold `"`, `[` or `]`, which would end the shortcode. Leave an attribute out, or send `null`, for its default.

Problems the schema can't catch come back together as one `easy_g_maps_invalid_attributes` error (status 400), its message naming each and `data.problems` listing them. Type, range and pattern errors are caught first by the Abilities API, one at a time, as `ability_invalid_input`.

## Maps in content

The abilities read and write a post's `post_content` only (see [what an agent can't reach](../ai-agents.md#what-an-agent-cant-reach)). They find:

- **Blocks:** `<!-- wp:easy-g-maps/map {…} /-->`
- **Shortcodes:** `[egm_map …]`, anywhere in the content, including inside a Shortcode block or a paragraph. Escaped `[[egm_map]]` is skipped

Maps are numbered from 0 in document order, blocks and shortcodes together. That **index** is how `update-map` and `remove-map` find a map; list the maps again after a change, as removing one moves the maps after it up.

Edits replace only the map's own markup, so the rest of the content is saved exactly as it was. Saving goes through `wp_update_post()`, which runs the usual save filters and stores a revision.

## Map record

`list-maps`, and the write abilities' `map`, describe a map as:

| Field | Type | Meaning |
|-------|------|---------|
| `index` | integer | Position among the post's maps |
| `format` | string | `block` or `shortcode` |
| `map_name` | string or null | The `map_name` attribute, if set |
| `attributes` | object | The attributes set in the markup. Unreadable values (a non-numeric `zoom`) are left out; the renderer uses the default for them |
| `markup` | string | The map's markup as it stands in the content |

## `easy-g-maps/get-configuration`

**Input:** none. **Annotations:** read-only.

**Output:** `plugin_version`; `has_api_key` (without a key, maps render as empty boxes); `settings_url`; `shortcode_tag`; `block_name`; `defaults` (`zoom`, `height`, `width`, `map_type`, `marker`); `zoom_min`; `zoom_max`; `map_types`; `block_unsupported_attributes` (`width`, `marker_color`); `post_types` (post types with a content editor and an admin screen, which maps can be placed in; navigation menus are left out).

## `easy-g-maps/find-maps`

**Input:** `post_type` (optional, one of the configuration's `post_types`), `limit` (1 to 200, default 50), `offset` (default 0). **Annotations:** read-only.

**Output:** `total` (before paging), `offset`, and `posts`, ordered by ID, each with `post_id`, `title`, `post_type`, `status`, `link` and `map_count`. Only posts the caller can edit are listed. Trashed posts and revisions are left out. If more than 1,000 posts hold maps, the result is an `easy_g_maps_too_many_posts` error; narrow it with `post_type`.

## `easy-g-maps/list-maps`

**Input:** `post_id` (required). **Annotations:** read-only.

**Output:** `post_id`, `title`, `post_type`, `status`, `uses_blocks` (false for classic-editor content) and `maps`, a list of map records.

Errors: `easy_g_maps_post_not_found` (404), `easy_g_maps_unsupported_post_type` (400; a post type with no content editor), `easy_g_maps_post_trashed` (400). The write abilities return the same.

## `easy-g-maps/build-map-markup`

**Input:** `attributes` (required), `format` (`shortcode`, the default, or `block`). **Annotations:** read-only.

**Output:** `format` and `markup`. Nothing is saved. For a page builder's shortcode widget, a text widget or a template.

## `easy-g-maps/add-map`

**Input:**

| Field | Type | Meaning |
|-------|------|---------|
| `post_id` | integer | Required |
| `attributes` | object | Required |
| `format` | string | `auto` (default), `block` or `shortcode`. `auto` picks a block in block content, and in empty content of a post type the block editor can open; otherwise a shortcode |
| `position` | string | `end` (default) or `start` |
| `dry_run` | boolean | Default false |

A shortcode added to block content goes in its own Shortcode block. New markup is separated from the content around it by a blank line.

**Annotations:** not read-only, not destructive, not idempotent.

## `easy-g-maps/update-map`

**Input:**

| Field | Type | Meaning |
|-------|------|---------|
| `post_id` | integer | Required |
| `index` | integer | Required |
| `attributes` | object | Merged into the map's attributes; `null` removes one |
| `replace_attributes` | boolean | Default false. When true, `attributes` replaces the map's attributes instead |
| `format` | string | `block` or `shortcode`, to convert the map |
| `dry_run` | boolean | Default false |

A block converted to a shortcode goes in its own Shortcode block. A shortcode converts to a block only when it is alone in a Shortcode block (the block goes with it) or on its own line in classic content; otherwise the result is `easy_g_maps_cannot_convert`. A map with `width` or `marker_color` can't become a block until they are removed, which can be done in the same call.

**Annotations:** not read-only, not destructive, idempotent.

## `easy-g-maps/remove-map`

**Input:** `post_id` (required), `index` (required), `dry_run` (default false).

A shortcode alone in a Shortcode block is removed with the block. A map on lines of its own takes its surrounding blank lines with it, leaving one between the content either side.

**Annotations:** not read-only, destructive, not idempotent.

## Write result

`add-map`, `update-map` and `remove-map` return:

| Field | Type | Meaning |
|-------|------|---------|
| `post_id` | integer | |
| `is_dry_run` | boolean | |
| `is_changed` | boolean | Whether the content changed. When false, nothing was saved |
| `index` | integer or null | The added or changed map's index; null for `remove-map` |
| `map` | map record or null | Read back from the saved content, so it shows anything the save filters changed |
| `map_count` | integer | Maps in the post afterwards |
| `revision_id` | integer or null | The newest revision after saving; null on a dry run, when nothing changed, or when revisions are off |

An `index` beyond the post's maps is `easy_g_maps_map_not_found` (404), with the number of maps in the message. A failed save is `easy_g_maps_save_failed` (500), and the reason is written to the PHP error log.
