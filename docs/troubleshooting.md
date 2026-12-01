# Troubleshooting

Most problems come down to the API key or its restrictions. Work through these from the top.

## The map area is blank / empty

1. **Is a key saved?** Go to **Settings → Easy G Maps**. With no key, the plugin skips loading Google Maps entirely, so the container stays empty. Paste a key and save.
2. **Run Test key.** It tells you exactly which API is failing — see below.
3. **Open your browser's developer console** on the page with the map and look for errors from Google (they're prefixed `Google Maps JavaScript API`). The message usually names the cause precisely.

## "Test key" reports a failure

The test loads Google Maps in your browser and probes each API separately, so the colour of each line tells you where to look.

### `RefererNotAllowedMapError` / authentication failure (`gm_authFailure`)

The key, or its referrer restriction, doesn't permit your current domain.

- Re-check the **HTTP referrer** patterns on the key in the [Cloud Console](https://console.cloud.google.com/google/maps-apis/credentials). Cover the bare domain *and* subdomains, with a trailing `/*` — e.g. `example.com/*` and `*.example.com/*`. See [Google API key](google-api-key.md#3-restrict-the-key-do-not-skip-this).
- Restriction changes can take **a few minutes** to propagate — wait and retest.
- Make sure you're testing on the same domain the restriction allows (a staging URL needs its own entry).

### Maps green, but Places or Geocoding red

That specific API isn't available to your key.

- Enable it under **APIs & Services → Library**: **Places API** and/or **Geocoding API**.
- If you added an **API restriction** to the key, make sure all three APIs are included in the allow-list.

### `ApiNotActivatedMapError`

The **Maps JavaScript API** itself isn't enabled on the project, or **billing isn't enabled**. Google Maps requires a billing account on the project even within the free tier.

## A map worked, then stopped — `BillingNotEnabledMapError` / quota errors

- Confirm billing is still active on the Google Cloud project.
- If you geocode addresses or resolve Place IDs on high-traffic pages, you may be hitting quota. Each `address` or `place_id` map costs a lookup **per load**; maps placed with explicit `lat`/`lng` don't. Switch busy maps to coordinates, or raise your quota in the Cloud Console.

## The map box says "This map could not be displayed."

The map's settings reached the browser damaged, so the script couldn't read them. This usually means something (a theme override of `easy-g-maps/map.php`, an optimisation plugin, or custom code) has altered the `data-egm-map` attribute. Check the browser console for an `Easy G Maps` error.

## The block preview doesn't draw the map

This is a known issue in current versions of the block editor; the published page is unaffected. See the [block guide](block.md#live-preview).

## The block preview says "Add your Google Maps API key…"

The editor only knows about your key at page load. Save the key in **Settings → Easy G Maps**, then **reload the editor**. If a location is set and the key is valid, the preview renders live.

## The map appears in the editor but not on the front end (or vice versa)

The shortcode and block share one renderer, so the output is identical — a difference almost always means caching:

- Clear any page/full-page cache and your CDN for that URL.
- Hard-refresh the browser (the Google script and `maps.js` may be cached).

## Multiple maps, but only the first works

Each map needs to be a separate `.egm-map` container — that happens automatically for separate shortcodes/blocks. If you're injecting maps via custom code or AJAX, the plugin's `MutationObserver` should pick them up; make sure each container has a valid `data-egm-map` JSON payload and the `egm-map` class.

## Markers added via the filter don't show

- Confirm the `map_name` in your filter matches the map's name exactly (set `map_name` on the shortcode/block, or it's auto-named `egm-map-N`).
- Each added marker needs a resolvable location: `lat`+`lng`, `address`, or `placeId`. See [Hooks and filters](developers/hooks-and-filters.md).

## Still stuck?

Open an issue at [github.com/headwalluk/easy-g-maps](https://github.com/headwalluk/easy-g-maps/issues) with the failing **Test key** output and any console errors.
