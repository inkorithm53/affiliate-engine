<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Product-specific referral links and reusable link controls. */
class AE_Sharing {
	private static $product_rendered = false;

	public static function init() {
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'render_product' ), 25 );
		// Fallback for classic themes that omit the standard summary hook.
		add_action( 'woocommerce_after_single_product_summary', array( __CLASS__, 'render_product' ), 5 );
		add_filter( 'render_block_woocommerce/product-summary', array( __CLASS__, 'append_to_summary_block' ), 10, 1 );
		add_shortcode( 'affiliate_product_link', array( __CLASS__, 'product_markup' ) );
		add_action( 'template_redirect', array( __CLASS__, 'protect_product_cache' ), 0 );
	}

	/** Personalized product pages must never be shared through a page cache. */
	public static function protect_product_cache() {
		if ( is_user_logged_in() && is_product() ) {
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true );
			}
			nocache_headers();
		}
	}

	public static function render_product() {
		echo self::product_markup(); // All dynamic values are escaped in controls().
	}

	public static function append_to_summary_block( $content ) {
		return $content . self::product_markup();
	}

	/** Only an active affiliate can see their own link to the queried product. */
	public static function product_markup() {
		if ( self::$product_rendered || ! is_user_logged_in() || ! is_product() ) {
			return '';
		}
		$id = get_queried_object_id();
		if ( ! $id || 'product' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			return '';
		}
		$affiliate = AE_Affiliate::get_by_user_id( get_current_user_id() );
		if ( ! $affiliate || 'active' !== $affiliate->status || empty( $affiliate->affiliate_code ) ) {
			return '';
		}
		$url = get_permalink( $id );
		if ( ! $url ) {
			return '';
		}
		self::$product_rendered = true;
		$link = AE_Affiliate::get_referral_link( $affiliate->affiliate_code, $url );
		return '<div class="ae-product-share">' . self::controls( $link, __( 'Your product affiliate link', 'affiliate-engine' ), get_the_title( $id ), __( 'Share this product using your personal referral link.', 'affiliate-engine' ) ) . '</div>';
	}

	/** The dashboard passes its existing store-wide link; products pass their permalink. */
	public static function controls( $link, $label, $title, $description = '' ) {
		$id = wp_unique_id( 'ae-link-' );
		$share_id = $id . '-options';
		$whatsapp = 'https://wa.me/?text=' . rawurlencode( $title . "\n" . $link );
		$email = 'mailto:?subject=' . rawurlencode( $title ) . '&body=' . rawurlencode( $link );
		ob_start();
		?>
		<div class="ae-link-controls" data-ae-title="<?php echo esc_attr( $title ); ?>"
			data-ae-copied="<?php esc_attr_e( 'Link copied.', 'affiliate-engine' ); ?>"
			data-ae-copy-failed="<?php esc_attr_e( 'Select and copy the link manually.', 'affiliate-engine' ); ?>">
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<?php if ( $description ) : ?><p class="ae-link-description"><?php echo esc_html( $description ); ?></p><?php endif; ?>
			<input id="<?php echo esc_attr( $id ); ?>" type="text" readonly value="<?php echo esc_attr( $link ); ?>" class="ae-ref-link" />
			<div class="ae-link-actions">
				<button type="button" class="ae-link-copy button"><?php esc_html_e( 'Copy Link', 'affiliate-engine' ); ?></button>
				<button type="button" class="ae-link-share button" aria-expanded="false" aria-controls="<?php echo esc_attr( $share_id ); ?>"><?php esc_html_e( 'Share Link', 'affiliate-engine' ); ?></button>
			</div>
			<div id="<?php echo esc_attr( $share_id ); ?>" class="ae-share-options" hidden>
				<a href="<?php echo esc_url( $whatsapp ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'WhatsApp', 'affiliate-engine' ); ?></a>
				<a href="<?php echo esc_url( $email ); ?>"><?php esc_html_e( 'Email', 'affiliate-engine' ); ?></a>
			</div>
			<span class="ae-link-status" role="status" aria-live="polite"></span>
		</div>
		<?php
		return ob_get_clean();
	}
}
