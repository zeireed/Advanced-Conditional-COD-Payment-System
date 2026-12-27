<?php
/**
 * Payment summary for orders with an advance payment: order totals (thank you page, My Account,
 * emails and invoice plugins that use WooCommerce's order totals), plus invoice plugins that build
 * their own totals.
 *
 * @package advanced-conditional-cod-payment-system
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The "Due on delivery" fee line that holds the remaining amount, if any.
 *
 * @param WC_Order $order Order.
 * @return WC_Order_Item_Fee|null
 */
function accodps_due_fee_item( $order ) {
    foreach ( $order->get_items( 'fee' ) as $item ) {
        if ( 'yes' === $item->get_meta( '_accodps_due' ) ) {
            return $item;
        }
    }
    return null;
}

/**
 * Whether the order has an advance payment.
 *
 * @param mixed $order Order.
 * @return bool
 */
function accodps_order_has_advance( $order ) {
    return $order instanceof WC_Order && (float) $order->get_meta( '_advance_payment' ) > 0 && (float) $order->get_meta( '_original_order_total' ) > 0;
}

/**
 * Summary rows: label, amount and whether to show it in bold.
 *
 * @param WC_Order $order Order.
 * @return array
 */
function accodps_payment_summary( $order ) {
    $paid = $order->is_paid() || $order->get_date_paid();
    return array(
        'advance' => array(
            'label'  => $paid ? __( 'Paid in advance', 'advanced-conditional-cod-payment-system' ) : __( 'Advance payment', 'advanced-conditional-cod-payment-system' ),
            'amount' => (float) $order->get_meta( '_advance_payment' ),
            'strong' => false,
        ),
        'due'     => array(
            'label'  => __( 'Due on delivery', 'advanced-conditional-cod-payment-system' ),
            'amount' => (float) $order->get_meta( '_remaining_payment' ),
            'strong' => true,
        ),
    );
}

/**
 * Order totals: show the full order value as the order total, followed by the advance paid and the
 * amount due on delivery. The internal "Due on delivery" fee line is left out, the summary explains it.
 *
 * @param array    $rows        Total rows.
 * @param WC_Order $order       Order.
 * @param string   $tax_display Tax display.
 * @return array
 */
function accodps_order_item_totals( $rows, $order, $tax_display = '' ) {
    if ( ! accodps_order_has_advance( $order ) || ! is_array( $rows ) ) {
        return $rows;
    }

    $due = accodps_due_fee_item( $order );
    if ( $due ) {
        unset( $rows[ 'fee_' . $due->get_id() ] );
    }

    $currency = array( 'currency' => $order->get_currency() );
    $result   = array();
    foreach ( $rows as $key => $row ) {
        if ( 'order_total' !== $key ) {
            $result[ $key ] = $row;
            continue;
        }
        $result['order_total'] = array(
            'label' => __( 'Order total:', 'advanced-conditional-cod-payment-system' ),
            'value' => wc_price( (float) $order->get_meta( '_original_order_total' ), $currency ),
        );
        foreach ( accodps_payment_summary( $order ) as $id => $summary ) {
            $value                        = wc_price( $summary['amount'], $currency );
            $result[ 'accodps_' . $id ] = array(
                'label' => $summary['label'] . ':',
                'value' => $summary['strong'] ? '<strong>' . $value . '</strong>' : $value,
            );
        }
    }
    return $result;
}
add_filter( 'woocommerce_get_order_item_totals', 'accodps_order_item_totals', 20, 3 );

/**
 * Orders placed before the "Due on delivery" line existed only had their total changed, which a
 * recalculation (for example saving the order) undoes. Keep their total at the advance amount.
 *
 * @param bool     $and_taxes Whether taxes were recalculated.
 * @param WC_Order $order     Order.
 */
function accodps_keep_advance_total( $and_taxes, $order ) {
    if ( ! accodps_order_has_advance( $order ) || accodps_due_fee_item( $order ) ) {
        return;
    }
    $order->set_total( (float) $order->get_meta( '_advance_payment' ) );
}
add_action( 'woocommerce_order_after_calculate_totals', 'accodps_keep_advance_total', 10, 2 );

