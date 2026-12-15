<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles table creation and default settings on plugin activation.
 */
class AE_Install {

	/**
	 * Bump this whenever create_tables() changes, so existing sites
	 * pick up the new columns via maybe_upgrade() without needing to
	 * deactivate/reactivate the plugin.
	 */
	const DB_VERSION = '1.2';

	/**
	 * Runs on register_activation_hook.
	 */
	public static function activate() {
		self::create_tables();
		self::set_default_options();
		update_option( 'ae_db_version', self::DB_VERSION );
		flush_rewrite_rules();
	}

	/**
	 * Runs on every page load (cheap: one option check) and re-applies
	 * the schema via dbDelta if the stored version is behind.
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'ae_db_version' ) !== self::DB_VERSION ) {
			self::create_tables();
			update_option( 'ae_db_version', self::DB_VERSION );
		}
	}

	/**
	 * Creates the three custom tables this plugin needs.
	 */
	public static function create_tables() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();

		$affiliates_table  = $wpdb->prefix . 'ae_affiliates';
		$clicks_table      = $wpdb->prefix . 'ae_clicks';
		$commissions_table = $wpdb->prefix . 'ae_commissions';

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql_affiliates = "CREATE TABLE $affiliates_table (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT UNSIGNED NOT NULL,
			affiliate_code VARCHAR(20) NOT NULL,
			commission_rate DECIMAL(5,2) NULL,
			payout_method VARCHAR(20) NOT NULL DEFAULT 'upi',
			upi_id VARCHAR(100) NULL,
			paypal_email VARCHAR(254) NULL,
			bank_holder VARCHAR(150) NULL,
			bank_name VARCHAR(150) NULL,
			bank_country VARCHAR(100) NULL,
			bank_account VARCHAR(64) NULL,
			bank_routing VARCHAR(64) NULL,
			bank_swift VARCHAR(11) NULL,
			mobile_number VARCHAR(20) NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'pending',
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY affiliate_code (affiliate_code),
			KEY user_id (user_id)
		) $charset_collate;";

		$sql_clicks = "CREATE TABLE $clicks_table (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			affiliate_id BIGINT UNSIGNED NOT NULL,
			ip_hash VARCHAR(64) NOT NULL,
			landing_url TEXT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY affiliate_id (affiliate_id)
		) $charset_collate;";

		$sql_commissions = "CREATE TABLE $commissions_table (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			affiliate_id BIGINT UNSIGNED NOT NULL,
			order_id BIGINT UNSIGNED NOT NULL,
			order_total DECIMAL(10,2) NOT NULL DEFAULT 0,
			commission_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
			status VARCHAR(20) NOT NULL DEFAULT 'pending',
			created_at DATETIME NOT NULL,
			paid_at DATETIME NULL,
			note TEXT NULL,
			PRIMARY KEY  (id),
			KEY affiliate_id (affiliate_id),
			KEY order_id (order_id)
		) $charset_collate;";

		dbDelta( $sql_affiliates );
		dbDelta( $sql_clicks );
		dbDelta( $sql_commissions );
	}

	/**
	 * Adds default options, without overwriting anything already saved
	 * (e.g. on plugin re-activation).
	 */
	public static function set_default_options() {
		add_option( 'ae_commission_rate', 10 );
		add_option( 'ae_cookie_days', 30 );
		add_option( 'ae_min_payout', 500 );
		add_option( 'ae_commission_trigger_status', 'completed' );
		add_option( 'ae_auto_approve_affiliates', 'no' );
		add_option( 'ae_gst_percent', 0 );
		add_option( 'ae_redirect_after_apply', '' );
		add_option( 'ae_whatsapp_qr_url', '' );
		add_option( 'ae_whatsapp_channel_link', '' );
	}
}
