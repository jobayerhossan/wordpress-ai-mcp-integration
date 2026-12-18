<?php
/**
 * Plugin Name: WordPress AI MCP Integration
 * Plugin URI: https://github.com/jobayerhossan/wordpress-ai-mcp-integration
 * Description: Independent, permission-checked WordPress Abilities for AI agents. Optional MCP Adapter integration.
 * Version: 1.0.4
 * Update URI: https://github.com/jobayerhossan/wordpress-ai-mcp-integration
 * Author: Jobayer Hossan
 * Author URI: https://jobayerhossan.com
 * License: GPLv2 or later
 * Text Domain: wordpress-ai-mcp-integration
 * Requires at least: 6.9
 * Requires PHP: 7.4
 *
 * @package JHMCPIntegration
 */

defined( 'ABSPATH' ) || exit;
define( 'JH_MCP_INTEGRATION_VERSION', '1.0.4' );
require_once plugin_dir_path( __FILE__ ) . 'includes/class-jh-mcp-integration-updates.php';
JH_MCP_Integration_Updates::init( __FILE__ );
require_once plugin_dir_path( __FILE__ ) . 'includes/class-jh-mcp-integration-admin.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-jh-mcp-integration-audit.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-jh-mcp-integration.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-jh-mcp-integration-integrations.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-jh-mcp-integration-elementor.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-jh-mcp-integration-woocommerce.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-jh-mcp-integration-content.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-jh-mcp-integration-elementor-agent.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-jh-mcp-integration-server.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-jh-mcp-integration-oauth.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-jh-mcp-integration-connections.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-jh-mcp-integration-ui.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-jh-mcp-integration-performance.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-jh-mcp-integration-taxonomies.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-jh-mcp-integration-menus.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-jh-mcp-integration-release-integrations.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-jh-mcp-integration-rank-math-redirects.php';
JH_MCP_Integration_Admin::init();
JH_MCP_Integration_Audit::init();
JH_MCP_Integration::init();
JH_MCP_Integration_Server::init();
JH_MCP_Integration_OAuth::init();
register_activation_hook( __FILE__, array( 'JH_MCP_Integration_OAuth', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'JH_MCP_Integration_OAuth', 'deactivate' ) );
add_action(
	'before_woocommerce_init',
	static function () {
		// Orders are read only through wc_get_orders(), which supports HPOS.
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);
JH_MCP_Integration_Connections::init();
add_action( 'wp_abilities_api_init', array( 'JH_MCP_Integration_Integrations', 'register' ), 20 );
add_action( 'wp_abilities_api_init', array( 'JH_MCP_Integration_Elementor', 'register' ), 20 );
add_action( 'wp_abilities_api_init', array( 'JH_MCP_Integration_WooCommerce', 'register' ), 20 );
add_action( 'wp_abilities_api_init', array( 'JH_MCP_Integration_Content', 'register' ), 20 );
add_action( 'wp_abilities_api_init', array( 'JH_MCP_Integration_Elementor_Agent', 'register' ), 20 );
add_action( 'wp_abilities_api_init', array( 'JH_MCP_Integration_Performance', 'register' ), 20 );
add_action( 'wp_abilities_api_init', array( 'JH_MCP_Integration_Taxonomies', 'register' ), 20 );
add_action( 'wp_abilities_api_init', array( 'JH_MCP_Integration_Menus', 'register' ), 20 );
add_action( 'wp_abilities_api_init', array( 'JH_MCP_Integration_Release_Integrations', 'register' ), 20 );
add_action( 'wp_abilities_api_init', array( 'JH_MCP_Integration_Rank_Math_Redirects', 'register' ), 20 );
