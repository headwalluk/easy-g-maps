# Getting started

Easy G Maps is a standard WordPress plugin. You install it like any other plugin.

## Requirements

- **WordPress** 6.9 or newer
- **PHP** 8.2 or newer
- A **Google Maps API key** with the right APIs enabled and a referrer restriction — see [Google API key](google-api-key.md). You can install and activate the plugin first, but maps won't render until a valid key is saved.

## Install from a zip

1. Download `easy-g-maps.zip` from the [GitHub Releases page](https://github.com/headwalluk/easy-g-maps/releases).
2. In WordPress admin, go to **Plugins → Add New Plugin → Upload Plugin**.
3. Choose the zip, click **Install Now**, then **Activate**.

## Install manually (FTP / SSH)

1. Unzip the plugin.
2. Upload the `easy-g-maps` folder to `wp-content/plugins/`.
3. Go to **Plugins** in WordPress admin and **Activate** Easy G Maps.

## After activating

1. Go to **Settings → Easy G Maps**.
2. Paste your Google Maps API key and **Save changes**.
3. Click **Test key** — all three APIs (Maps JavaScript, Places, Geocoding) should report green. If not, see [Google API key](google-api-key.md) and [Troubleshooting](troubleshooting.md).
4. Place your first map with the [shortcode](shortcode.md) or the [block](block.md).

## Updating

New versions are offered on the normal **Dashboard → Updates** and **Plugins** screens, fetched from the plugin's [GitHub Releases](https://github.com/headwalluk/easy-g-maps/releases). Each update tells WordPress which PHP and WordPress versions it needs, and WordPress won't auto-update a site that falls short. You can also re-upload a newer zip by hand. Settings are kept across updates.

To check for updates, the site asks GitHub's API for the latest release. GitHub sees the server's IP address and nothing else: the request identifies itself only as `WordPress`, not by your site's URL. To turn update checks off on a site, see [`easy_g_maps_updater_enabled`](developers/hooks-and-filters.md#easy_g_maps_updater_enabled).

## Uninstalling

Deactivating the plugin deletes nothing. Deleting it from the **Plugins** screen removes its files and its cached update check.

Its settings (the API key and the uninstall choice) are kept, so reinstalling picks up where you left off, unless **Delete all plugin data when uninstalled** is ticked in **Settings → Easy G Maps**. The plugin creates no database tables and schedules no cron jobs.
