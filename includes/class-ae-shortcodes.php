<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Front-end shortcodes for applying to and managing an affiliate account.
 */
class AE_Shortcodes {

	/**
	 * Registers shortcodes and form handlers.
	 */
	public static function init() {
		add_shortcode( 'affiliate_registration', array( __CLASS__, 'registration_form' ) );
		add_shortcode( 'affiliate_dashboard', array( __CLASS__, 'dashboard' ) );

		add_action( 'init', array( __CLASS__, 'handle_registration_submit' ) );
		add_action( 'init', array( __CLASS__, 'handle_payment_update' ) );

		// Shows the "application received" / "approved" message on whatever
		// page we redirect to after a successful application (the store
		// homepage by default), since that page won't have our shortcode on it.
		add_action( 'wp_footer', array( __CLASS__, 'render_global_notice' ) );
        add_action( 'template_redirect', array( __CLASS__, 'protect_dashboard_cache' ), 0 );
	}

    /** Mark ordinary shortcode pages private; site caches must also exclude them. */
    public static function protect_dashboard_cache() {
        $post = get_queried_object();
        if ( is_singular() && $post instanceof WP_Post && ( has_shortcode( $post->post_content, 'affiliate_registration' ) || has_shortcode( $post->post_content, 'affiliate_dashboard' ) ) ) {
            if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
            nocache_headers();
        }
    }

