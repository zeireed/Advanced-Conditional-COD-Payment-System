<?php 

if (!defined('ABSPATH')) {
    exit;
}


// Remove the COD option if match the conditions

add_filter( 'woocommerce_available_payment_gateways', 'accodps_cod_payment_gateway_disabled', 1 );
function accodps_cod_payment_gateway_disabled( $gateways ) {
    global $accodps_adv_min_order_total;
    if(function_exists('WC') && WC()->cart){
        $cart_contents_total = WC()->cart->total;
        if($cart_contents_total > $accodps_adv_min_order_total){
            if ( isset($gateways['cod']) ) {
                unset( $gateways['cod'] );
            }
            
        }
    }
    return $gateways;
}



/**
 * Advance amount for a total, rounded to the store's price decimals.
 *
 * @param float $total Order or cart total.
 * @return float
 */
function accodps_advance_amount( $total ) {
    global $accodps_adv_pay_per;
    $percent = min( 100, max( 0, (float) $accodps_adv_pay_per ) );
    return round( (float) $total * $percent / 100, wc_get_price_decimals() );
}

// Set the order total to the advance amount when the customer ticked the advance payment box.
// The payment gateway then charges only the advance; the rest is paid on delivery.
function accodps_wc_advance_payment_update_order_total( $order ) {
    global $accodps_adv_min_order_total;

    if ( ! isset( $_POST['accodps_payment_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['accodps_payment_nonce'] ) ), 'accodps_process_payment' ) ) {
        return;
    }
    if ( empty( $_POST['advance_payment_checkbox'] ) ) {
        return;
    }

    $order_total = (float) $order->get_total();
    if ( $order_total <= (float) $accodps_adv_min_order_total ) {
        return;
    }

    $advance_amount   = accodps_advance_amount( $order_total );
    $remaining_amount = round( $order_total - $advance_amount, wc_get_price_decimals() );
    if ( $advance_amount <= 0 || $remaining_amount <= 0 ) {
        return;
    }

    // Keep the full order total for the order screen, emails and the thank you page.
    $order->update_meta_data( '_original_order_total', wc_format_decimal( $order_total, wc_get_price_decimals() ) );
    $order->update_meta_data( '_advance_payment', wc_format_decimal( $advance_amount, wc_get_price_decimals() ) );
    $order->update_meta_data( '_remaining_payment', wc_format_decimal( $remaining_amount, wc_get_price_decimals() ) );

    // The remaining amount is a "Due on delivery" line with a negative amount, so the order total is
    // the advance and stays the advance when the order is saved or recalculated.
    $fee = new WC_Order_Item_Fee();
    $fee->set_name( __( 'Due on delivery', 'advanced-conditional-cod-payment-system' ) );
    $fee->set_amount( wc_format_decimal( -$remaining_amount, wc_get_price_decimals() ) );
    $fee->set_total( wc_format_decimal( -$remaining_amount, wc_get_price_decimals() ) );
    $fee->set_tax_status( 'none' );
    $fee->set_total_tax( 0 );
    $fee->set_taxes( array() );
    $fee->add_meta_data( '_accodps_due', 'yes', true );
    $order->add_item( $fee );

    // The amount the customer pays now.
    $order->set_total( $advance_amount );
}
add_action( 'woocommerce_checkout_create_order', 'accodps_wc_advance_payment_update_order_total', 20 );

// Order note with the split, once the order exists.
function accodps_wc_advance_payment_order_note( $order_id, $posted_data, $order ) {
    if ( ! $order instanceof WC_Order || ! $order->get_meta( '_advance_payment' ) ) {
        return;
    }
    $price = function ( $amount ) use ( $order ) {
        return trim( html_entity_decode( wp_strip_all_tags( wc_price( $amount, array( 'currency' => $order->get_currency() ) ) ), ENT_QUOTES, 'UTF-8' ), " \xC2\xA0" );
    };
    $order->add_order_note(
        sprintf(
            /* translators: 1: order total, 2: advance amount, 3: remaining amount. */
            __( 'Advance payment: order total %1$s, paid in advance %2$s, due on delivery %3$s.', 'advanced-conditional-cod-payment-system' ),
            $price( $order->get_meta( '_original_order_total' ) ),
            $price( $order->get_meta( '_advance_payment' ) ),
            $price( $order->get_meta( '_remaining_payment' ) )
        )
    );
}
add_action( 'woocommerce_checkout_order_processed', 'accodps_wc_advance_payment_order_note', 10, 3 );
