<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles ?ref= link capture, the referral cookie, click logging,
 * and attaching the referring affiliate to a new order.
 */
class AE_Tracking {

	const COOKIE_NAME = 'ae_ref';

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'capture_ref' ) );
		add_action( 'woocommerce_checkout_order_processed', array( __CLASS__, 'attach_order' ), 10, 1 );
		// Also covers the block-based checkout (Store API), which doesn't fire the hook above.
		add_action( 'woocommerce_store_api_checkout_order_processed', array( __CLASS__, 'attach_order' ), 10, 1 );
	}

	/**
	 * Reads ?ref=CODE from the URL, sets a cookie, and logs a click.
	 * Runs on every front-end request, so it stays cheap.
	 */
	public static function capture_ref() {
		if ( is_admin() || empty( $_GET['ref'] ) ) {
			return;
		}

		$code      = sanitize_text_field( wp_unslash( $_GET['ref'] ) );
		$affiliate = AE_Affiliate::get_by_code( $code );

		if ( ! $affiliate || 'active' !== $affiliate->status ) {
			return;
		}

		// Don't let an affiliate rack up clicks/commission by visiting their own link.
		if ( is_user_logged_in() && (int) get_current_user_id() === (int) $affiliate->user_id ) {
			return;
		}

		$days = (int) get_option( 'ae_cookie_days', 30 );
		setcookie( self::COOKIE_NAME, $code, time() + ( $days * DAY_IN_SECONDS ), COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
		$_COOKIE[ self::COOKIE_NAME ] = $code;

		self::log_click( $affiliate->id );
	}

	/**
	 * @param int $affiliate_id Affiliate row ID.
	 */
	private static function log_click( $affiliate_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ae_clicks';
		$ip    = self::get_ip();

		$wpdb->insert(
			$table,
			array(
				'affiliate_id' => $affiliate_id,
				'ip_hash'      => hash( 'sha256', $ip . wp_salt() ),
				'landing_url'  => isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '',
				'created_at'   => current_time( 'mysql' ),
			)
		);
	}

	/**
	 * Best-effort visitor IP lookup. Only used to build a one-way hash,
	 * the raw IP is never stored.
	 *
	 * @return string
	 */
	private static function get_ip() {
		if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
			return sanitize_text_field( wp_unslash( $_SERVER['HTTP_CLIENT_IP'] ) );
		}
		if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			return sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) );
		}
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	}

	/**
	 * Reads the active referral code, preferring a fresh ?ref= over the cookie.
	 *
	 * @return string
	 */
	public static function get_current_referral_code() {
		if ( ! empty( $_GET['ref'] ) ) {
			return sanitize_text_field( wp_unslash( $_GET['ref'] ) );
		}
		if ( ! empty( $_COOKIE[ self::COOKIE_NAME ] ) ) {
			return sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE_NAME ] ) );
		}
		return '';
	}

	/**
	 * Stamps a new order with the referring affiliate, if any.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function attach_order( $order_id ) {
		$order = is_a( $order_id, 'WC_Order' ) ? $order_id : wc_get_order( $order_id );
		if ( ! $order || $order->get_meta( '_ae_affiliate_id' ) ) {
			return;
		}

		$code = self::get_current_referral_code();
		if ( ! $code ) {
			return;
		}

		$affiliate = AE_Affiliate::get_by_code( $code );
		if ( ! $affiliate || 'active' !== $affiliate->status ) {
			return;
		}

		// Don't attribute an affiliate's own purchase to themselves.
		if ( $order->get_customer_id() && (int) $order->get_customer_id() === (int) $affiliate->user_id ) {
			return;
		}

		$order->update_meta_data( '_ae_affiliate_id', $affiliate->id );
		$order->update_meta_data( '_ae_affiliate_code', $affiliate->affiliate_code );
		$order->save();
	}
}
