<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Affiliate Engine Settings', 'affiliate-engine' ); ?></h1>

	<?php if ( isset( $_GET['updated'] ) ) : ?>
		<div class="notice notice-success"><p><?php esc_html_e( 'Settings saved.', 'affiliate-engine' ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
		<?php wp_nonce_field( 'ae_save_settings' ); ?>
		<input type="hidden" name="action" value="ae_save_settings" />

		<table class="form-table">
			<tr>
				<th><label for="ae_redirect_after_apply"><?php esc_html_e( 'Redirect after applying', 'affiliate-engine' ); ?></label></th>
				<td>
					<input type="url" style="width:100%;max-width:420px;" id="ae_redirect_after_apply" name="ae_redirect_after_apply" value="<?php echo esc_attr( get_option( 'ae_redirect_after_apply', '' ) ); ?>" />
					<p class="description"><?php esc_html_e( 'Where a customer lands after applying. Leave blank to remain on the application page.', 'affiliate-engine' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="ae_commission_rate"><?php esc_html_e( 'Default commission rate (%)', 'affiliate-engine' ); ?></label></th>
				<td>
					<input type="number" step="0.01" min="0" max="100" id="ae_commission_rate" name="ae_commission_rate" value="<?php echo esc_attr( get_option( 'ae_commission_rate', 10 ) ); ?>" />
					<p class="description"><?php esc_html_e( 'Applied to the product subtotal (shipping and tax excluded). Individual affiliates can be given a custom rate on the Affiliates page.', 'affiliate-engine' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="ae_gst_percent"><?php esc_html_e( 'GST included in your prices (%)', 'affiliate-engine' ); ?></label></th>
				<td>
					<input type="number" step="0.01" min="0" max="100" id="ae_gst_percent" name="ae_gst_percent" value="<?php echo esc_attr( get_option( 'ae_gst_percent', 0 ) ); ?>" />
					<p class="description"><?php esc_html_e( "Only set this if you bake GST into the product price yourself, without using WooCommerce's own tax settings — otherwise commission ends up being calculated on GST too. Enter your GST rate (e.g. 18) and that portion is backed out before commission is calculated. Leave at 0 if WooCommerce's tax system already splits GST out for you.", 'affiliate-engine' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="ae_cookie_days"><?php esc_html_e( 'Referral cookie duration (days)', 'affiliate-engine' ); ?></label></th>
				<td>
					<input type="number" min="1" id="ae_cookie_days" name="ae_cookie_days" value="<?php echo esc_attr( get_option( 'ae_cookie_days', 30 ) ); ?>" />
					<p class="description"><?php esc_html_e( 'How long a visitor stays attributed to an affiliate after clicking their link.', 'affiliate-engine' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="ae_commission_trigger_status"><?php esc_html_e( 'Create commission when order becomes', 'affiliate-engine' ); ?></label></th>
				<td>
					<?php $trigger = get_option( 'ae_commission_trigger_status', 'completed' ); ?>
					<select id="ae_commission_trigger_status" name="ae_commission_trigger_status">
						<option value="completed" <?php selected( $trigger, 'completed' ); ?>><?php esc_html_e( 'Completed', 'affiliate-engine' ); ?></option>
						<option value="processing" <?php selected( $trigger, 'processing' ); ?>><?php esc_html_e( 'Processing', 'affiliate-engine' ); ?></option>
					</select>
					<p class="description"><?php esc_html_e( 'Use "Processing" if your store rarely marks orders Completed (e.g. digital goods, appointments).', 'affiliate-engine' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="ae_min_payout"><?php esc_html_e( 'Minimum payout amount', 'affiliate-engine' ); ?></label></th>
				<td>
					<input type="number" step="0.01" min="0" id="ae_min_payout" name="ae_min_payout" value="<?php echo esc_attr( get_option( 'ae_min_payout', 500 ) ); ?>" />
					<p class="description"><?php esc_html_e( 'Informational only for now — payouts are recorded manually on the Commissions page.', 'affiliate-engine' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Auto-approve new affiliates', 'affiliate-engine' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="ae_auto_approve_affiliates" <?php checked( get_option( 'ae_auto_approve_affiliates', 'no' ), 'yes' ); ?> />
						<?php esc_html_e( 'Skip manual review and activate applicants immediately', 'affiliate-engine' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'WhatsApp channel QR code', 'affiliate-engine' ); ?></th>
				<td>
					<?php $qr_url = get_option( 'ae_whatsapp_qr_url', '' ); ?>
					<?php if ( $qr_url ) : ?>
						<p><img src="<?php echo esc_url( $qr_url ); ?>" alt="" style="max-width:160px;height:auto;display:block;margin-bottom:8px;" /></p>
						<label><input type="checkbox" name="ae_remove_whatsapp_qr" value="1" /> <?php esc_html_e( 'Remove current QR code', 'affiliate-engine' ); ?></label>
						<p class="description"><?php esc_html_e( 'Or upload a new image below to replace it.', 'affiliate-engine' ); ?></p>
					<?php endif; ?>
					<input type="file" name="ae_whatsapp_qr" accept="image/*" />
					<p class="description"><?php esc_html_e( 'Shown on the affiliate dashboard so affiliates can scan it to join your WhatsApp affiliate channel.', 'affiliate-engine' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="ae_whatsapp_channel_link"><?php esc_html_e( 'WhatsApp channel link (optional)', 'affiliate-engine' ); ?></label></th>
				<td>
					<input type="url" style="width:100%;max-width:420px;" id="ae_whatsapp_channel_link" name="ae_whatsapp_channel_link" value="<?php echo esc_attr( get_option( 'ae_whatsapp_channel_link', '' ) ); ?>" placeholder="https://whatsapp.com/channel/..." />
					<p class="description"><?php esc_html_e( "Adds an \"Open WhatsApp Channel\" button next to the QR code, for affiliates viewing on the same phone they'd use to scan it.", 'affiliate-engine' ); ?></p>
				</td>
			</tr>
		</table>

		<?php submit_button( __( 'Save Settings', 'affiliate-engine' ) ); ?>
	</form>

	<hr />
	<h2><?php esc_html_e( 'Shortcodes', 'affiliate-engine' ); ?></h2>
	<p><code>[affiliate_registration]</code> &mdash; <?php esc_html_e( 'place on a page so logged-in customers can apply.', 'affiliate-engine' ); ?></p>
	<p><code>[affiliate_dashboard]</code> &mdash; <?php esc_html_e( 'place on a page so approved affiliates can see their link, clicks, and earnings.', 'affiliate-engine' ); ?></p>
</div>
