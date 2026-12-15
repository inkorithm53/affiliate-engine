<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates and manages commission records tied to WooCommerce orders.
 */
class AE_Commissions {

	/**
	 * Registers order-status hooks based on the configured trigger status.
	 */
	public static function init() {
		$trigger = get_option( 'ae_commission_trigger_status', 'completed' );
		add_action( 'woocommerce_order_status_' . $trigger, array( __CLASS__, 'create_commission' ), 10, 1 );
		add_action( 'woocommerce_order_status_cancelled', array( __CLASS__, 'cancel_commission' ), 10, 1 );
		add_action( 'woocommerce_order_status_refunded', array( __CLASS__, 'cancel_commission' ), 10, 1 );
	}

	/**
	 * Calculates and inserts a commission row for a referred order.
	 * Safe to call more than once per order; it only inserts the first time.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function create_commission( $order_id ) {
		global $wpdb;
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$affiliate_id = $order->get_meta( '_ae_affiliate_id' );
		if ( ! $affiliate_id ) {
			return;
		}

		$comm_table = $wpdb->prefix . 'ae_commissions';
		$existing   = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $comm_table WHERE order_id = %d", $order_id ) );
		if ( $existing ) {
			return;
		}

		$affiliate = AE_Affiliate::get_by_id( $affiliate_id );
		if ( ! $affiliate ) {
			return;
		}

		// Commission is based on the product subtotal, excluding shipping.
		// If WooCommerce's own tax system is properly configured, get_subtotal()
		// already excludes GST/tax — nothing more to do. But many stores just
		// bake GST into the product price without using WC tax rates, in which
		// case get_subtotal() *is* the GST-inclusive price. ae_gst_percent lets
		// the store owner back that GST portion out before commission is calculated.
		$subtotal    = (float) $order->get_subtotal();
		$gst_percent = (float) get_option( 'ae_gst_percent', 0 );
		$base        = $gst_percent > 0 ? $subtotal / ( 1 + ( $gst_percent / 100 ) ) : $subtotal;
		$base        = round( $base, 2 );

		$rate   = AE_Affiliate::get_rate( $affiliate );
		$amount = round( $base * ( $rate / 100 ), 2 );

		if ( $amount <= 0 ) {
			return;
		}

		$wpdb->insert(
			$comm_table,
			array(
				'affiliate_id'      => $affiliate_id,
				'order_id'          => $order_id,
				'order_total'       => $base,
				'commission_amount' => $amount,
				'status'            => 'pending',
				'created_at'        => current_time( 'mysql' ),
			)
		);

		$order->add_order_note(
			sprintf(
				/* translators: 1: commission amount, 2: affiliate ID, 3: affiliate code, 4: commission base amount (GST excluded) */
				__( 'Affiliate Engine: commission of %1$s recorded for affiliate #%2$d (%3$s), calculated on %4$s (GST excluded).', 'affiliate-engine' ),
				wp_strip_all_tags( wc_price( $amount ) ),
				$affiliate_id,
				$affiliate->affiliate_code,
				wp_strip_all_tags( wc_price( $base ) )
			)
		);
	}

	/**
	 * Cancels a still-pending commission when its order is cancelled/refunded.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function cancel_commission( $order_id ) {
		global $wpdb;
		$comm_table = $wpdb->prefix . 'ae_commissions';
		$wpdb->update(
			$comm_table,
			array( 'status' => 'cancelled' ),
			array(
				'order_id' => $order_id,
				'status'   => 'pending',
			)
		);
	}

	/**
	 * @param string $status       Optional status filter.
	 * @param int    $affiliate_id Optional affiliate filter.
	 * @return array
	 */
	public static function get_all( $status = '', $affiliate_id = 0 ) {
		global $wpdb;
		$table  = $wpdb->prefix . 'ae_commissions';
		$where  = array( '1=1' );
		$params = array();

		if ( $status ) {
			$where[]  = 'status = %s';
			$params[] = $status;
		}
		if ( $affiliate_id ) {
			$where[]  = 'affiliate_id = %d';
			$params[] = $affiliate_id;
		}

		$sql = "SELECT * FROM $table WHERE " . implode( ' AND ', $where ) . ' ORDER BY created_at DESC';
		if ( $params ) {
			$sql = $wpdb->prepare( $sql, $params );
		}
		return $wpdb->get_results( $sql );
	}

	/**
	 * @param int    $id     Commission row ID.
	 * @param string $status New status: pending, approved, paid, or cancelled.
	 * @return int|false
	 */
	public static function update_status( $id, $status ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ae_commissions';
		$data  = array( 'status' => $status );
		if ( 'paid' === $status ) {
			$data['paid_at'] = current_time( 'mysql' );
		}
		return $wpdb->update( $table, $data, array( 'id' => $id ) );
	}
}
