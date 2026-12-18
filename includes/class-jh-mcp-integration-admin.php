<?php
/**
 * Administrator-controlled MCP write permissions.
 *
 * @package JHMCPIntegration
 */

defined( 'ABSPATH' ) || exit;

/**
 * WordPress settings page and per-ability write allowlist.
 */
final class JH_MCP_Integration_Admin {
	/**
	 * Option storing the allowed write ability names.
	 */
	const OPTION = 'jh_mcp_abilities_enabled_writes';

	/**
	 * Denied read-only first-party ability slugs.
	 */
	const READ_DISABLED_OPTION = 'jh_mcp_abilities_disabled_reads';

	/**
	 * Human-readable descriptions for opt-in write abilities.
	 *
	 * @return array<string,string>
	 */
	public static function writable_abilities() {
		return array(
			'create-draft'                   => __( 'Create WordPress post and page drafts', 'wordpress-ai-mcp-integration' ),
			'update-content'                 => __( 'Update posts and pages without overwriting newer changes', 'wordpress-ai-mcp-integration' ),
			'publish-content'                => __( 'Publish approved posts and pages immediately', 'wordpress-ai-mcp-integration' ),
			'unpublish-content'              => __( 'Return published or scheduled posts and pages to draft', 'wordpress-ai-mcp-integration' ),
			'schedule-content'               => __( 'Schedule approved posts and pages for future publication', 'wordpress-ai-mcp-integration' ),
			'restore-revision'               => __( 'Restore an earlier version of a post or page', 'wordpress-ai-mcp-integration' ),
			'elementor-update-text'          => __( 'Edit text in supported Elementor widgets with an undo option', 'wordpress-ai-mcp-integration' ),
			'elementor-undo'                 => __( 'Undo the last recorded Elementor text update', 'wordpress-ai-mcp-integration' ),
			'wc-update-stock'                => __( 'Adjust stock for eligible WooCommerce products with change protection', 'wordpress-ai-mcp-integration' ),
			'create-taxonomy-term'           => __( 'Create categories, tags, and supported custom terms', 'wordpress-ai-mcp-integration' ),
			'assign-post-terms'              => __( 'Update categories and tags on a post without overwriting newer changes', 'wordpress-ai-mcp-integration' ),
			'create-menu'                    => __( 'Create a new WordPress navigation menu', 'wordpress-ai-mcp-integration' ),
			'add-menu-item'                  => __( 'Add pages, posts, or supported terms to an existing navigation menu', 'wordpress-ai-mcp-integration' ),
			'rank-math-update'               => __( 'Update SEO titles, descriptions, and focus keywords in Rank Math', 'wordpress-ai-mcp-integration' ),
			'rankmath-create-redirect'       => __( 'Create a new exact-match Rank Math 301 redirection', 'wordpress-ai-mcp-integration' ),
			'rankmath-update-redirect'       => __( 'Update an existing Rank Math redirect with revision protection', 'wordpress-ai-mcp-integration' ),
			'rankmath-delete-redirect'       => __( 'Permanently remove an existing Rank Math redirect with revision protection', 'wordpress-ai-mcp-integration' ),
			'rankmath-bulk-import-redirects' => __( 'Preview or import up to 50 Rank Math redirects with duplicate checks', 'wordpress-ai-mcp-integration' ),
			'yoast-seo-update'               => __( 'Update SEO titles, descriptions, and focus keywords in Yoast SEO', 'wordpress-ai-mcp-integration' ),
			'wc-update-prices'               => __( 'Update regular and sale prices for an individual WooCommerce product or variation', 'wordpress-ai-mcp-integration' ),
			'upload-image'                   => __( 'Import images from secure public web links into the Media Library', 'wordpress-ai-mcp-integration' ),
			'set-featured-image'             => __( 'Assign an existing featured image to editable content', 'wordpress-ai-mcp-integration' ),
			'update-media-alt'               => __( 'Update image alternative text', 'wordpress-ai-mcp-integration' ),
			'create-custom-draft'            => __( 'Create drafts in supported custom content types', 'wordpress-ai-mcp-integration' ),
			'update-custom-content'          => __( 'Update custom content without overwriting newer changes', 'wordpress-ai-mcp-integration' ),
			'elementor-create-document'      => __( 'Create a draft post or page for editing with Elementor', 'wordpress-ai-mcp-integration' ),
			'elementor-update-settings'      => __( 'Change supported Elementor widget settings with an undo option', 'wordpress-ai-mcp-integration' ),
			'elementor-add-element'          => __( 'Add supported Elementor widgets and containers', 'wordpress-ai-mcp-integration' ),
			'elementor-delete-element'       => __( 'Remove Elementor elements with a recovery option', 'wordpress-ai-mcp-integration' ),
			'elementor-move-element'         => __( 'Reorder or move Elementor elements', 'wordpress-ai-mcp-integration' ),
			'elementor-regenerate-css'       => __( 'Refresh styles for an Elementor page or post', 'wordpress-ai-mcp-integration' ),
		);
	}

