# Hooks and filters

Easy G Maps exposes four PHP filters and a theme-overridable template. The shortcode and the block both funnel through one renderer, so anything you change here applies to both.

## `easy_g_maps_markers`

Add or modify the markers on a map. This is how you turn a single-marker map into a **multi-marker** map from code.

```php
apply_filters( 'easy_g_maps_markers', array $markers, string $map_name, array $atts )
```

| Parameter | Description |
|-----------|-------------|
| `$markers` | The markers array. The shortcode/block start it with **one** marker (or zero, if `marker="no"`). Return the modified array. |
| `$map_name` | The map's name — either what you passed as `map_name`, or an auto-generated `egm-map-N`. Use it to target a specific map. |
| `$atts` | The normalised attributes for the map being rendered. |

### Marker shape

Each marker is an associative array. Provide a location (`lat`+`lng`, `address`, or `placeId`) and, optionally, info-window content:

```php
array(
    'lat'     => 51.5034,            // float — with 'lng'
    'lng'     => -0.1276,            // float
    'address' => '10 Downing Street, London', // or geocode an address
    'placeId' => 'ChIJ…',           // or resolve a Google Place ID
    'title'   => 'Head office',     // hover tooltip + info-window heading
    'text'    => 'Open Mon–Fri',    // info-window body
    'color'   => '#cc0000',         // reserved — not drawn yet (see note)
);
```

> **Note on `color`:** it is carried through to the front end but the current release uses the default Google pin and ignores it. Honouring it needs a custom marker icon.

### Example: add markers to a named map

Give the map a `map_name`, then append markers to it:

```php
add_filter(
    'easy_g_maps_markers',
    function ( array $markers, string $map_name, array $atts ): array {
        if ( 'branches' === $map_name ) {
            $markers[] = array(
                'address' => '221B Baker Street, London',
                'title'   => 'North branch',
                'text'    => 'Open weekends',
            );
            $markers[] = array(
                'lat'   => 51.4769,
                'lng'   => -0.0005,
                'title' => 'South branch',
            );
        }
        return $markers;
    },
    10,
    3
);
```

```text
[egm_map map_name="branches" address="10 Downing Street, London"]
```

The map now shows the original Downing Street marker plus the two added in code. When a map has more than one marker, the front end automatically fits the viewport to include them all.

## `easy_g_maps_map_args`

Modify the **entire** resolved map configuration just before it's emitted into the page. Use this for map-wide options that aren't markers — zoom, centre, map type, or anything you want to inject for the front-end script.

```php
apply_filters( 'easy_g_maps_map_args', array $config, array $atts )
```

The `$config` array is what gets JSON-encoded into the map container's `data-egm-map` attribute. If the filter returns something other than an array, the plugin logs an error and uses the unfiltered config.

```php
array(
    'mapName' => 'branches',
    'options' => array(
        'zoom'      => 14,
        'mapTypeId' => 'roadmap',
        'center'    => array( 'lat' => 51.5, 'lng' => -0.12 ), // or null
    ),
    'markers' => array( /* …the post-filter markers… */ ),
    'size'    => array( 'height' => '400px', 'width' => '100%' ),
);
```

### Example: force satellite view on a specific map

```php
add_filter(
    'easy_g_maps_map_args',
    function ( array $config, array $atts ): array {
        if ( 'aerial' === $config['mapName'] ) {
            $config['options']['mapTypeId'] = 'hybrid';
            $config['options']['zoom']      = 18;
        }
        return $config;
    },
    10,
    2
);
```

## `easy_g_maps_updater_enabled`

Easy G Maps updates itself from its [GitHub Releases](https://github.com/headwalluk/easy-g-maps/releases) through the normal WordPress plugin-update screen. To stop a particular environment (e.g. staging, or a site you want pinned to its current version) from checking for or offering updates, return `false`:

```php
add_filter( 'easy_g_maps_updater_enabled', '__return_false' );
```

```php
apply_filters( 'easy_g_maps_updater_enabled', bool $enabled )
```

Defaults to `true`. This only governs the update check; it doesn't affect maps. Returning `false` also withdraws an update that was already being offered.

## `easy_g_maps_abilities_capability`

The capability a user needs to run the [abilities](abilities.md) that let AI agents edit maps. Default `edit_posts`. Whatever it returns, a write to a post also needs `edit_post` on that post.

```php
apply_filters( 'easy_g_maps_abilities_capability', string $capability )
```

A value that isn't a non-empty string is ignored, and the default applies.

### Example: editors and administrators only

```php
add_filter( 'easy_g_maps_abilities_capability', function () {
	return 'edit_others_posts';
} );
```

## Overriding the container template

The map container is rendered from `views/map.php`. To customise the markup, copy that file into your theme as:

```text
your-theme/easy-g-maps/map.php
```

The plugin looks there first (via `locate_template()`) and falls back to its own template if your theme doesn't provide one. Your copy receives one variable, `$args`, holding:

- `$args['config']` — the map configuration array (as above).
- `$args['atts']` — the normalised attributes (including `height`, `width`, `map_name`).

Keep the `class="egm-map"` element and the `data-egm-map` attribute intact — the front-end script keys off both to find, size and initialise maps.

## How the front end consumes this

The renderer emits one element per map:

```html
<div class="egm-map" data-egm-map='{"mapName":…,"options":{…},"markers":[…],"size":{…}}'></div>
```

There is no `style` attribute, so a strict Content Security Policy doesn't block it. `assets/public/maps.js` sets each container's height and width from `size` as soon as it loads; until then the stylesheet gives every map a 400px height. It then reads `data-egm-map`, resolves each marker's position (direct `lat`/`lng`, else `placeId` via Places, else `address` via the Geocoder), builds the map, and wires up info windows. A `MutationObserver` initialises any maps added to the DOM after load — which is what makes the block editor preview and AJAX-loaded content work.
