<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Commissions', 'affiliate-engine' ); ?></h1>

	<?php if ( isset( $_GET['updated'] ) ) : ?>
		<div class="notice notice-success"><p><?php esc_html_e( 'Updated.', 'affiliate-engine' ); ?></p></div>
	<?php endif; ?>

	<ul class="subsubsub">
		<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=affiliate-engine-commissions' ) ); ?>"><?php esc_html_e( 'All', 'affiliate-engine' ); ?></a> |</li>
		<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=affiliate-engine-commissions&status=pending' ) ); ?>"><?php esc_html_e( 'Pending', 'affiliate-engine' ); ?></a> |</li>
		<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=affiliate-engine-commissions&status=approved' ) ); ?>"><?php esc_html_e( 'Approved', 'affiliate-engine' ); ?></a> |</li>
		<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=affiliate-engine-commissions&status=paid' ) ); ?>"><?php esc_html_e( 'Paid', 'affiliate-engine' ); ?></a></li>
	</ul>

	<table class="wp-list-table widefat fixed striped" style="clear:both;">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Order', 'affiliate-engine' ); ?></th>
				<th><?php esc_html_e( 'Affiliate', 'affiliate-engine' ); ?></th>
				<th><?php esc_html_e( 'Order Total', 'affiliate-engine' ); ?></th>
				<th><?php esc_html_e( 'Commission', 'affiliate-engine' ); ?></th>
				<th><?php esc_html_e( 'Status', 'affiliate-engine' ); ?></th>
				<th><?php esc_html_e( 'Date', 'affiliate-engine' ); ?></th>
				<th><?php esc_html_e( 'Actions', 'affiliate-engine' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php if ( empty( $commissions ) ) : ?>
			<tr><td colspan="7"><?php esc_html_e( 'No commissions yet.', 'affiliate-engine' ); ?></td></tr>
		<?php else : ?>
			<?php
			foreach ( $commissions as $c ) :
				$aff   = AE_Affiliate::get_by_id( $c->affiliate_id );
				$user  = $aff ? get_userdata( $aff->user_id ) : null;
				$order = wc_get_order( $c->order_id );
				?>
				<tr>
					<td>
						<?php if ( $order ) : ?>
							<a href="<?php echo esc_url( admin_url( 'post.php?post=' . $c->order_id . '&action=edit' ) ); ?>">#<?php echo esc_html( $c->order_id ); ?></a>
						<?php else : ?>
							#<?php echo esc_html( $c->order_id ); ?>
						<?php endif; ?>
					</td>
					<td><?php echo $user ? esc_html( $user->display_name ) : esc_html__( 'Unknown', 'affiliate-engine' ); ?><?php if ( $aff ) : ?><br><small><?php echo esc_html( AE_Payout::label( $aff ) ); ?></small><?php endif; ?></td>
					<td><?php echo wp_kses_post( wc_price( $c->order_total ) ); ?></td>
					<td><?php echo wp_kses_post( wc_price( $c->commission_amount ) ); ?></td>
					<td><span class="ae-badge ae-badge-<?php echo esc_attr( $c->status ); ?>"><?php echo esc_html( ucfirst( $c->status ) ); ?></span></td>
					<td><?php echo esc_html( mysql2date( 'M j, Y', $c->created_at ) ); ?></td>
					<td>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ae-inline-form">
							<?php wp_nonce_field( 'ae_commission_action' ); ?>
							<input type="hidden" name="action" value="ae_commission_action" />
							<input type="hidden" name="commission_id" value="<?php echo esc_attr( $c->id ); ?>" />
							<?php if ( 'pending' === $c->status ) : ?>
								<button type="submit" name="ae_action" value="approve" class="button button-small"><?php esc_html_e( 'Approve', 'affiliate-engine' ); ?></button>
								<button type="submit" name="ae_action" value="cancel" class="button button-small"><?php esc_html_e( 'Cancel', 'affiliate-engine' ); ?></button>
							<?php elseif ( 'approved' === $c->status ) : ?>
								<button type="submit" name="ae_action" value="mark_paid" class="button button-primary button-small"><?php esc_html_e( 'Mark Paid', 'affiliate-engine' ); ?></button>
							<?php endif; ?>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
		<?php endif; ?>
		</tbody>
	</table>
</div>
