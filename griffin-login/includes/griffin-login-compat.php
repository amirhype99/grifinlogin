<?php
/**
 * سازگاری با ووکامرس (HPOS و بازپرداخت‌ها).
 *
 * مشکل: wc_get_orders() در برخی نسخه‌ها/حالت‌های HPOS علاوه بر سفارش، رکوردهای
 * «بازپرداخت» (OrderRefund) را هم برمی‌گرداند. این اشیاء متدهایی مثل
 * get_billing_first_name() ندارند و صفحه‌ی سفارش‌های داشبورد با خطای مرگبار از کار می‌افتاد.
 *
 * راه‌حل: در صفحه‌های سفارش داشبورد گریفین، نوع کوئری را به shop_order محدود می‌کنیم.
 *
 * @package GriffinLogin
 */

defined( 'ABSPATH' ) || exit;

/**
 * آیا درخواست فعلی صفحه‌ی سفارش‌های داشبورد گریفین است؟
 *
 * @return bool
 */
function griffin_login_is_orders_view() {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : '';
    return in_array( $view, array( 'a-orders', 'a-order' ), true );
}

/**
 * فقط سفارش واقعی (shop_order) را در کوئری سفارش‌ها بیاور.
 *
 * @param array $args آرگومان‌های کوئری.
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
