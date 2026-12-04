<?php
/**
 * توابع امنیتی مشترک: محدودسازی نرخ، ثبت رخداد و کمک‌تابع‌های ورودی.
 *
 * @package GriffinLogin
 */

defined( 'ABSPATH' ) || exit;

class Griffin_Login_Security {

    /**
     * ساخت کلید محدودسازی برای هر IP و عملیات.
     *
     * @param string $scope نوع عملیات.
     * @param string $extra کلید اضافی (مثلاً نام کاربری).
     * @return string
     */
    public static function rate_key( $scope, $extra = '' ) {
        $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
        return 'griffin_rl_' . md5( $scope . '|' . $ip . '|' . $extra );
    }

    /**
     * بررسی و افزایش شمارنده تلاش‌ها.
     *
     * @param string $scope  عملیات.
     * @param int    $limit  سقف تلاش.
     * @param int    $window پنجره برحسب ثانیه.
     * @param string $extra  کلید اضافی.
     * @return bool
     */
    public static function allow( $scope, $limit = 10, $window = HOUR_IN_SECONDS, $extra = '' ) {
        $key   = self::rate_key( $scope, $extra );
        $state = get_transient( $key );
        if ( ! is_array( $state ) || ! isset( $state['count'] ) ) {
            $state = array( 'count' => 0 );
        }
        if ( $state['count'] >= $limit ) {
            return false;
        }
        $state['count']++;
        set_transient( $key, $state, $window );
        return true;
    }

    /**
     * پاک‌کردن شمارنده پس از موفقیت.
     *
     * @param string $scope عملیات.
     * @param string $extra کلید اضافی.
     * @return void
     */
    public static function reset( $scope, $extra = '' ) {
        delete_transient( self::rate_key( $scope, $extra ) );
    }

    /**
     * پاک‌سازی ورودی رشته‌ای.
     *
     * @param mixed $value ورودی.
     * @return string
     */
    public static function clean_text( $value ) {
        return sanitize_text_field( is_scalar( $value ) ? (string) $value : '' );
    }

    /**
     * نرمال‌سازی شماره موبایل ایرانی.
     *
     * @param string $phone ورودی.
     * @return string
     */
    public static function phone( $phone ) {
        $map  = array( '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9' );
        $phone = strtr( (string) $phone, $map );
        $phone = preg_replace( '/[^0-9+]/', '', $phone );
        if ( 0 === strpos( $phone, '+98' ) ) {
            $phone = '0' . substr( $phone, 3 );
        } elseif ( 0 === strpos( $phone, '0098' ) ) {
            $phone = '0' . substr( $phone, 4 );
        } elseif ( 0 === strpos( $phone, '98' ) && strlen( $phone ) > 10 ) {
            $phone = '0' . substr( $phone, 2 );
        } elseif ( 0 === strpos( $phone, '9' ) && 10 === strlen( $phone ) ) {
            $phone = '0' . $phone;
        }
        return $phone;
    }

    /**
     * اعتبار شماره موبایل.
     *
     * @param string $phone شماره نرمال‌شده.
     * @return bool
     */
    public static function valid_phone( $phone ) {
        if ( '' !== $phone && '+' === $phone[0] ) {
            return (bool) preg_match( '/^\+[0-9]{7,15}$/', $phone );
        }
        return (bool) preg_match( '/^09[0-9]{9}$/', $phone );
    }

    /**
     * اعتبار کد ملی ایران (۱۰ رقم + رقم کنترل).
     *
     * @param string $code کد ملی.
     * @return bool
     */
    public static function valid_national_id( $code ) {
        $code = preg_replace( '/[^0-9]/', '', (string) $code );
        if ( 10 !== strlen( $code ) || preg_match( '/^(\d)\1{9}$/', $code ) ) {
            return false;
        }
        $sum = 0;
        for ( $i = 0; $i < 9; $i++ ) {
            $sum += (int) $code[ $i ] * ( 10 - $i );
        }
        $mod     = $sum % 11;
        $control = (int) $code[9];
        return $mod < 2 ? $control === $mod : $control === 11 - $mod;
    }

    /**
     * ثبت رویداد بدون ذخیره اطلاعات حساس یا کد OTP.
     *
     * @param string $event  عنوان رویداد.
     * @param string $detail شرح کوتاه.
     * @return void
     */
    public static function log( $event, $detail = '' ) {
        $items = get_option( 'griffin_login_events', array() );
        if ( ! is_array( $items ) ) {
            $items = array();
        }
        array_unshift(
            $items,
            array(
                'time'   => current_time( 'mysql' ),
                'event'  => sanitize_key( $event ),
                'detail' => sanitize_text_field( $detail ),
            )
        );
        update_option( 'griffin_login_events', array_slice( $items, 0, 150 ), false );
    }

    /**
     * بررسی nonce برای درخواست‌های AJAX.
     *
     * @return void
     */
    public static function verify_ajax() {
        if ( ! check_ajax_referer( 'griffin_login_nonce', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => 'نشست شما منقضی شده است؛ صفحه را تازه کنید.' ), 403 );
        }
    }

    /**
     * پاسخ خطای یکسان برای ورود ناموفق.
     *
     * @param string $message پیام.
     * @param int    $status  کد وضعیت.
     * @return void
     */
    public static function fail( $message, $status = 400 ) {
        wp_send_json_error( array( 'message' => $message ), $status );
    }
}