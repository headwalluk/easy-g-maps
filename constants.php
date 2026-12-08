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
 * Map attributes the block has no attribute for; a map using one must be a shortcode.
 */
const BLOCK_UNSUPPORTED_ATTRIBUTES = array( 'width', 'marker_color' );

/**
 * Accepted forms of the map_name, place_id, height, width and marker_color attributes, written by the abilities.
 */
const IDENTIFIER_PATTERN   = '^[A-Za-z0-9_-]+$';
const DIMENSION_PATTERN    = '^[0-9]+(\\.[0-9]+)?(px|%|em|rem|vh|vw|vmin|vmax|svh|lvh|dvh)?$';
const MARKER_COLOR_PATTERN = '^(#[0-9a-fA-F]{3,8}|[a-zA-Z]+)$';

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
 * Abilities API: category, ability names, capability and per-call bounds.
 *
 * Ability names and their input and output fields are public contracts; see
 * docs/developers/abilities.md.
 */
const ABILITY_CATEGORY             = 'easy-g-maps';
const ABILITY_GET_CONFIGURATION    = 'easy-g-maps/get-configuration';
const ABILITY_FIND_MAPS            = 'easy-g-maps/find-maps';
const ABILITY_LIST_MAPS            = 'easy-g-maps/list-maps';
const ABILITY_BUILD_MAP_MARKUP     = 'easy-g-maps/build-map-markup';
const ABILITY_ADD_MAP              = 'easy-g-maps/add-map';
const ABILITY_UPDATE_MAP           = 'easy-g-maps/update-map';
const ABILITY_REMOVE_MAP           = 'easy-g-maps/remove-map';
const ABILITIES_DEFAULT_CAPABILITY = 'edit_posts';
const ABILITIES_FIND_LIMIT_DEFAULT = 50;
const ABILITIES_FIND_LIMIT_MAX     = 200;
const ABILITIES_FIND_SCAN_MAX      = 1000;
const ABILITIES_TEXT_MAX_LENGTH    = 500;

/**
 * Post types with an editor and an admin screen whose content is never a page body.
 */
const MAP_EXCLUDED_POST_TYPES = array( 'revision', 'wp_navigation' );

/**
 * Map formats in post content, as the abilities name them.
 */
const MAP_FORMAT_BLOCK     = 'block';
const MAP_FORMAT_SHORTCODE = 'shortcode';
const MAP_FORMAT_AUTO      = 'auto';

/**
 * Script and style handles. Public contracts once released.
 */
const HANDLE_ADMIN  = 'easy-g-maps-admin';
const HANDLE_BLOCK  = 'easy-g-maps-block';
const HANDLE_PUBLIC = 'easy-g-maps';
const HANDLE_GOOGLE = 'easy-g-maps-google';
