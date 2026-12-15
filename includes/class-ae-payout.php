<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Validate and render payout destinations; never initiate a transfer. */
class AE_Payout {
    public static function methods() {
        return array( 'upi' => __( 'UPI', 'affiliate-engine' ), 'paypal' => __( 'PayPal', 'affiliate-engine' ), 'bank' => __( 'Bank transfer', 'affiliate-engine' ) );
    }

    public static function fields() {
        return array(
            'upi_id' => array( 'upi', 'UPI ID', 'text', 100, true, 'name@bank' ),
            'paypal_email' => array( 'paypal', 'PayPal email address', 'email', 254, true, 'name@example.com' ),
            'bank_holder' => array( 'bank', 'Account holder / beneficiary name', 'text', 150, true, '' ),
            'bank_name' => array( 'bank', 'Bank name', 'text', 150, true, '' ),
            'bank_country' => array( 'bank', 'Bank country', 'text', 100, true, '' ),
            'bank_account' => array( 'bank', 'Account number or IBAN', 'text', 64, true, '' ),
            'bank_routing' => array( 'bank', 'IFSC / routing / sort / branch code (if applicable)', 'text', 64, false, '' ),
            'bank_swift' => array( 'bank', 'SWIFT / BIC (if applicable)', 'text', 11, false, '' ),
        );
    }

    public static function method( $affiliate ) {
        $method = $affiliate->payout_method ?? 'upi';
        return isset( self::methods()[ $method ] ) ? $method : 'upi';
    }

    public static function label( $affiliate ) {
        return self::methods()[ self::method( $affiliate ) ];
    }

    private static function value( $input, $key ) {
        return isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? sanitize_text_field( wp_unslash( $input[ $key ] ) ) : '';
    }

    /** Only the selected method is saved; switching methods removes old destinations. */
    public static function validate( $input ) {
        $method = self::value( $input, 'ae_payout_method' );
        if ( ! isset( self::methods()[ $method ] ) ) { return new WP_Error( 'invalid_method' ); }
        $data = array( 'payout_method' => $method );
        foreach ( self::fields() as $key => $field ) {
            $value = $field[0] === $method ? self::value( $input, 'ae_' . $key ) : '';
            if ( $field[0] === $method && ( ( $field[4] && '' === $value ) || strlen( $value ) > $field[3] ) ) {
                return new WP_Error( 'missing_fields' );
            }
            $data[ $key ] = $value;
        }
        $mobile = self::value( $input, 'ae_mobile_number' );
        $mobile = preg_replace( '/[\s().-]+/', '', $mobile );
        if ( ( 'upi' === $method || '' !== $mobile ) && ! preg_match( '/^\+?[0-9]{7,15}$/D', $mobile ) ) {
            return new WP_Error( 'invalid_mobile' );
        }
        $data['mobile_number'] = $mobile;
        if ( 'upi' === $method && ! preg_match( '/^[a-zA-Z0-9.\-_]+@[a-zA-Z0-9.\-_]+$/D', $data['upi_id'] ) ) {
            return new WP_Error( 'invalid_upi' );
        }
        if ( 'paypal' === $method && ! is_email( $data['paypal_email'] ) ) { return new WP_Error( 'invalid_paypal' ); }
        if ( 'bank' === $method ) {
            $data['bank_account'] = strtoupper( str_replace( ' ', '', $data['bank_account'] ) );
            $data['bank_routing'] = strtoupper( $data['bank_routing'] );
            $data['bank_swift'] = strtoupper( $data['bank_swift'] );
            if ( ! preg_match( '/^[A-Z0-9-]{3,64}$/D', $data['bank_account'] ) ||
                ( '' !== $data['bank_routing'] && ! preg_match( '/^[A-Z0-9 -]{2,64}$/D', $data['bank_routing'] ) ) ||
                ( '' !== $data['bank_swift'] && ! preg_match( '/^[A-Z]{6}[A-Z0-9]{2}([A-Z0-9]{3})?$/D', $data['bank_swift'] ) ) ) {
                return new WP_Error( 'invalid_bank' );
            }
        }
        return $data;
    }

    public static function render_fields( $affiliate = null ) {
        $prefix = wp_unique_id( 'ae-payout-' );
        $method = self::method( $affiliate );
        ?>
        <div class="ae-payout-fields">
            <p class="ae-field"><label for="<?php echo esc_attr( $prefix . '-method' ); ?>"><?php esc_html_e( 'Preferred payout method', 'affiliate-engine' ); ?></label>
                <select class="ae-payout-method" id="<?php echo esc_attr( $prefix . '-method' ); ?>" name="ae_payout_method" required>
                    <?php foreach ( self::methods() as $key => $label ) : ?>
                        <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $method, $key ); ?>><?php echo esc_html( $label ); ?></option>
                    <?php endforeach; ?>
                </select>
            </p>
            <?php foreach ( self::fields() as $key => $field ) : ?>
                <p class="ae-field" data-ae-method="<?php echo esc_attr( $field[0] ); ?>">
                    <label for="<?php echo esc_attr( $prefix . '-' . $key ); ?>"><?php echo esc_html( __( $field[1], 'affiliate-engine' ) ); ?><?php echo $field[4] ? ' *' : ''; ?></label>
                    <input id="<?php echo esc_attr( $prefix . '-' . $key ); ?>" name="<?php echo esc_attr( 'ae_' . $key ); ?>" type="<?php echo esc_attr( $field[2] ); ?>" maxlength="<?php echo esc_attr( $field[3] ); ?>" value="<?php echo esc_attr( $affiliate->$key ?? '' ); ?>" placeholder="<?php echo esc_attr( $field[5] ); ?>" data-ae-required="<?php echo $field[4] ? '1' : '0'; ?>" autocomplete="off" />
                </p>
            <?php endforeach; ?>
            <p class="ae-field"><label for="<?php echo esc_attr( $prefix . '-mobile' ); ?>"><?php esc_html_e( 'Mobile number (required for UPI, optional otherwise)', 'affiliate-engine' ); ?></label>
                <input type="tel" class="ae-payout-mobile" id="<?php echo esc_attr( $prefix . '-mobile' ); ?>" name="ae_mobile_number" maxlength="25" value="<?php echo esc_attr( $affiliate->mobile_number ?? '' ); ?>" autocomplete="tel" />
            </p>
            <p class="ae-field-note"><?php esc_html_e( 'Enter details only for your chosen method. Switching methods clears the previous payout destination. Payments are sent manually by the store. Never enter a password, PIN, OTP or card security code.', 'affiliate-engine' ); ?></p>
        </div>
        <?php
    }

    public static function render_admin_details( $affiliate ) {
        echo '<details class="ae-payout-details"><summary>' . esc_html( self::label( $affiliate ) ) . '</summary>';
        foreach ( self::fields() as $key => $field ) {
            if ( self::method( $affiliate ) === $field[0] && ! empty( $affiliate->$key ) ) {
                echo '<div><strong>' . esc_html( __( $field[1], 'affiliate-engine' ) ) . ':</strong> ' . esc_html( $affiliate->$key ) . '</div>';
            }
        }
        echo '</details>';
    }
}
