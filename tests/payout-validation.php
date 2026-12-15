<?php
if ( PHP_SAPI !== 'cli' ) { exit; }
// Standalone validation smoke test, not a WordPress integration test.
define('ABSPATH', __DIR__);
function __($s,$d=null){return $s;}
function wp_unslash($s){return stripslashes($s);}
function sanitize_text_field($s){return trim(strip_tags($s));}
function is_email($s){return filter_var($s,FILTER_VALIDATE_EMAIL);}
class WP_Error {private $code; function __construct($c){$this->code=$c;} function get_error_code(){return $this->code;}}
require __DIR__.'/../includes/class-ae-payout.php';
function check($condition,$name){if(!$condition){fwrite(STDERR,"FAIL: $name\n");exit(1);}echo "PASS: $name\n";}
function err($input,$code){$r=AE_Payout::validate($input);return $r instanceof WP_Error && $r->get_error_code()===$code;}
$upi=['ae_payout_method'=>'upi','ae_upi_id'=>'test123@bank','ae_mobile_number'=>'+91 98765 43210'];
$r=AE_Payout::validate($upi);check(is_array($r)&&$r['mobile_number']==='+919876543210'&&$r['paypal_email']==='', 'UPI valid');
check(err(array_merge($upi,['ae_upi_id'=>'invalid']),'invalid_upi'),'UPI invalid');
check(err(array_merge($upi,['ae_mobile_number'=>'abc']),'invalid_mobile'),'UPI phone invalid');
$paypal=['ae_payout_method'=>'paypal','ae_paypal_email'=>'test@example.com','ae_upi_id'=>'old@bank','ae_bank_account'=>'123456'];
$r=AE_Payout::validate($paypal);check(is_array($r)&&$r['paypal_email']==='test@example.com'&&$r['upi_id']===''&&$r['bank_account']===''&&$r['mobile_number']==='', 'PayPal valid, clears irrelevant fields');
check(err(array_merge($paypal,['ae_paypal_email'=>'bad']),'invalid_paypal'),'PayPal invalid');
$bank=['ae_payout_method'=>'bank','ae_bank_holder'=>'Test Person','ae_bank_name'=>'Example Bank','ae_bank_country'=>'India','ae_bank_account'=>'0000123456','ae_bank_routing'=>'abcd0123456','ae_bank_swift'=>'ABCDINBB'];
$r=AE_Payout::validate($bank);check(is_array($r)&&$r['bank_account']==='0000123456'&&$r['bank_routing']==='ABCD0123456','Bank valid, preserves leading zeros');
$r=AE_Payout::validate(array_merge($bank,['ae_bank_account'=>'GB82 WEST 1234 5698 7654 32']));check(is_array($r)&&$r['bank_account']==='GB82WEST12345698765432','IBAN spacing');
check(err(array_merge($bank,['ae_bank_holder'=>'']),'missing_fields'),'Bank missing beneficiary');
check(err(array_merge($bank,['ae_bank_swift'=>'ABC']),'invalid_bank'),'Bank invalid SWIFT');
check(err(array_merge($bank,['ae_bank_account'=>'!!!']),'invalid_bank'),'Bank invalid account');
check(err(['ae_payout_method'=>'other'],'invalid_method'),'Invalid method rejected');
check(err(array_merge($paypal,['ae_paypal_email'=>['bad']]),'missing_fields'),'Array rejected');
check(AE_Payout::method((object)['upi_id'=>'legacy@bank'])==='upi','Legacy UPI fallback');
