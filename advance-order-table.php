<?php
/**
 * Plugin Name: Advance Order Table
 * Plugin URI: https://absoftlab.com
 * Description: Secure WooCommerce order backup with password-protected deletion and complete audit logging. Orders are saved in a separate database and protected from unauthorized deletion.
 * Version: 1.0.2
 * Author: absoftlab
 * Author URI: https://absoftlab.com
 * Text Domain: advance-order-table
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 9.0
 */

defined( 'ABSPATH' ) || exit;

define( 'AOT_VERSION', '1.0.2' );
define( 'AOT_PLUGIN_FILE', __FILE__ );
define( 'AOT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AOT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'AOT_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Check if WooCommerce is active before loading the plugin.
 */
function aot_check_woocommerce() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error"><p>';
			echo '<strong>Advance Order Table:</strong> ' . esc_html__( 'WooCommerce must be installed and active.', 'advance-order-table' );
			echo '</p></div>';
		} );
		return false;
	}
	return true;
}

function aot_init() {
	if ( ! aot_check_woocommerce() ) {
		return;
	}

	require_once AOT_PLUGIN_DIR . 'includes/class-aot-activator.php';
	require_once AOT_PLUGIN_DIR . 'includes/class-aot-logger.php';
	require_once AOT_PLUGIN_DIR . 'includes/class-aot-order-backup.php';
	require_once AOT_PLUGIN_DIR . 'includes/class-aot-protection.php';

	if ( is_admin() ) {
		require_once AOT_PLUGIN_DIR . 'admin/class-aot-admin.php';
		AOT_Admin::instance();
	}

	AOT_Order_Backup::instance();
	AOT_Protection::instance();
}
add_action( 'plugins_loaded', 'aot_init' );

function aot_activate() {
	require_once AOT_PLUGIN_DIR . 'includes/class-aot-activator.php';
	AOT_Activator::activate();
}
register_activation_hook( AOT_PLUGIN_FILE, 'aot_activate' );

function aot_deactivate() {
	require_once AOT_PLUGIN_DIR . 'includes/class-aot-activator.php';
	AOT_Activator::deactivate();
}
register_deactivation_hook( AOT_PLUGIN_FILE, 'aot_deactivate' );

/**
 * Declare HPOS compatibility.
 */
add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', AOT_PLUGIN_FILE, true );
	}
} );
