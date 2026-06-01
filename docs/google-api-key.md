# Setting up and securing your Google API key

Easy G Maps draws maps using Google's Maps JavaScript API, which requires an **API key**. This guide walks through creating that key, enabling the right APIs, and — importantly — **restricting it so it can't be abused**.

> **The key is not a secret.** Because maps are drawn in the visitor's browser, the key is included in the page and is visible to anyone who views the source. That is expected and unavoidable for client-side Google Maps. What protects you is the **HTTP referrer restriction**, which tells Google to reject requests that don't come from your site. Set that up and a copied key is useless to anyone else.

## 1. Create a key

1. Open the [Google Cloud Console → Credentials](https://console.cloud.google.com/google/maps-apis/credentials) page.
2. Create a project (or select an existing one). Google Maps requires a project with **billing enabled** — there is a generous free monthly allowance, but a billing account must be attached.
3. Click **Create credentials → API key**. Copy the key it generates.

## 2. Enable the required APIs

Easy G Maps uses three Google APIs. Enable all three for the project that owns your key:

| API | Why it's needed |
|-----|-----------------|
| **Maps JavaScript API** | Draws the map itself. Always required. |
| **Geocoding API** | Turns a human `address` into coordinates. |
| **Places API** | Resolves a Google `place_id` into a location. |

If you only ever use explicit `lat`/`lng` coordinates you could omit Geocoding and Places — but enabling all three keeps every locate-by method working and lets the **Test key** button pass cleanly. Enable them from **APIs & Services → Library** in the Cloud Console.

## 3. Restrict the key (do not skip this)

1. In the Cloud Console, open your key's settings.
2. Under **Application restrictions**, choose **HTTP referrers (web sites)**.
3. Add referrer patterns for your site. Cover both the bare domain and subdomains, with and without a path:

   ```text
   example.com/*
   *.example.com/*
   ```

   Replace `example.com` with the real domain. Include staging domains too if you preview maps there.
4. *(Optional but recommended)* Under **API restrictions**, restrict the key to just the three APIs above, so a leaked key can't be used against other Google services.
5. Save. Referrer changes can take a few minutes to propagate.

## 4. Save and test in WordPress

1. Go to **Settings → Easy G Maps**.
2. Paste the key and **Save changes**.
3. Click **Test key**.

### Why the test runs in your browser

A referrer-restricted key **cannot be validated from the server** — a server request carries no whitelisted referrer, so Google would reject it as `REQUEST_DENIED` even for a perfectly good key. So the **Test key** button loads Google Maps *in your browser* (where the referrer is your own admin domain), then probes each API and reports the result. This is by design.

The test reports each API separately, so you'll see exactly which one is misconfigured:

- **All green** — you're ready to place maps.
- **`RefererNotAllowedMapError` / authentication failure** — the key, or its referrer restriction, doesn't allow your current domain. Re-check step 3. Remember restrictions can take a few minutes to apply.
- **Maps green but Places or Geocoding red** — that specific API isn't enabled on the project (step 2), or isn't included in your API restrictions (step 3.4).

See [Troubleshooting](troubleshooting.md) for more on the common failure cases.

## Billing and quota notes

- Geocoding (`address`) and Places (`place_id`) lookups each cost a small amount of quota **per map load**. Maps placed with explicit `lat`/`lng` skip those lookups entirely — use coordinates for high-traffic pages if quota is a concern.
- The plugin only loads Google Maps on pages that actually contain a map, so non-map pages cost nothing.
