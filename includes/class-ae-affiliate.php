<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CRUD and helper methods for affiliate records.
 */
class AE_Affiliate {

	/**
	 * Generates a short, unique-ish referral code for a user.
	 *
	 * @param int $user_id User ID.
	 * @return string
	 */
	public static function generate_code( $user_id ) {
		$user = get_userdata( $user_id );
		$base = $user ? preg_replace( '/[^a-zA-Z0-9]/', '', substr( $user->user_login, 0, 6 ) ) : '';
		$base = strtolower( $base );
		if ( empty( $base ) ) {
			$base = 'aff';
		}
		return $base . substr( md5( $user_id . microtime() ), 0, 5 );
	}

	/**
	 * Creates a new affiliate record for a user (or returns the existing one).
	 *
	 * @param int    $user_id User ID.
	 * @param string $status  Initial status: pending or active.
	 * @return object|null
	 */
	public static function create( $user_id, $status = 'pending' ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ae_affiliates';

		$existing = self::get_by_user_id( $user_id );
		if ( $existing ) {
			return $existing;
		}

		$code = self::generate_code( $user_id );
		while ( self::get_by_code( $code ) ) {
			$code = self::generate_code( $user_id );
		}

		$wpdb->insert(
			$table,
			array(
				'user_id'        => $user_id,
				'affiliate_code' => $code,
				'status'         => $status,
				'created_at'     => current_time( 'mysql' ),
			)
		);

		return self::get_by_user_id( $user_id );
	}

	/**
	 * @param int $user_id User ID.
	 * @return object|null
	 */
	public static function get_by_user_id( $user_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ae_affiliates';
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE user_id = %d", $user_id ) );
	}

	/**
	 * @param string $code Affiliate referral code.
	 * @return object|null
	 */
	public static function get_by_code( $code ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ae_affiliates';
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE affiliate_code = %s", $code ) );
	}

	/**
	 * @param int $id Affiliate row ID.
	 * @return object|null
	 */
	public static function get_by_id( $id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ae_affiliates';
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $id ) );
	}

	/**
	 * @param string $status Optional status filter.
	 * @return array
	 */
	public static function get_all( $status = '' ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ae_affiliates';
		if ( $status ) {
			return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE status = %s ORDER BY created_at DESC", $status ) );
		}
		return $wpdb->get_results( "SELECT * FROM $table ORDER BY created_at DESC" );
	}

	/**
	 * @param int    $id     Affiliate row ID.
	 * @param string $status New status.
	 * @return int|false
	 */
	public static function update_status( $id, $status ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ae_affiliates';
		return $wpdb->update( $table, array( 'status' => $status ), array( 'id' => $id ) );
	}

	/**
	 * @param int   $id   Affiliate row ID.
	 * @param float $rate Commission rate percentage override.
	 * @return int|false
	 */
	public static function set_commission_rate( $id, $rate ) {
		global $wpdb;
		$table = $wpdb->prefix . 'ae_affiliates';
		return $wpdb->update( $table, array( 'commission_rate' => $rate ), array( 'id' => $id ) );
	}

	/** Save validated payout fields for the authenticated affiliate. */
	public static function set_payment_info( $id, $data ) {
		global $wpdb;
		return $wpdb->update( $wpdb->prefix . 'ae_affiliates', $data, array( 'id' => $id ) );
	}

	/**
	 * Resolves the effective commission rate for an affiliate:
	 * their own override if set, otherwise the site-wide default.
	 *
	 * @param object $affiliate Affiliate row.
	 * @return float
	 */
	public static function get_rate( $affiliate ) {
		if ( null !== $affiliate->commission_rate && '' !== $affiliate->commission_rate ) {
			return (float) $affiliate->commission_rate;
		}
		return (float) get_option( 'ae_commission_rate', 10 );
	}

	/**
	 * @param string $affiliate_code Affiliate code.
	 * @param string $target_url     Optional URL to attach ?ref= to. Defaults to the homepage.
	 * @return string
	 */
	public static function get_referral_link( $affiliate_code, $target_url = '' ) {
		$target_url = $target_url ? $target_url : home_url( '/' );
		return add_query_arg( 'ref', $affiliate_code, $target_url );
	}

	/**
	 * Aggregates click and commission totals for one affiliate.
	 *
	 * @param int $affiliate_id Affiliate row ID.
	 * @return array
	 */
	public static function get_stats( $affiliate_id ) {
		global $wpdb;
		$clicks_table = $wpdb->prefix . 'ae_clicks';
		$comm_table   = $wpdb->prefix . 'ae_commissions';

		$clicks = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $clicks_table WHERE affiliate_id = %d", $affiliate_id ) );

		$pending  = (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(commission_amount),0) FROM $comm_table WHERE affiliate_id = %d AND status = 'pending'", $affiliate_id ) );
		$approved = (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(commission_amount),0) FROM $comm_table WHERE affiliate_id = %d AND status = 'approved'", $affiliate_id ) );
		$paid     = (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(commission_amount),0) FROM $comm_table WHERE affiliate_id = %d AND status = 'paid'", $affiliate_id ) );
		$orders   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $comm_table WHERE affiliate_id = %d AND status != 'cancelled'", $affiliate_id ) );

		return array(
			'clicks'   => $clicks,
			'orders'   => $orders,
			'pending'  => $pending,
			'approved' => $approved,
			'paid'     => $paid,
			'total'    => $pending + $approved + $paid,
		);
	}
}
