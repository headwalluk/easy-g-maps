<?php
/**
 * Plugin-scope constants.
 *
 * @package Easy_G_Maps
 */

namespace Easy_G_Maps;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Plugin name, passed into UI strings as a placeholder so it is never translated.
 */
const PLUGIN_NAME = 'Easy G Maps';

/**
 * Settings page.
 */
const SETTINGS_PAGE_SLUG = 'easy-g-maps';
const SETTINGS_GROUP     = 'egm_settings';

/**
 * Options. Every option name starts with OPTION_PREFIX, so uninstall.php can find them.
 */
const OPTION_PREFIX                   = 'egm_';
const OPTION_API_KEY                  = 'egm_api_key';
const OPTION_DELETE_DATA_ON_UNINSTALL = 'egm_delete_data_on_uninstall';
const OPTION_VERSION                  = 'egm_version';

/**
 * Setting defaults.
 */
const DEFAULT_API_KEY                  = '';
const DEFAULT_DELETE_DATA_ON_UNINSTALL = false;

/**
 * Shortcode and block.
 */
const SHORTCODE_TAG = 'egm_map';
const BLOCK_NAME    = 'easy-g-maps/map';

/**
 * Block title, a product name: never translated.
 */
const BLOCK_TITLE = 'Easy G Map';

/**
 * Map defaults and allowed values.
 */
const DEFAULT_ZOOM     = 14;
const ZOOM_MIN         = 1;
const ZOOM_MAX         = 21;
const DEFAULT_HEIGHT   = '400px';
const DEFAULT_WIDTH    = '100%';
const DEFAULT_MAP_TYPE = 'roadmap';
const MAP_TYPES        = array( 'roadmap', 'satellite', 'hybrid', 'terrain' );

/**
 * Prefix for auto-generated map names (egm-map-1, egm-map-2, ...).
 */
const AUTO_MAP_NAME_PREFIX = 'egm-map-';

/**
 * Google Maps JavaScript API loader.
 */
const GOOGLE_MAPS_API_URL   = 'https://maps.googleapis.com/maps/api/js';
const GOOGLE_MAPS_LIBRARIES = 'places';
const GOOGLE_MAPS_CALLBACK  = 'egmInitMaps';

/**
 * Address the settings page's key test geocodes and searches for.
 */
const KEY_TEST_SAMPLE_ADDRESS = 'Trafalgar Square, London, UK';

/**
 * GitHub repository, "owner/repo", whose Releases the updater checks.
 */
const UPDATER_GITHUB_REPO = 'headwalluk/easy-g-maps';

/**
 * Script and style handles. Public contracts once released.
 */
const HANDLE_ADMIN  = 'easy-g-maps-admin';
const HANDLE_BLOCK  = 'easy-g-maps-block';
const HANDLE_PUBLIC = 'easy-g-maps';
const HANDLE_GOOGLE = 'easy-g-maps-google';
