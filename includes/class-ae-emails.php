<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sends the plugin's transactional emails. Uses plain wp_mail() —
 * no SMTP config of its own, so it relies on however the site already
 * sends mail (default PHP mail, or an SMTP plugin if one is active).
 */
class AE_Emails {

	/**
	 * Notifies the site admin that a new affiliate application came in.
	 *
	 * @param object $affiliate Affiliate row.
	 */
	public static function send_admin_new_application( $affiliate ) {
		$user = get_userdata( $affiliate->user_id );
		if ( ! $user ) {
			return;
		}

		$to      = get_option( 'admin_email' );
		$subject = sprintf(
			/* translators: %s: site name */
			__( '[%s] New affiliate application', 'affiliate-engine' ),
			get_bloginfo( 'name' )
		);

		$body  = sprintf( __( 'A new affiliate application was submitted by %1$s (%2$s).', 'affiliate-engine' ), $user->display_name, $user->user_email ) . "\n\n";
		$body .= sprintf( __( 'Preferred payout method: %s. View payout details in the admin panel.', 'affiliate-engine' ), AE_Payout::label( $affiliate ) ) . "\n\n";
		$body .= sprintf( __( 'Review it here: %s', 'affiliate-engine' ), admin_url( 'admin.php?page=affiliate-engine' ) );

		wp_mail( $to, $subject, $body );
	}

	/**
	 * Confirms receipt to the applicant while their application is pending.
	 *
	 * @param object $affiliate Affiliate row.
	 */
	public static function send_applicant_received( $affiliate ) {
		$user = get_userdata( $affiliate->user_id );
		if ( ! $user ) {
			return;
		}

		$subject = sprintf(
			/* translators: %s: site name */
			__( 'Thanks for applying to the %s affiliate program', 'affiliate-engine' ),
			get_bloginfo( 'name' )
		);

		$body = sprintf(
			__( "Hi %1\$s,\n\nThanks for applying to our affiliate program! We've received your application and will review it shortly. We'll email you as soon as it's approved.\n\n— %2\$s", 'affiliate-engine' ),
			$user->display_name,
			get_bloginfo( 'name' )
		);

		wp_mail( $user->user_email, $subject, $body );
	}

	/**
	 * Congratulates the affiliate once approved, with their referral link.
	 *
	 * @param object $affiliate Affiliate row.
	 */
	public static function send_affiliate_approved( $affiliate ) {
		$user = get_userdata( $affiliate->user_id );
		if ( ! $user ) {
			return;
		}

		$link    = AE_Affiliate::get_referral_link( $affiliate->affiliate_code );
		$subject = sprintf(
			/* translators: %s: site name */
			__( "You're approved! Your %s affiliate link is ready", 'affiliate-engine' ),
			get_bloginfo( 'name' )
		);

		$body = sprintf(
			__( "Hi %1\$s,\n\nGood news — your affiliate application has been approved!\n\nYour referral link:\n%2\$s\n\nShare it anywhere. Every order placed through that link earns you a commission, which you can track on your affiliate dashboard.\n\n— %3\$s", 'affiliate-engine' ),
			$user->display_name,
			$link,
			get_bloginfo( 'name' )
		);

		wp_mail( $user->user_email, $subject, $body );
	}
}
