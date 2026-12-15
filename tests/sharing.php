<?php
// Standalone rendering smoke test. Not a WordPress integration test.
define( 'ABSPATH', __DIR__ );
$GLOBALS['logged_in'] = true;
$GLOBALS['product'] = true;
$GLOBALS['status'] = 'active';
$GLOBALS['post_status'] = 'publish';
function is_user_logged_in() { return $GLOBALS['logged_in']; }
function is_product() { return $GLOBALS['product']; }
function get_queried_object_id() { return 42; }
function get_post_type( $id ) { return 'product'; }
function get_post_status( $id ) { return $GLOBALS['post_status']; }
function get_current_user_id() { return 17; }
function get_permalink( $id ) { return 'https://example.test/product/soap/?variation=1'; }
function get_the_title( $id ) { return 'Soap & Oil'; }
function __( $s, $domain ) { return $s; }
function esc_attr( $s ) { return htmlspecialchars( $s, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $s ) { return esc_attr( $s ); }
function esc_attr_e( $s, $d ) { echo esc_attr( $s ); }
function esc_html_e( $s, $d ) { echo esc_html( $s ); }
function esc_url( $s ) { return esc_attr( $s ); }
function wp_unique_id( $prefix ) { static $i=0; return $prefix . ++$i; }
class AE_Affiliate {
    public static function get_by_user_id( $id ) { return $GLOBALS['status'] ? (object) array( 'status' => $GLOBALS['status'], 'affiliate_code' => 'TEST17' ) : null; }
    public static function get_referral_link( $code, $url = '' ) { return $url . (strpos($url,'?') === false ? '?' : '&') . 'ref=' . rawurlencode($code); }
}
require __DIR__ . '/../includes/class-ae-sharing.php';
function check( $label, $condition ) { if (!$condition) { fwrite(STDERR, "FAIL: $label\n"); exit(1); } echo "PASS: $label\n"; }
$GLOBALS['logged_in'] = false;
check('Logged-out visitor hidden', AE_Sharing::product_markup() === '');
$GLOBALS['logged_in'] = true;
foreach (array(null,'pending','rejected','suspended') as $status) {
    $GLOBALS['status'] = $status;
    check('Hidden for ' . ($status ?: 'non-affiliate'), AE_Sharing::product_markup() === '');
}
$GLOBALS['status'] = 'active';
$GLOBALS['product'] = false;
check('Non-product page hidden', AE_Sharing::product_markup() === '');
$GLOBALS['product'] = true;
$GLOBALS['post_status'] = 'private';
check('Private product hidden', AE_Sharing::product_markup() === '');
$GLOBALS['post_status'] = 'publish';
$html = AE_Sharing::product_markup();
check('Product URL includes own referral and preserves query', strpos($html, 'https://example.test/product/soap/?variation=1&amp;ref=TEST17') !== false);
check('Copy and share controls', strpos($html,'Copy Link') !== false && strpos($html,'Share Link') !== false);
check('Share fallbacks', strpos($html,'https://wa.me/?text=') !== false && strpos($html,'mailto:?subject=') !== false);
check('Duplicate product output suppressed', AE_Sharing::product_markup() === '');
$dashboard = AE_Sharing::controls('https://example.test/?ref=TEST17','Your referral link','Example');
check('Dashboard uses store link', strpos($dashboard,'https://example.test/?ref=TEST17') !== false && strpos($dashboard,'Copy Link') !== false && strpos($dashboard,'Share Link') !== false);