	/**
	 * Processes the "Apply Now" form submission: validates the selected payout method and its details, creates the affiliate record, fires the relevant
	 * emails, then redirects to the configured post-apply URL with a
	 * flag the footer notice picks up.
	 */
	public static function handle_registration_submit() {
		if ( empty( $_POST['ae_register_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ae_register_nonce'] ) ), 'ae_register' ) ) {
			return;
		}
		if ( ! is_user_logged_in() ) {
			return;
		}

		// Validation errors send the applicant back to the same page (so they
		// can fix the form) — only a successful application redirects onward.
		$back_url = remove_query_arg( array( 'ae_applied', 'ae_error', 'ae_payment_updated' ) );

		$validated = self::validate_payment_fields( $back_url );
		if ( is_wp_error( $validated ) ) {
			wp_safe_redirect( $validated->get_error_message() );
			exit;
		}
		

		$existing = AE_Affiliate::get_by_user_id( get_current_user_id() );
		if ( $existing ) {
			// Already applied at some point — just treat this as an update.
			if ( ! in_array( $existing->status, array( 'pending', 'active' ), true ) ) { return; }
            if ( false === AE_Affiliate::set_payment_info( $existing->id, $validated ) ) {
                wp_safe_redirect( add_query_arg( 'ae_error', 'save_failed', $back_url ) ); exit;
            }
			wp_safe_redirect( add_query_arg( 'ae_payment_updated', '1', $back_url ) );
			exit;
		}

		$auto_approve = 'yes' === get_option( 'ae_auto_approve_affiliates', 'no' );
		$affiliate    = AE_Affiliate::create( get_current_user_id(), $auto_approve ? 'active' : 'pending' );

		if ( $affiliate ) {
            if ( false === AE_Affiliate::set_payment_info( $affiliate->id, $validated ) ) {
                AE_Affiliate::update_status( $affiliate->id, 'pending' );
                wp_safe_redirect( add_query_arg( 'ae_error', 'save_failed', $back_url ) ); exit;
            }
            $affiliate = AE_Affiliate::get_by_id( $affiliate->id );
			AE_Emails::send_admin_new_application( $affiliate );
			if ( $auto_approve ) {
				AE_Emails::send_affiliate_approved( $affiliate );
			} else {
				AE_Emails::send_applicant_received( $affiliate );
			}
		}

		if ( ! $affiliate ) { wp_safe_redirect( add_query_arg( 'ae_error', 'save_failed', $back_url ) ); exit; }
		$success_url = get_option( 'ae_redirect_after_apply', '' );
        if ( ! $success_url ) { wp_safe_redirect( add_query_arg( 'ae_applied', '1', $back_url ) ); exit; }
		// wp_redirect() (not the "safe" variant) because this URL comes from a
		// trusted admin setting, not user input — wp_safe_redirect() can reject
		// destinations it doesn't recognize as "this site" and silently send
		// people to wp-admin instead, which is what produced the blank page before.
		wp_redirect( add_query_arg( 'ae_applied', '1', $success_url ) );
		exit;
	}

	/**
	 * Processes the "Save" button on the payout-details form shown on the
	 * dashboard (and while an application is pending). Always stays on the
	 * same page — this isn't the initial application, just an edit.
	 */
	public static function handle_payment_update() {
		if ( empty( $_POST['ae_payment_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ae_payment_nonce'] ) ), 'ae_update_payment' ) ) {
			return;
		}
		if ( ! is_user_logged_in() ) {
			return;
		}

		$affiliate = AE_Affiliate::get_by_user_id( get_current_user_id() );
		if ( ! $affiliate || ! in_array( $affiliate->status, array( 'pending', 'active' ), true ) ) {
			return;
		}

		$back_url  = remove_query_arg( array( 'ae_applied', 'ae_error', 'ae_payment_updated' ) );
		$validated = self::validate_payment_fields( $back_url );
		if ( is_wp_error( $validated ) ) {
			wp_safe_redirect( $validated->get_error_message() );
			exit;
		}
		

		if ( false === AE_Affiliate::set_payment_info( $affiliate->id, $validated ) ) {
            wp_safe_redirect( add_query_arg( 'ae_error', 'save_failed', $back_url ) ); exit;
        }

		wp_safe_redirect( add_query_arg( 'ae_payment_updated', '1', $back_url ) );
		exit;
	}

	/** Validate the selected payout method and return a redirect on error. */
	private static function validate_payment_fields( $back_url ) {
        $data = AE_Payout::validate( $_POST );
        if ( is_wp_error( $data ) ) {
            return new WP_Error( 'ae_invalid', add_query_arg( 'ae_error', $data->get_error_code(), $back_url ) );
        }
        return $data;
    }

	/**
	 * [affiliate_registration] — lets a logged-in customer apply.
	 *
	 * @return string
	 */
	public static function registration_form() {
		if ( ! is_user_logged_in() ) {
			return '<p>' . esc_html__( 'Please log in to apply for the affiliate program.', 'affiliate-engine' ) .
				' <a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">' . esc_html__( 'Log in', 'affiliate-engine' ) . '</a></p>';
		}

		$affiliate = AE_Affiliate::get_by_user_id( get_current_user_id() );

		ob_start();
		self::render_notices();

		if ( $affiliate ) {
			self::render_status_notice( $affiliate );
			if ( in_array( $affiliate->status, array( 'pending', 'active' ), true ) ) {
				self::render_payment_form( $affiliate );
			}
		} else {
			?>
			<form method="post" class="ae-registration-form">
				<?php wp_nonce_field( 'ae_register', 'ae_register_nonce' ); ?>
				<p><?php esc_html_e( "Apply below for our affiliate program. We'll review your application and notify you once it's approved.", 'affiliate-engine' ); ?></p>

				<?php AE_Payout::render_fields(); ?>

				<button type="submit" class="button ae-apply-btn"><?php esc_html_e( 'Apply Now', 'affiliate-engine' ); ?></button>
			</form>
			<?php
		}
		return ob_get_clean();
	}

	/**
	 * Echoes a plain-language status message for the current affiliate.
	 *
	 * @param object $affiliate Affiliate row.
	 */
	private static function render_status_notice( $affiliate ) {
		$labels = array(
			'pending'   => __( 'Your affiliate application is under review.', 'affiliate-engine' ),
			'active'    => __( 'Your affiliate account is active.', 'affiliate-engine' ),
			'rejected'  => __( 'Your affiliate application was not approved.', 'affiliate-engine' ),
			'suspended' => __( 'Your affiliate account is currently suspended.', 'affiliate-engine' ),
		);
		$msg = isset( $labels[ $affiliate->status ] ) ? $labels[ $affiliate->status ] : '';
		echo '<p class="ae-status ae-status-' . esc_attr( $affiliate->status ) . '">' . esc_html( $msg ) . '</p>';
	}

	/**
	 * Editable payout destination form, shown on the dashboard (active
	 * affiliates) and while an application is pending, so a typo can be fixed
	 * before payout.
	 *
	 * @param object $affiliate Affiliate row.
	 */
	private static function render_payment_form( $affiliate ) {
		?>
		<form method="post" class="ae-payment-form">
			<?php wp_nonce_field( 'ae_update_payment', 'ae_payment_nonce' ); ?>
			<p><strong><?php esc_html_e( 'Payout details', 'affiliate-engine' ); ?></strong></p>
			<?php AE_Payout::render_fields( $affiliate ); ?>
			<button type="submit" class="button button-small"><?php esc_html_e( 'Save', 'affiliate-engine' ); ?></button>
		</form>
		<?php
	}

	/**
	 * QR code (and optional link) for joining the WhatsApp affiliate channel,
	 * shown only if the admin has uploaded one under Affiliate Engine > Settings.
	 */
	private static function render_whatsapp_section() {
		$qr_url = get_option( 'ae_whatsapp_qr_url', '' );
		$link   = get_option( 'ae_whatsapp_channel_link', '' );

		if ( ! $qr_url && ! $link ) {
			return;
		}
		?>
		<div class="ae-whatsapp-section">
			<p><strong><?php esc_html_e( 'Join our WhatsApp affiliate channel', 'affiliate-engine' ); ?></strong></p>
			<?php if ( $qr_url ) : ?>
				<img src="<?php echo esc_url( $qr_url ); ?>" alt="<?php esc_attr_e( 'WhatsApp channel QR code', 'affiliate-engine' ); ?>" class="ae-whatsapp-qr" />
			<?php endif; ?>
			<?php if ( $link ) : ?>
				<p><a href="<?php echo esc_url( $link ); ?>" class="button ae-whatsapp-link" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open WhatsApp Channel', 'affiliate-engine' ); ?></a></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * [affiliate_dashboard] — referral link, clicks, earnings, payout
	 * details, and the WhatsApp channel QR for the logged-in affiliate.
	 *
	 * @return string
	 */
	public static function dashboard() {
		if ( ! is_user_logged_in() ) {
			return '<p>' . esc_html__( 'Please log in to view your affiliate dashboard.', 'affiliate-engine' ) . '</p>';
		}

		$affiliate = AE_Affiliate::get_by_user_id( get_current_user_id() );

		ob_start();
		self::render_notices();

		if ( ! $affiliate ) {
			echo '<p>' . esc_html__( 'You are not registered as an affiliate yet.', 'affiliate-engine' ) . '</p>';
			return ob_get_clean();
		}
		if ( 'active' !== $affiliate->status ) {
			self::render_status_notice( $affiliate );
			return ob_get_clean();
		}

		$stats = AE_Affiliate::get_stats( $affiliate->id );
		$link  = AE_Affiliate::get_referral_link( $affiliate->affiliate_code );
		$rate  = AE_Affiliate::get_rate( $affiliate );
		?>
		<div class="ae-dashboard">
			<div class="ae-dashboard-row">
				<?php echo AE_Sharing::controls( $link, __( 'Your referral link', 'affiliate-engine' ), get_bloginfo( 'name' ) ); ?>
			</div>
			<div class="ae-stats-grid">
				<div class="ae-stat"><span class="ae-stat-num"><?php echo esc_html( $stats['clicks'] ); ?></span><span class="ae-stat-label"><?php esc_html_e( 'Clicks', 'affiliate-engine' ); ?></span></div>
				<div class="ae-stat"><span class="ae-stat-num"><?php echo esc_html( $stats['orders'] ); ?></span><span class="ae-stat-label"><?php esc_html_e( 'Referred Orders', 'affiliate-engine' ); ?></span></div>
				<div class="ae-stat"><span class="ae-stat-num"><?php echo wp_kses_post( wc_price( $stats['pending'] ) ); ?></span><span class="ae-stat-label"><?php esc_html_e( 'Pending', 'affiliate-engine' ); ?></span></div>
				<div class="ae-stat"><span class="ae-stat-num"><?php echo wp_kses_post( wc_price( $stats['approved'] ) ); ?></span><span class="ae-stat-label"><?php esc_html_e( 'Approved', 'affiliate-engine' ); ?></span></div>
				<div class="ae-stat"><span class="ae-stat-num"><?php echo wp_kses_post( wc_price( $stats['paid'] ) ); ?></span><span class="ae-stat-label"><?php esc_html_e( 'Paid', 'affiliate-engine' ); ?></span></div>
			</div>
			<p class="ae-rate-note">
				<?php
				printf(
					/* translators: %s: commission rate percentage */
					esc_html__( 'Your current commission rate: %s%%', 'affiliate-engine' ),
					esc_html( $rate )
				);
				?>
			</p>
		</div>
		<?php
		self::render_payment_form( $affiliate );
		self::render_whatsapp_section();
		return ob_get_clean();
	}

	/**
	 * Works out which (if any) inline notice applies to the current request,
	 * based on the ae_applied / ae_payment_updated / ae_error query args.
	 *
	 * @return array|null Array( 'type' => success|error, 'text' => string ) or null.
	 */
	private static function get_active_notice() {
		if ( isset( $_GET['ae_applied'] ) ) {
			$affiliate = is_user_logged_in() ? AE_Affiliate::get_by_user_id( get_current_user_id() ) : null;
			if ( $affiliate && 'active' === $affiliate->status ) {
				return array(
					'type' => 'success',
					'text' => __( "🎉 You're approved! Check your email for your referral link, or visit your affiliate dashboard.", 'affiliate-engine' ),
				);
			}
			return array(
				'type' => 'success',
				'text' => __( "🎉 Thanks for applying! Your application has been received and is under review — we'll email you once it's approved.", 'affiliate-engine' ),
			);
		}

		if ( isset( $_GET['ae_payment_updated'] ) ) {
			return array(
				'type' => 'success',
				'text' => __( 'Payout details saved.', 'affiliate-engine' ),
			);
		}

		if ( isset( $_GET['ae_error'] ) ) {
			$errors = array(
				'missing_fields' => __( 'Please complete all required fields for your selected payout method.', 'affiliate-engine' ),
				'invalid_upi'    => __( "That doesn't look like a valid UPI ID (e.g. name@bank).", 'affiliate-engine' ),
				'invalid_mobile' => __( 'Please enter a valid mobile number.', 'affiliate-engine' ),
                'invalid_method' => __( 'Please choose a payout method.', 'affiliate-engine' ),
                'invalid_paypal' => __( 'Please enter a valid PayPal email address.', 'affiliate-engine' ),
                'invalid_bank' => __( 'Please check your bank account, routing or SWIFT details.', 'affiliate-engine' ),
                'save_failed' => __( 'Could not save payout details. Please try again or contact the store.', 'affiliate-engine' ),
			);
			$code = sanitize_text_field( wp_unslash( $_GET['ae_error'] ) );
			if ( isset( $errors[ $code ] ) ) {
				return array(
					'type' => 'error',
					'text' => $errors[ $code ],
				);
			}
		}

		return null;
	}

	/**
	 * Prints the inline notice inside the shortcode's own output
	 * (used when the user stays on the same page — e.g. a validation error).
	 */
	private static function render_notices() {
		$notice = self::get_active_notice();
		if ( $notice ) {
			echo '<div class="ae-notice ae-notice-' . esc_attr( $notice['type'] ) . '">' . esc_html( $notice['text'] ) . '</div>';
		}
	}

	/**
	 * Prints a floating notice in the footer of whatever page the user
	 * lands on — needed because a successful application redirects to the
	 * configured URL (the store homepage by default), which won't have
	 * the [affiliate_registration] shortcode to show the notice inline.
	 */
	public static function render_global_notice() {
		if ( ! isset( $_GET['ae_applied'] ) ) {
			return;
		}
		$notice = self::get_active_notice();
		if ( ! $notice ) {
			return;
		}
		?>
		<div class="ae-floating-notice ae-notice-<?php echo esc_attr( $notice['type'] ); ?>" id="ae-floating-notice">
			<span><?php echo esc_html( $notice['text'] ); ?></span>
			<button type="button" onclick="document.getElementById('ae-floating-notice').remove();" class="ae-floating-notice-close" aria-label="<?php esc_attr_e( 'Dismiss', 'affiliate-engine' ); ?>">&times;</button>
		</div>
		<script>
			setTimeout( function () {
				var el = document.getElementById( 'ae-floating-notice' );
				if ( el ) { el.remove(); }
			}, 8000 );
		</script>
		<?php
	}
}
