<?php
/**
 * Griffin Login: WooCommerce compatibility (HPOS and refunds).
 *
 * Problem: in some WooCommerce / HPOS setups, wc_get_orders() also returns
 * OrderRefund objects. They have no get_billing_first_name(), so the admin
 * orders page crashed with a fatal error.
 *
 * Fix: on Griffin's admin order views only, (1) ask for shop_order only and
 * (2) remove anything that is not a real order from the results.
 *
 * @package GriffinLogin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Is the current request Griffin's admin orders view?
 *
 * @return bool
 */
function griffin_login_is_orders_view() {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : '';
    return in_array( $view, array( 'a-orders', 'a-order' ), true );
}

/**
 * Ask for real orders only.
 *
 * @param array $args Query args.
 * @return array
 */
function griffin_login_orders_only( $args ) {
    if ( ! is_array( $args ) || ! griffin_login_is_orders_view() ) {
        return $args;
    }
    if ( empty( $args['type'] ) ) {
        $args['type'] = 'shop_order';
    }
    return $args;
}
add_filter( 'woocommerce_order_query_args', 'griffin_login_orders_only', 20 );

/**
 * Remove refunds (and anything without billing getters) from results.
 *
 * @param mixed $results Orders array or paginated object.
 * @return mixed
 */
function griffin_login_strip_refunds( $results ) {
    if ( ! griffin_login_is_orders_view() ) {
        return $results;
    }
    $keep = function ( $order ) {
        return is_object( $order ) && method_exists( $order, 'get_billing_first_name' );
    };
    if ( is_object( $results ) && isset( $results->orders ) && is_array( $results->orders ) ) {
        $results->orders = array_values( array_filter( $results->orders, $keep ) );
        return $results;
    }
    if ( is_array( $results ) ) {
        return array_values( array_filter( $results, function ( $order ) use ( $keep ) {
            return ! is_object( $order ) || $keep( $order );
        } ) );
    }
    return $results;
}
add_filter( 'woocommerce_order_query', 'griffin_login_strip_refunds', 20 );
