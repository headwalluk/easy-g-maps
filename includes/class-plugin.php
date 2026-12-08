<?php
/**
 * Plugin orchestrator.
 *
 * @package Easy_G_Maps
 */

namespace Easy_G_Maps;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Main plugin class: wires every hook and owns the shared instances.
 */
class Plugin {

	/**
	 * Single instance of the class.
	 *
	 * @var ?Plugin
	 */
	private static ?Plugin $instance = null;

	/**
	 * Settings; created on first use by get_settings().
	 *
	 * @var ?Settings
	 */
	private ?Settings $settings = null;

	/**
	 * Admin asset loading; created on first use.
	 *
	 * @var ?Admin_Hooks
	 */
	private ?Admin_Hooks $admin_hooks = null;

	/**
	 * Map renderer; created on first use.
	 *
	 * @var ?Renderer
	 */
	private ?Renderer $renderer = null;

	/**
	 * Front-end asset loading; created on first use.
	 *
	 * @var ?Frontend
	 */
	private ?Frontend $frontend = null;

	/**
	 * Shortcode handler; created on first use.
	 *
	 * @var ?Shortcode
	 */
	private ?Shortcode $shortcode = null;

	/**
	 * Block handler; created on first use.
	 *
	 * @var ?Block
	 */
	private ?Block $block = null;

	/**
	 * Map markup in post content; created on first use.
	 *
	 * @var ?Map_Markup
	 */
	private ?Map_Markup $map_markup = null;

	/**
	 * Abilities API registration and callbacks; created on first use.
	 *
	 * @var ?Abilities
	 */
	private ?Abilities $abilities = null;

	/**
	 * Get the single instance of the class.
	 *
	 * @return Plugin
	 */
	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Register every WordPress hook the plugin uses.
	 */
	public function run(): void {
		$settings    = $this->get_settings();
		$admin_hooks = $this->get_admin_hooks();

		// Settings: reload validated values after any write, and the settings page.
		add_action( 'added_option', array( $settings, 'flush_cache' ) );
		add_action( 'updated_option', array( $settings, 'flush_cache' ) );
		add_action( 'deleted_option', array( $settings, 'flush_cache' ) );
		add_action( 'admin_menu', array( $settings, 'add_settings_page' ) );
		add_action( 'admin_init', array( $settings, 'register_settings' ) );

		// Admin and block editor assets.
		add_action( 'admin_enqueue_scripts', array( $admin_hooks, 'enqueue_scripts' ) );
		add_action( 'enqueue_block_editor_assets', array( $admin_hooks, 'enqueue_block_editor_assets' ) );

		// Shortcode and block; the block registers in every context, REST included, for ServerSideRender.
		add_action( 'init', array( $this->get_shortcode(), 'register' ) );
		add_action( 'init', array( $this->get_block(), 'register' ) );

		// Front end: map assets are registered here and enqueued only when a map renders.
		add_action( 'wp_enqueue_scripts', array( $this->get_frontend(), 'register_assets' ) );

		// Abilities API: map editing for AI agents.
		add_action( 'wp_abilities_api_categories_init', array( $this->get_abilities(), 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( $this->get_abilities(), 'register_abilities' ) );

		// Must-use installs never fire the activation hook.
		add_action( 'admin_init', array( $this, 'check_first_run' ), 1 );
		add_action( 'init', array( $this, 'load_textdomain' ) );
	}

	/**
	 * Load the plugin's bundled translations.
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain( 'easy-g-maps', false, dirname( EGM_BASENAME ) . '/languages' );
	}

	/**
	 * Write the default settings on first run, and keep the stored version current.
	 */
	public function check_first_run(): void {
		if ( false === get_option( OPTION_VERSION ) ) {
			foreach ( get_default_settings() as $key => $value ) {
				if ( false === get_option( $key ) ) {
					add_option( $key, $value );
				}
			}

			add_option( OPTION_VERSION, EGM_VERSION );
		} elseif ( get_option( OPTION_VERSION ) !== EGM_VERSION ) {
			update_option( OPTION_VERSION, EGM_VERSION );
		} else {
			// Stored version is already current.
		}
	}

	/**
	 * Get the settings instance, creating it on first use.
	 *
	 * @return Settings
	 */
	public function get_settings(): Settings {
		if ( is_null( $this->settings ) ) {
			$this->settings = new Settings();
		}

		return $this->settings;
	}

	/**
	 * Get the admin asset loader, creating it on first use.
	 *
	 * @return Admin_Hooks
	 */
	public function get_admin_hooks(): Admin_Hooks {
		if ( is_null( $this->admin_hooks ) ) {
			$this->admin_hooks = new Admin_Hooks();
		}

		return $this->admin_hooks;
	}

	/**
	 * Get the map renderer, creating it on first use.
	 *
	 * @return Renderer
	 */
	public function get_renderer(): Renderer {
		if ( is_null( $this->renderer ) ) {
			$this->renderer = new Renderer();
		}

		return $this->renderer;
	}

	/**
	 * Get the front-end asset loader, creating it on first use.
	 *
	 * @return Frontend
	 */
	public function get_frontend(): Frontend {
		if ( is_null( $this->frontend ) ) {
			$this->frontend = new Frontend();
		}

		return $this->frontend;
	}

	/**
	 * Get the shortcode handler, creating it on first use.
	 *
	 * @return Shortcode
	 */
	public function get_shortcode(): Shortcode {
		if ( is_null( $this->shortcode ) ) {
			$this->shortcode = new Shortcode();
		}

		return $this->shortcode;
	}

	/**
	 * Get the block handler, creating it on first use.
	 *
	 * @return Block
	 */
	public function get_block(): Block {
		if ( is_null( $this->block ) ) {
			$this->block = new Block();
		}

		return $this->block;
	}

	/**
	 * Get the map markup reader and writer, creating it on first use.
	 *
	 * @return Map_Markup
	 */
	public function get_map_markup(): Map_Markup {
		if ( is_null( $this->map_markup ) ) {
			$this->map_markup = new Map_Markup();
		}

		return $this->map_markup;
	}

	/**
	 * Get the Abilities API handler, creating it on first use.
	 *
	 * @return Abilities
	 */
	public function get_abilities(): Abilities {
		if ( is_null( $this->abilities ) ) {
			$this->abilities = new Abilities();
		}

		return $this->abilities;
	}
}
