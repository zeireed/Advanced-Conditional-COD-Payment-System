<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Emails show the payment summary in the order totals (see includes/order-summary.php).
// Below the customer details, remind the customer of the amount to pay on delivery.
add_action( 'woocommerce_email_customer_details', 'accodps_add_advance_paid_to_email', 20, 4 );
function accodps_add_advance_paid_to_email( $order, $sent_to_admin, $plain_text, $email ) {
    if ( ! function_exists( 'accodps_order_has_advance' ) || ! accodps_order_has_advance( $order ) ) {
        return;
    }

    $remaining = wc_price( (float) $order->get_meta( '_remaining_payment' ), array( 'currency' => $order->get_currency() ) );
    /* translators: %s: amount due on delivery. */
    $text = sprintf( __( 'Please note: you need to pay the remaining amount of %s on delivery.', 'advanced-conditional-cod-payment-system' ), $remaining );

    if ( $plain_text ) {
        echo "\n" . esc_html( wp_strip_all_tags( html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) ) ) . "\n";
    } else {
        echo '<p style="padding:10px;border:1px solid #ddd;background:#F7F7F7;">' . wp_kses_post( $text ) . '</p>';
    }
}
