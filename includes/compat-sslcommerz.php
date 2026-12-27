<?php
/**
 * SSLCommerz Payment Gateway (hosted checkout): on the order pay page it sends the customer to the
 * SSLCommerz payment page with a POST form, which the payment page answers with
 * "405 Method Not Allowed". SSLCommerz expects the customer to be sent to that page as a normal
 * link (GET), so switch that form to GET. Nothing else on the page changes.
 *
 * @package advanced-conditional-cod-payment-system
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Start capturing just before SSLCommerz prints its payment form (it uses the default priority, 10).
function accodps_sslcommerz_receipt_start() {
    ob_start();
}
add_action( 'woocommerce_receipt_sslcommerz', 'accodps_sslcommerz_receipt_start', 1 );

// After it: print the captured output with the payment form's method switched to GET.
function accodps_sslcommerz_receipt_end() {
    $html = ob_get_clean();
    if ( false === $html ) {
        return;
    }
    echo preg_replace( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SSLCommerz's own output, only the form method is changed.
        '/(<form\b[^>]*?)\bmethod=(["\'])post\2([^>]*\bid=(["\'])sslcommerz_payment_form\4)/i',
        '$1method="get"$3',
        $html,
        1
    );
}
add_action( 'woocommerce_receipt_sslcommerz', 'accodps_sslcommerz_receipt_end', 999 );