/**
 * Challan (PDF Invoice & Packing Slip for WooCommerce): it builds its own totals. Show fees without
 * the "Due on delivery" line, the full order value as the order total and the payment summary.
 *
 * @param array    $totals Rows: CSS key => array( label, formatted value ).
 * @param string   $type   Document type.
 * @param WC_Order $order  Order.
 * @return array
 */
function accodps_challan_totals( $totals, $type, $order ) {
    if ( ! accodps_order_has_advance( $order ) || ! is_array( $totals ) ) {
        return $totals;
    }

    $currency = array( 'currency' => $order->get_currency() );
    $due      = accodps_due_fee_item( $order );
    $fees     = 0.0;
    foreach ( $order->get_items( 'fee' ) as $item ) {
        if ( ! $due || $item->get_id() !== $due->get_id() ) {
            $fees += (float) $item->get_total();
        }
    }

    $result = array();
    foreach ( $totals as $key => $row ) {
        if ( 'fees-label' === $key ) {
            continue;
        }
        if ( 'grand-total-label' === $key ) {
            if ( 0.0 !== $fees ) {
                $result['fees-label'] = array( __( 'Fees', 'advanced-conditional-cod-payment-system' ), wc_price( $fees, $currency ) );
            }
            $result['grand-total-label'] = array( is_array( $row ) && isset( $row[0] ) ? $row[0] : __( 'Order Total', 'advanced-conditional-cod-payment-system' ), wc_price( (float) $order->get_meta( '_original_order_total' ), $currency ) );
            foreach ( accodps_payment_summary( $order ) as $id => $summary ) {
                $value                              = wc_price( $summary['amount'], $currency );
                $result[ 'accodps-' . $id . '-label' ] = array( $summary['label'], $summary['strong'] ? '<strong>' . $value . '</strong>' : $value );
            }
            continue;
        }
        $result[ $key ] = $row;
    }
    return $result;
}
add_filter( 'woo_invoice_order_total', 'accodps_challan_totals', 20, 3 );

/**
 * Social Order Manager for WooCommerce: its invoice prints Subtotal, Delivery, Tax and Total. Show
 * the full order value as the total, followed by the payment summary.
 *
 * @param string   $html  Invoice HTML.
 * @param WC_Order $order Order.
 * @return string
 */
function accodps_wsom_invoice_html( $html, $order ) {
    if ( ! accodps_order_has_advance( $order ) || ! is_string( $html ) ) {
        return $html;
    }

    $start = strpos( $html, '<tr class="total-row">' );
    $end   = false === $start ? false : strpos( $html, '</tr>', $start );
    if ( false === $end ) {
        return $html;
    }
    $end += strlen( '</tr>' );

    $price = function ( $amount ) use ( $order ) {
        if ( class_exists( 'WSOM_Helpers' ) && method_exists( 'WSOM_Helpers', 'format_price' ) ) {
            return WSOM_Helpers::format_price( $amount );
        }
        return wp_strip_all_tags( wc_price( $amount, array( 'currency' => $order->get_currency() ) ) );
    };
    $row = function ( $label, $value ) {
        return '<tr><td style="border:none;"></td><td style="border:none;"><strong>' . esc_html( $label ) . '</strong></td><td class="right">' . $value . '</td></tr>';
    };

    $due  = accodps_due_fee_item( $order );
    $rows = '';
    foreach ( $order->get_items( 'fee' ) as $item ) {
        if ( ! $due || $item->get_id() !== $due->get_id() ) {
            $rows .= $row( $item->get_name() . ':', esc_html( $price( (float) $item->get_total() ) ) );
        }
    }
    $rows .= '<tr class="total-row"><td style="border:none;"></td><td style="padding:10px;"><strong>' . esc_html__( 'ORDER TOTAL:', 'advanced-conditional-cod-payment-system' ) . '</strong></td><td class="right" style="padding:10px;"><strong>' . esc_html( $price( (float) $order->get_meta( '_original_order_total' ) ) ) . '</strong></td></tr>';
    foreach ( accodps_payment_summary( $order ) as $summary ) {
        $value = esc_html( $price( $summary['amount'] ) );
        $rows .= $row( $summary['label'] . ':', $summary['strong'] ? '<strong>' . $value . '</strong>' : $value );
    }

    return substr( $html, 0, $start ) . $rows . substr( $html, $end );
}
add_filter( 'wsom_invoice_html', 'accodps_wsom_invoice_html', 20, 2 );
