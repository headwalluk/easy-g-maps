<?php
/**
 * Plugin settings.
 *
 * @package Easy_G_Maps
 */

namespace Easy_G_Maps;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Plugin settings: typed, validated reads, plus the settings page.
 */
class Settings {

	/**
	 * Validated settings for this request, keyed by option name; null until loaded.
	 *
	 * @var ?array<string,mixed>
	 */
	private ?array $values = null;

	/**
	 * Validation rules, keyed by option name; null until first built.
	 *
	 * @var ?array<string,array{type: string, validate: callable, sanitize: ?string}>
	 */
	private ?array $rules = null;

	/**
	 * Invalid-value messages already logged this request, as keys; survives flush_cache().
	 *
	 * @var array<string,true>
	 */
	private array $logged_errors = array();

	/**
	 * Get a string setting.
	 *
	 * @param string $key Option name, an OPTION_* constant.
	 * @return string
	 * @throws \LogicException When $key is not a string setting.
	 */
	public function get_string( string $key ): string {
		$value = $this->get_value( $key );

		if ( ! is_string( $value ) ) {
			throw new \LogicException( sprintf( 'Easy G Maps: %s is not a string setting.', esc_html( $key ) ) );
		}

		return $value;
	}

	/**
	 * Get a boolean setting.
	 *
	 * @param string $key Option name, an OPTION_* constant.
	 * @return bool
	 * @throws \LogicException When $key is not a boolean setting.
	 */
	public function get_bool( string $key ): bool {
		$value = $this->get_value( $key );

		if ( ! is_bool( $value ) ) {
			throw new \LogicException( sprintf( 'Easy G Maps: %s is not a boolean setting.', esc_html( $key ) ) );
		}

		return $value;
	}

	/**
	 * Whether a Google Maps API key has been saved.
	 *
	 * @return bool
	 */
	public function has_api_key(): bool {
		return '' !== $this->get_string( OPTION_API_KEY );
	}

	/**
	 * Drop the loaded settings when one of them is added, updated or deleted.
	 *
	 * @param mixed $option_name Name of the option that changed.
	 */
	public function flush_cache( mixed $option_name ): void {
		if ( is_string( $option_name ) && array_key_exists( $option_name, $this->get_rules() ) ) {
			$this->values = null;
		}
	}

	/**
	 * Get one validated setting, loading them all on first use.
	 *
	 * @param string $key Option name.
	 * @return mixed
	 * @throws \LogicException When $key is not a setting.
	 */
	private function get_value( string $key ): mixed {
		$values = $this->load();

		if ( ! array_key_exists( $key, $values ) ) {
			throw new \LogicException( sprintf( 'Easy G Maps: %s is not a setting.', esc_html( $key ) ) );
		}

		return $values[ $key ];
	}

	/**
	 * Read and validate every setting, logging each stored value that fails validation.
	 *
	 * A missing option or a blank string takes the default silently; an invalid
	 * stored value takes the default and is logged.
	 *
	 * @return array<string,mixed>
	 */
	private function load(): array {
		if ( null === $this->values ) {
			$defaults = get_default_settings();
			$values   = array();

			foreach ( $this->get_rules() as $key => $rule ) {
				// A null default marks a missing option: get_option() never returns null for a stored one.
				$stored = get_option( $key, null );
				$value  = $defaults[ $key ];

				if ( null !== $stored ) {
					$validated = ( $rule['validate'] )( $stored );

					if ( null === $validated ) {
						$this->log_error_once(
							sprintf(
								'%s: stored value %s is not valid; using the default %s.',
								$key,
								wp_json_encode( $stored ),
								wp_json_encode( $value )
							)
						);
					} elseif ( '' === $validated ) {
						// Blank text setting: the default applies.
					} else {
						$value = $validated;
					}
				}

				$values[ $key ] = $value;
			}

			$this->values = $values;
		}

		return $this->values;
	}

	/**
	 * Get the validation rules for every setting, keyed by option name.
	 *
	 * 'validate' returns the cleaned value, or null when the value is not valid.
	 * 'sanitize' names the method register_setting() calls on save; null for a
	 * setting with no field on the settings page, which must not be registered,
	 * because saving the page writes null to every registered option it lacks.
	 *
	 * @return array<string,array{type: string, validate: callable, sanitize: ?string}>
	 */
	private function get_rules(): array {
		if ( null === $this->rules ) {
			$this->rules = array(
				OPTION_API_KEY                  => array(
					'type'     => 'string',
					'validate' => fn( mixed $value ): ?string => $this->validate_text( $value ),
					'sanitize' => 'sanitize_text',
				),
				OPTION_DELETE_DATA_ON_UNINSTALL => array(
					'type'     => 'boolean',
					'validate' => fn( mixed $value ): ?bool => $this->validate_boolean( $value ),
					'sanitize' => 'sanitize_checkbox',
				),
			);
		}

		return $this->rules;
	}

	/**
	 * Validate a boolean; '1', 'yes', 'on', 'true' and their opposites are accepted.
	 *
	 * @param mixed $value Value to check.
	 * @return ?bool The boolean, or null if the value is not recognisably one.
	 */
	private function validate_boolean( mixed $value ): ?bool {
		return filter_var( $value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE );
	}

	/**
	 * Validate a single line of text.
	 *
	 * @param mixed $value Value to check.
	 * @return ?string The sanitised text, possibly '', or null if it is not a string.
	 */
	private function validate_text( mixed $value ): ?string {
		return is_string( $value ) ? sanitize_text_field( $value ) : null;
	}

	/**
	 * Log a settings problem unless the same message was already logged this request.
	 *
	 * @param string $message Message to log.
	 */
	private function log_error_once( string $message ): void {
		if ( ! array_key_exists( $message, $this->logged_errors ) ) {
			$this->logged_errors[ $message ] = true;
			log_error( 'Settings: ' . $message );
		}
	}

	/**
	 * Add the settings page under the Settings menu.
	 */
	public function add_settings_page(): void {
		add_options_page(
			/* translators: %s is the plugin name, Easy G Maps */
			sprintf( __( '%s Settings', 'easy-g-maps' ), PLUGIN_NAME ),
			PLUGIN_NAME,
			'manage_options',
			SETTINGS_PAGE_SLUG,
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register every setting that has a field on the settings page.
	 */
	public function register_settings(): void {
		$defaults = get_default_settings();

		foreach ( $this->get_rules() as $key => $rule ) {
			if ( null === $rule['sanitize'] ) {
				continue;
			}

			register_setting(
				SETTINGS_GROUP,
				$key,
				array(
					'type'              => $rule['type'],
					'sanitize_callback' => array( $this, $rule['sanitize'] ),
					'default'           => $defaults[ $key ],
				)
			);
		}
	}

	/**
	 * Sanitize a single-line text setting; a non-string saves as blank.
	 *
	 * @param mixed $value Input value.
	 * @return string
	 */
	public function sanitize_text( mixed $value ): string {
		return $this->validate_text( $value ) ?? '';
	}

	/**
	 * Sanitize a checkbox setting; an unticked box is absent from the form, so saves as false.
	 *
	 * @param mixed $value Input value.
	 * @return bool
	 */
	public function sanitize_checkbox( mixed $value ): bool {
		return $this->validate_boolean( $value ) ?? false;
	}

	/**
	 * Render the settings page.
	 */
	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$api_key                  = $this->get_string( OPTION_API_KEY );
		$delete_data_on_uninstall = $this->get_bool( OPTION_DELETE_DATA_ON_UNINSTALL );

		require EGM_PATH . 'views/settings-page.php';
	}
}
