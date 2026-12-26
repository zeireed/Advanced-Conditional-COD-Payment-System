<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

    
    
// Handle AJAX request for the checkout: the amounts to show, calculated and formatted
// the same way as the order, so the checkout shows exactly what will be charged.
function accodps_get_order_total() {
    check_ajax_referer( 'wc_advance_payment_nonce', 'nonce' );

    if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
        wp_send_json_error();
    }

    $total     = (float) WC()->cart->get_total( 'edit' );
    $advance   = accodps_advance_amount( $total );
    $remaining = round( $total - $advance, wc_get_price_decimals() );

    wp_send_json_success(
        array(
            'total'     => wc_price( $total ),
            'advance'   => wc_price( $advance ),
            'remaining' => wc_price( $remaining ),
        )
    );
}
add_action('wp_ajax_get_order_total', 'accodps_get_order_total');
add_action('wp_ajax_nopriv_get_order_total', 'accodps_get_order_total');
