<?php
/**
 * Settings page.
 *
 * @package Easy_G_Maps
 *
 * @var string $api_key                  Saved Google Maps API key.
 * @var bool   $delete_data_on_uninstall Whether uninstalling deletes the plugin's settings.
 */

namespace Easy_G_Maps;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

echo '<div class="wrap egm-settings">';
printf( '<h1>%s</h1>', esc_html( get_admin_page_title() ) );

printf(
	'<p>%s</p>',
	esc_html__( 'Add your Google Maps API key below, then drop a map into any content with the [egm_map] shortcode or the Easy G Map block.', 'easy-g-maps' )
);

// Settings form.
echo '<form method="post" action="options.php">';
settings_fields( SETTINGS_GROUP );

echo '<table class="form-table" role="presentation"><tbody>';

printf(
	'<tr><th scope="row"><label for="%1$s">%2$s</label></th><td><input type="text" name="%1$s" id="%1$s" value="%3$s" class="regular-text egm-api-key" autocomplete="off" spellcheck="false" /><p class="description">%4$s</p></td></tr>',
	esc_attr( OPTION_API_KEY ),
	esc_html__( 'Google Maps API key', 'easy-g-maps' ),
	esc_attr( $api_key ),
	esc_html__( 'Restrict this key by HTTP referrer in Google Cloud Console. The key is sent to the browser whenever a map loads, so it is not a secret: the referrer restriction is what protects it.', 'easy-g-maps' )
);

printf(
	'<tr><th scope="row"><label for="%1$s">%2$s</label></th><td><label><input type="checkbox" name="%1$s" id="%1$s" value="1" %3$s /> %4$s</label><p class="description">%5$s</p></td></tr>',
	esc_attr( OPTION_DELETE_DATA_ON_UNINSTALL ),
	esc_html_x( 'Uninstall', 'settings field label; removing the plugin', 'easy-g-maps' ),
	checked( $delete_data_on_uninstall, true, false ),
	esc_html__( 'Delete all plugin data when uninstalled', 'easy-g-maps' ),
	esc_html__( 'When ticked, deleting the plugin from the Plugins screen also deletes its settings, including the API key. Deactivating never deletes anything.', 'easy-g-maps' )
);

echo '</tbody></table>';

submit_button( __( 'Save changes', 'easy-g-maps' ) );
echo '</form>';

// API key test, run in the browser by assets/admin/admin.js.
printf( '<h2>%s</h2>', esc_html__( 'Test your key', 'easy-g-maps' ) );

printf(
	'<p>%s</p>',
	esc_html__( 'This loads Google Maps in your browser using the key above and checks the Maps JavaScript, Geocoding, and Places APIs. Because the key is referrer-restricted, it can only be tested from the browser, not from the server.', 'easy-g-maps' )
);

printf(
	'<button type="button" class="button button-secondary egm-test-key">%s</button>',
	esc_html_x( 'Test key', 'button label; checks the API key', 'easy-g-maps' )
);
echo '<span class="spinner egm-spinner"></span>';
echo '<div id="egm-test-result" class="egm-test-result" aria-live="polite"></div>';

// Help.
printf( '<h2>%s</h2>', esc_html__( 'Setting up your key', 'easy-g-maps' ) );

echo '<ol class="egm-help">';
printf(
	'<li>%s</li>',
	esc_html__( 'In Google Cloud Console, create (or open) a project and generate an API key.', 'easy-g-maps' )
);
printf(
	'<li>%s</li>',
	esc_html__( 'Enable these APIs for the project: Maps JavaScript API, Places API, and Geocoding API.', 'easy-g-maps' )
);
printf(
	'<li>%s</li>',
	esc_html__( 'Under the key\'s Application restrictions, choose "HTTP referrers" and add your site domain (for example: *.example.com/*).', 'easy-g-maps' )
);
printf(
	'<li>%s</li>',
	esc_html__( 'Paste the key above, save, then use the Test key button to confirm each API responds.', 'easy-g-maps' )
);
echo '</ol>';

printf(
	'<p><a href="%1$s" target="_blank" rel="noopener">%2$s</a></p>',
	esc_url( 'https://console.cloud.google.com/google/maps-apis/credentials' ),
	esc_html__( 'Open Google Cloud Console credentials', 'easy-g-maps' )
);

echo '</div>';
