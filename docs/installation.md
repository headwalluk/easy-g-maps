# Installation

Easy G Maps is a standard WordPress plugin with **no build step** — no npm, no Composer, no bundler. You install it like any other plugin.

## Requirements

- **WordPress** 6.3 or newer
- **PHP** 8.0 or newer
- A **Google Maps API key** with the right APIs enabled and a referrer restriction — see [Google API key](google-api-key.md). You can install and activate the plugin first, but maps won't render until a valid key is saved.

## Install from a zip

1. Download `easy-g-maps.zip` from the [GitHub Releases page](https://github.com/headwalluk/easy-g-maps/releases).
2. In WordPress admin, go to **Plugins → Add New → Upload Plugin**.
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

Re-upload the newer zip (WordPress will replace the existing copy), or replace the plugin folder. Settings are stored as a WordPress option and are preserved across updates.

## Uninstalling

Deactivating and deleting the plugin removes its files. The single stored option (`egm_api_key`) is the only data it writes; it creates no database tables and schedules no cron jobs.
