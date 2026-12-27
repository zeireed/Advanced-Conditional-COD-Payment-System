<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Orders list helper script.
add_action( 'admin_enqueue_scripts', 'accodps_advance_payment_order_total' );
function accodps_advance_payment_order_total( $hook ) {
    if ( 'edit.php' !== $hook && 'woocommerce_page_wc-orders' !== $hook ) {
        return;
    }
    wp_enqueue_script( 'accodps-admin-orders', plugins_url( 'assets/js/wp-admin-scripts.js', ACCODPS_CD_PLUGIN_PATH . 'advanced-conditional-cod-payment-system.php' ), array( 'jquery' ), '1.0.1', true );
}
