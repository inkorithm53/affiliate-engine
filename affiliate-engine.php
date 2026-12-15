<?php
/**
 * Plugin Name: Affiliate Engine
 * Description: A lightweight, self-hosted affiliate program for WooCommerce — referral tracking, commission calculation, an affiliate dashboard, and manual UPI, PayPal and bank transfer payout details.
 * Version: 1.3.1
 * Author: Sourabh Singh
 * Author URI: https://github.com/inkorithm53
 * Plugin URI: https://github.com/inkorithm53/affiliate-engine
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 6.0
 * Text Domain: affiliate-engine
 * Requires PHP: 7.4
 * WC requires at least: 6.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // No direct access.
}

define( 'AE_VERSION', '1.3.1' );
define( 'AE_PLUGIN_FILE', __FILE__ );
define( 'AE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once AE_PLUGIN_DIR . 'includes/class-ae-install.php';
require_once AE_PLUGIN_DIR . 'includes/class-ae-affiliate.php';
require_once AE_PLUGIN_DIR . 'includes/class-ae-payout.php';
require_once AE_PLUGIN_DIR . 'includes/class-ae-tracking.php';
require_once AE_PLUGIN_DIR . 'includes/class-ae-commissions.php';
require_once AE_PLUGIN_DIR . 'includes/class-ae-emails.php';
require_once AE_PLUGIN_DIR . 'includes/class-ae-shortcodes.php';
require_once AE_PLUGIN_DIR . 'includes/class-ae-sharing.php';
require_once AE_PLUGIN_DIR . 'includes/class-ae-admin.php';

register_activation_hook( __FILE__, array( 'AE_Install', 'activate' ) );

add_action( 'plugins_loaded', 'ae_init_plugin' );

/**
 * Boot the plugin once all other plugins (including WooCommerce) are loaded.
 */
function ae_init_plugin() {
	// Runs regardless of WooCommerce so sites updating from an older zip
	// pick up new payout columns without deactivating first.
	AE_Install::maybe_upgrade();

	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'ae_missing_woocommerce_notice' );
		return;
	}

	AE_Tracking::init();
	AE_Commissions::init();
	AE_Shortcodes::init();
	AE_Sharing::init();
	AE_Admin::init();
}

/**
 * Warn the admin if WooCommerce isn't active.
 */
function ae_missing_woocommerce_notice() {
	echo '<div class="notice notice-error"><p>' . esc_html__( 'Affiliate Engine requires WooCommerce to be installed and active.', 'affiliate-engine' ) . '</p></div>';
}

add_action( 'wp_enqueue_scripts', 'ae_enqueue_assets' );
/**
 * Front-end styles for the dashboard/registration shortcodes.
 */
function ae_enqueue_assets() {
	wp_enqueue_script( 'ae-sharing', AE_PLUGIN_URL . 'assets/js/sharing.js', array(), AE_VERSION, true );
	wp_enqueue_script( 'ae-payout', AE_PLUGIN_URL . 'assets/js/payout.js', array(), AE_VERSION, true );
	wp_enqueue_style( 'affiliate-engine', AE_PLUGIN_URL . 'assets/css/affiliate-engine.css', array(), AE_VERSION );
}

add_action( 'admin_enqueue_scripts', 'ae_enqueue_admin_assets' );
/**
 * Admin styles, only on this plugin's own pages.
 *
 * @param string $hook Current admin page hook.
 */
function ae_enqueue_admin_assets( $hook ) {
	if ( false === strpos( $hook, 'affiliate-engine' ) ) {
		return;
	}
	wp_enqueue_style( 'affiliate-engine', AE_PLUGIN_URL . 'assets/css/affiliate-engine.css', array(), AE_VERSION );
}
