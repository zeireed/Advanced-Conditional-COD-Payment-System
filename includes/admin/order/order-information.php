<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Advance and remaining amounts in the admin order totals, for orders with an advance payment.
add_action( 'woocommerce_admin_order_totals_after_total', 'accodps_display_custom_order_meta_data_in_admin' );
function accodps_display_custom_order_meta_data_in_admin( $order_id ) {
    $order = wc_get_order( $order_id );
    if ( ! function_exists( 'accodps_order_has_advance' ) || ! accodps_order_has_advance( $order ) ) {
        return;
    }
    $currency = array( 'currency' => $order->get_currency() );
    $rows     = array(
        __( 'Full order value:', 'advanced-conditional-cod-payment-system' ) => (float) $order->get_meta( '_original_order_total' ),
        __( 'Advance payment:', 'advanced-conditional-cod-payment-system' )  => (float) $order->get_meta( '_advance_payment' ),
        __( 'Due on delivery:', 'advanced-conditional-cod-payment-system' )  => (float) $order->get_meta( '_remaining_payment' ),
    );
    foreach ( $rows as $label => $amount ) {
        ?>
        <tr>
            <td class="label"><?php echo esc_html( $label ); ?></td>
            <td width="1%"></td>
            <td class="total"><?php echo wp_kses_post( wc_price( $amount, $currency ) ); ?></td>
        </tr>
        <?php
    }
}