	/**
	 * Initialize the admin interface.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_setting' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	/**
	 * Add the settings menu.
	 *
	 * @return void
	 */
	public static function menu() {
		add_options_page(
			__( 'WordPress AI MCP Integration', 'wordpress-ai-mcp-integration' ),
			__( 'WordPress AI MCP Integration', 'wordpress-ai-mcp-integration' ),
			'manage_options',
			'wordpress-ai-mcp-integration',
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Enqueue isolated admin assets only on this plugin's settings screen.
	 *
	 * @param string $hook_suffix WordPress admin page identifier.
	 * @return void
	 */
	public static function enqueue_assets( $hook_suffix ) {
		if ( 'settings_page_wordpress-ai-mcp-integration' !== $hook_suffix || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		wp_enqueue_style(
			'jh-mcp-settings',
			plugins_url( 'assets/admin.css', dirname( __DIR__ ) . '/wordpress-ai-mcp-integration.php' ),
			array(),
			JH_MCP_INTEGRATION_VERSION
		);
		wp_enqueue_script(
			'jh-mcp-settings',
			plugins_url( 'assets/admin.js', dirname( __DIR__ ) . '/wordpress-ai-mcp-integration.php' ),
			array(),
			JH_MCP_INTEGRATION_VERSION,
			true
		);
		wp_localize_script(
			'jh-mcp-settings',
			'jhMcpSettings',
			array(
				'copied'        => __( 'Copied!', 'wordpress-ai-mcp-integration' ),
				'confirmClear'  => __( 'Permanently clear the stored Jobayer MCP activity history?', 'wordpress-ai-mcp-integration' ),
				'confirmRevoke' => __( 'Disconnect every connected AI assistant? Users will need to connect again.', 'wordpress-ai-mcp-integration' ),
			)
		);
	}

	/**
	 * Register an allowlisted settings option.
	 *
	 * @return void
	 */
	public static function register_setting() {
		register_setting(
			'jh_mcp_read_abilities',
			self::READ_DISABLED_OPTION,
			array(
				'type'              => 'array',
				'description'       => __( 'First-party read abilities hidden from all AI clients.', 'wordpress-ai-mcp-integration' ),
				'default'           => array(),
				'sanitize_callback' => array( __CLASS__, 'sanitize_disabled_reads' ),
				'show_in_rest'      => false,
			)
		);
		register_setting(
			'jh_mcp_abilities',
			self::OPTION,
			array(
				'type'              => 'array',
				'description'       => __( 'Allowed AI-facing write abilities.', 'wordpress-ai-mcp-integration' ),
				'default'           => array(),
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Allow only known values regardless of submitted form data.
	 *
	 * @param mixed $value Saved settings data.
	 * @return string[]
	 */
	public static function sanitize( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$values  = array_map( 'sanitize_key', array_filter( $value, 'is_string' ) );
		$allowed = array_keys( self::writable_abilities() );

		return array_values( array_intersect( $allowed, $values ) );
	}

	/**
	 * Filter denied read-only slugs to actual first-party read abilities.
	 *
	 * @param mixed $value Submitted settings.
	 * @return array
	 */
	public static function sanitize_disabled_reads( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}
		$catalog = JH_MCP_Integration::read_catalog();
		$values  = array_map( 'sanitize_key', array_filter( $value, 'is_string' ) );
		return array_values( array_intersect( array_keys( $catalog ), $values ) );
	}

	/**
	 * Whether this read-only ability must remain unavailable to AI clients.
	 *
	 * @param string $slug Read ability slug.
	 * @return bool
	 */
	public static function is_read_disabled( $slug ) {
		$settings = get_option( self::READ_DISABLED_OPTION, array() );
		$settings = is_array( $settings ) ? $settings : array();
		return in_array( $slug, $settings, true );
	}

	/**
	 * Check explicit site-admin consent for a write ability.
	 *
	 * @param string $slug Ability slug.
	 * @return bool
	 */
	public static function is_enabled( $slug ) {
		$settings = get_option( self::OPTION, array() );
		$settings = is_array( $settings ) ? $settings : array();

		return in_array( $slug, $settings, true );
	}

	/**
	 * Render settings with the WordPress Settings API.
	 *
	 * @return void
	 */
	public static function render() {
		JH_MCP_Integration_UI::render();
	}
}
