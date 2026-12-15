<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin menu pages: Affiliates, Commissions, Settings.
 */
class AE_Admin {

	/**
	 * Registers menu pages and admin-post.php handlers.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_ae_save_settings', array( __CLASS__, 'save_settings' ) );
		add_action( 'admin_post_ae_affiliate_action', array( __CLASS__, 'handle_affiliate_action' ) );
		add_action( 'admin_post_ae_commission_action', array( __CLASS__, 'handle_commission_action' ) );
	}

	/**
	 * Adds the top-level menu and its three submenus.
	 */
	public static function menu() {
		add_menu_page( 'Affiliate Engine', 'Affiliate Engine', 'manage_woocommerce', 'affiliate-engine', array( __CLASS__, 'page_affiliates' ), 'dashicons-groups', 56 );
		add_submenu_page( 'affiliate-engine', 'Affiliates', 'Affiliates', 'manage_woocommerce', 'affiliate-engine', array( __CLASS__, 'page_affiliates' ) );
		add_submenu_page( 'affiliate-engine', 'Commissions', 'Commissions', 'manage_woocommerce', 'affiliate-engine-commissions', array( __CLASS__, 'page_commissions' ) );
		add_submenu_page( 'affiliate-engine', 'Settings', 'Settings', 'manage_woocommerce', 'affiliate-engine-settings', array( __CLASS__, 'page_settings' ) );
	}

	/* -------------------------------------------------- Affiliates -- */

	/**
	 * Renders the Affiliates list page.
	 */
	public static function page_affiliates() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$affiliates = AE_Affiliate::get_all();
		include AE_PLUGIN_DIR . 'includes/views/affiliates-list.php';
	}

	/**
	 * Handles approve/reject/suspend/activate and commission-rate updates.
	 */
	public static function handle_affiliate_action() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'affiliate-engine' ) );
		}
		check_admin_referer( 'ae_affiliate_action' );

		$id     = isset( $_POST['affiliate_id'] ) ? (int) $_POST['affiliate_id'] : 0;
		$action = isset( $_POST['ae_action'] ) ? sanitize_text_field( wp_unslash( $_POST['ae_action'] ) ) : '';

		$status_map = array(
			'approve'  => 'active',
			'activate' => 'active',
			'reject'   => 'rejected',
			'suspend'  => 'suspended',
		);

		if ( $id && isset( $status_map[ $action ] ) ) {
			$affiliate  = AE_Affiliate::get_by_id( $id );
			$was_active = $affiliate && 'active' === $affiliate->status;

			AE_Affiliate::update_status( $id, $status_map[ $action ] );

			// Only fire the "you're approved" email on a genuine pending/rejected/
			// suspended -> active transition, not if they were already active.
			if ( $affiliate && 'active' === $status_map[ $action ] && ! $was_active ) {
				AE_Emails::send_affiliate_approved( $affiliate );
			}
		}

		if ( $id && isset( $_POST['commission_rate'] ) && '' !== $_POST['commission_rate'] ) {
			AE_Affiliate::set_commission_rate( $id, (float) $_POST['commission_rate'] );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=affiliate-engine&updated=1' ) );
		exit;
	}

	/* ------------------------------------------------- Commissions -- */

	/**
	 * Renders the Commissions list page.
	 */
	public static function page_commissions() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$status_filter = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : '';
		$commissions   = AE_Commissions::get_all( $status_filter );
		include AE_PLUGIN_DIR . 'includes/views/commissions-list.php';
	}

	/**
	 * Handles approve/mark_paid/cancel actions on a commission row.
	 */
	public static function handle_commission_action() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'affiliate-engine' ) );
		}
		check_admin_referer( 'ae_commission_action' );

		$id         = isset( $_POST['commission_id'] ) ? (int) $_POST['commission_id'] : 0;
		$action     = isset( $_POST['ae_action'] ) ? sanitize_text_field( wp_unslash( $_POST['ae_action'] ) ) : '';
		$status_map = array(
			'approve'   => 'approved',
			'mark_paid' => 'paid',
			'cancel'    => 'cancelled',
		);

		if ( $id && isset( $status_map[ $action ] ) ) {
			AE_Commissions::update_status( $id, $status_map[ $action ] );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=affiliate-engine-commissions&updated=1' ) );
		exit;
	}

	/* ----------------------------------------------------- Settings -- */

	/**
	 * Renders the Settings page.
	 */
	public static function page_settings() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		include AE_PLUGIN_DIR . 'includes/views/settings.php';
	}

	/**
	 * Saves the Settings form.
	 */
	public static function save_settings() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'affiliate-engine' ) );
		}
		check_admin_referer( 'ae_save_settings' );

		update_option( 'ae_commission_rate', isset( $_POST['ae_commission_rate'] ) ? (float) $_POST['ae_commission_rate'] : 10 );
		update_option( 'ae_gst_percent', isset( $_POST['ae_gst_percent'] ) ? (float) $_POST['ae_gst_percent'] : 0 );
		update_option( 'ae_cookie_days', isset( $_POST['ae_cookie_days'] ) ? (int) $_POST['ae_cookie_days'] : 30 );
		update_option( 'ae_min_payout', isset( $_POST['ae_min_payout'] ) ? (float) $_POST['ae_min_payout'] : 500 );
		update_option(
			'ae_commission_trigger_status',
			isset( $_POST['ae_commission_trigger_status'] ) ? sanitize_text_field( wp_unslash( $_POST['ae_commission_trigger_status'] ) ) : 'completed'
		);
		update_option( 'ae_auto_approve_affiliates', isset( $_POST['ae_auto_approve_affiliates'] ) ? 'yes' : 'no' );

		if ( isset( $_POST['ae_redirect_after_apply'] ) && is_string( $_POST['ae_redirect_after_apply'] ) ) {
			update_option( 'ae_redirect_after_apply', esc_url_raw( wp_unslash( $_POST['ae_redirect_after_apply'] ) ) );
		}

		update_option(
			'ae_whatsapp_channel_link',
			isset( $_POST['ae_whatsapp_channel_link'] ) ? esc_url_raw( wp_unslash( $_POST['ae_whatsapp_channel_link'] ) ) : ''
		);

		if ( ! empty( $_POST['ae_remove_whatsapp_qr'] ) ) {
			delete_option( 'ae_whatsapp_qr_url' );
		} elseif ( ! empty( $_FILES['ae_whatsapp_qr']['name'] ) ) {
			self::handle_qr_upload();
		}

		wp_safe_redirect( admin_url( 'admin.php?page=affiliate-engine-settings&updated=1' ) );
		exit;
	}

	/**
	 * Moves the uploaded QR image into the uploads directory via WordPress's
	 * own upload handler and stores its public URL.
	 */
	private static function handle_qr_upload() {
		require_once ABSPATH . 'wp-admin/includes/file.php';

		$overrides = array(
			'test_form' => false,
			'mimes'     => array(
				'jpg|jpeg' => 'image/jpeg',
				'png'      => 'image/png',
				'gif'      => 'image/gif',
				'webp'     => 'image/webp',
			),
		);

		$movefile = wp_handle_upload( $_FILES['ae_whatsapp_qr'], $overrides );

		if ( $movefile && empty( $movefile['error'] ) ) {
			update_option( 'ae_whatsapp_qr_url', esc_url_raw( $movefile['url'] ) );
		}
	}
}
