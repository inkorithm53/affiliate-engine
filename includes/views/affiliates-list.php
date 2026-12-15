<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Affiliates', 'affiliate-engine' ); ?></h1>

	<?php if ( isset( $_GET['updated'] ) ) : ?>
		<div class="notice notice-success"><p><?php esc_html_e( 'Updated.', 'affiliate-engine' ); ?></p></div>
	<?php endif; ?>

	<table class="wp-list-table widefat fixed striped">
		<thead>
			<tr>
				<th><?php esc_html_e( 'User', 'affiliate-engine' ); ?></th>
				<th><?php esc_html_e( 'Code', 'affiliate-engine' ); ?></th>
				<th><?php esc_html_e( 'Payout details', 'affiliate-engine' ); ?></th>
				<th><?php esc_html_e( 'Mobile', 'affiliate-engine' ); ?></th>
				<th><?php esc_html_e( 'Status', 'affiliate-engine' ); ?></th>
				<th><?php esc_html_e( 'Commission Rate', 'affiliate-engine' ); ?></th>
				<th><?php esc_html_e( 'Stats', 'affiliate-engine' ); ?></th>
				<th><?php esc_html_e( 'Actions', 'affiliate-engine' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php if ( empty( $affiliates ) ) : ?>
			<tr><td colspan="8"><?php esc_html_e( 'No affiliates yet. Add the [affiliate_registration] shortcode to a page so customers can apply.', 'affiliate-engine' ); ?></td></tr>
		<?php else : ?>
			<?php
			foreach ( $affiliates as $aff ) :
				$user  = get_userdata( $aff->user_id );
				$stats = AE_Affiliate::get_stats( $aff->id );
				$rate  = AE_Affiliate::get_rate( $aff );
				?>
				<tr>
					<td><?php echo $user ? esc_html( $user->display_name . ' (' . $user->user_email . ')' ) : esc_html__( 'Unknown user', 'affiliate-engine' ); ?></td>
					<td><code><?php echo esc_html( $aff->affiliate_code ); ?></code></td>
					<td><?php AE_Payout::render_admin_details( $aff ); ?></td>
					<td><?php echo $aff->mobile_number ? esc_html( $aff->mobile_number ) : '&#8212;'; ?></td>
					<td><span class="ae-badge ae-badge-<?php echo esc_attr( $aff->status ); ?>"><?php echo esc_html( ucfirst( $aff->status ) ); ?></span></td>
					<td>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ae-inline-form">
							<?php wp_nonce_field( 'ae_affiliate_action' ); ?>
							<input type="hidden" name="action" value="ae_affiliate_action" />
							<input type="hidden" name="affiliate_id" value="<?php echo esc_attr( $aff->id ); ?>" />
							<input type="number" step="0.01" name="commission_rate" value="<?php echo esc_attr( $rate ); ?>" style="width:70px;" /> %
							<button type="submit" name="ae_action" value="update_rate" class="button button-small"><?php esc_html_e( 'Save', 'affiliate-engine' ); ?></button>
						</form>
					</td>
					<td>
						<?php
						printf(
							/* translators: 1: click count, 2: order count, 3: total earned (formatted price) */
							esc_html__( '%1$d clicks, %2$d orders, %3$s earned', 'affiliate-engine' ),
							(int) $stats['clicks'],
							(int) $stats['orders'],
							wp_strip_all_tags( wc_price( $stats['total'] ) )
						);
						?>
					</td>
					<td>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ae-inline-form">
							<?php wp_nonce_field( 'ae_affiliate_action' ); ?>
							<input type="hidden" name="action" value="ae_affiliate_action" />
							<input type="hidden" name="affiliate_id" value="<?php echo esc_attr( $aff->id ); ?>" />
							<?php if ( 'pending' === $aff->status ) : ?>
								<button type="submit" name="ae_action" value="approve" class="button button-primary button-small"><?php esc_html_e( 'Approve', 'affiliate-engine' ); ?></button>
								<button type="submit" name="ae_action" value="reject" class="button button-small"><?php esc_html_e( 'Reject', 'affiliate-engine' ); ?></button>
							<?php elseif ( 'active' === $aff->status ) : ?>
								<button type="submit" name="ae_action" value="suspend" class="button button-small"><?php esc_html_e( 'Suspend', 'affiliate-engine' ); ?></button>
							<?php elseif ( in_array( $aff->status, array( 'suspended', 'rejected' ), true ) ) : ?>
								<button type="submit" name="ae_action" value="activate" class="button button-small"><?php esc_html_e( 'Activate', 'affiliate-engine' ); ?></button>
							<?php endif; ?>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
		<?php endif; ?>
		</tbody>
	</table>

	<h2><?php esc_html_e( 'Adding affiliates', 'affiliate-engine' ); ?></h2>
	<p><?php esc_html_e( 'Affiliates apply themselves from the front end via the [affiliate_registration] shortcode, then show up here for you to approve.', 'affiliate-engine' ); ?></p>
</div>
