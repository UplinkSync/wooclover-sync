<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="wrap">
    <h1>Pending online orders</h1>
    <?php
    if ( ! function_exists( 'wc_get_orders' ) ) {
        echo '<div class="notice notice-warning"><p>WooCommerce not detected. This list requires WooCommerce.</p></div>';
        return;
    }

    // Get recent processing/on-hold orders (limit 50) and filter to online (non-clover) payments.
    $orders = wc_get_orders( array( 'limit' => 50, 'status' => array( 'processing', 'on-hold' ) ) );

    if ( empty( $orders ) ) {
        echo '<p>No pending online orders found.</p>';
        return;
    }

    echo '<table class="widefat fixed striped"><thead><tr><th>Order</th><th>Date</th><th>Customer</th><th>Total</th><th>Payment</th><th>Actions</th></tr></thead><tbody>';

    foreach ( $orders as $order ) {
        // determine if order is in-store (Clover) by meta or payment method
        $is_clover = false;
        if ( $order->get_meta( 'wcs_clover_order' ) ) {
            $is_clover = true;
        } elseif ( method_exists( $order, 'get_payment_method' ) && $order->get_payment_method() === 'clover' ) {
            $is_clover = true;
        } elseif ( $order->get_meta( '_clover_order_id' ) ) {
            $is_clover = true;
        }

        if ( $is_clover ) {
            continue; // skip in-store orders
        }

        $order_link = admin_url( 'post.php?post=' . $order->get_id() . '&action=edit' );
        $date = $order->get_date_created() ? $order->get_date_created()->date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) : '';
        $customer = $order->get_formatted_billing_full_name();
        $total = function_exists( 'wc_price' ) ? wc_price( $order->get_total() ) : esc_html( number_format_i18n( $order->get_total(), 2 ) );
        $payment = method_exists( $order, 'get_payment_method_title' ) ? $order->get_payment_method_title() : $order->get_payment_method();

        printf(
            '<tr><td><a href="%s">#%s</a></td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td><a class="button" href="%s">View</a></td></tr>',
            esc_url( $order_link ),
            esc_html( $order->get_order_number() ),
            esc_html( $date ),
            esc_html( $customer ),
            wp_kses_post( $total ),
            esc_html( $payment ),
            esc_url( $order_link )
        );
    }

    echo '</tbody></table>';
    ?>
</div>
