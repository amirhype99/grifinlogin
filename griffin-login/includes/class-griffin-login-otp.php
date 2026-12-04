<?php
/**
 * چرخه تولید، ارسال و اعتبارسنجی رمز یک‌بارمصرف.
 *
 * @package GriffinLogin
 */

defined( 'ABSPATH' ) || exit;

class Griffin_Login_OTP {

    /** @var Griffin_Login */
    private $core;

    /** @var Griffin_Login_SMS */
    private $sms;

    /**
     * سازنده.
     *
     * @param Griffin_Login $core هسته.
     */
    public function __construct( $core ) {
        $this->core = $core;
        $this->sms  = new Griffin_Login_SMS( $core );

        add_action( 'wp_ajax_nopriv_griffin_send_otp', array( $this, 'send_otp' ) );
        add_action( 'wp_ajax_griffin_send_otp', array( $this, 'send_otp' ) );
        add_action( 'wp_ajax_nopriv_griffin_verify_otp', array( $this, 'verify_otp' ) );
        add_action( 'wp_ajax_griffin_verify_otp', array( $this, 'verify_otp' ) );
        add_action( 'griffin_login_cleanup', array( $this, 'cleanup' ) );
    }

    /**
     * ارسال کد.
     *
     * @return void
     */
    public function send_otp() {
        Griffin_Login_Security::verify_ajax();

        if ( ! in_array( (string) $this->core->get( 'login_style', 'both' ), array( 'otp', 'both' ), true ) ) {
            Griffin_Login_Security::fail( 'ورود پیامکی غیرفعال است.', 403 );
        }

        $phone = isset( $_POST['phone'] ) ? Griffin_Login_Security::phone( wp_unslash( $_POST['phone'] ) ) : '';
        if ( ! Griffin_Login_Security::valid_phone( $phone ) ) {
            Griffin_Login_Security::fail( 'شماره موبایل را به شکل ۰۹۱۲۱۲۳۴۵۶۷ وارد کنید.', 400 );
        }

        if ( ! Griffin_Login_Security::allow( 'otp_ip', 20, HOUR_IN_SECONDS ) ) {
            Griffin_Login_Security::fail( 'تعداد درخواست کد از این شبکه زیاد است؛ کمی بعد تلاش کنید.', 429 );
        }
        if ( ! Griffin_Login_Security::allow( 'otp_phone', (int) $this->core->get( 'otp_daily_limit', 10 ), DAY_IN_SECONDS, $phone ) ) {
            Griffin_Login_Security::fail( 'سقف ارسال کد برای این شماره در ۲۴ ساعت گذشته پر شده است.', 429 );
        }

        $cooldown = 'griffin_otp_wait_' . md5( $phone );
        if ( get_transient( $cooldown ) ) {
            Griffin_Login_Security::fail( 'کد قبلی هنوز معتبر است؛ چند لحظه صبر کنید.', 429 );
        }

        $length = (int) $this->core->get( 'otp_length', 6 );
        $code   = (string) wp_rand( (int) pow( 10, $length - 1 ), (int) pow( 10, $length ) - 1 );

        $sent = $this->sms->send( $phone, $code );
        if ( is_wp_error( $sent ) ) {
            $this->log_sms( $phone, $code, 'failed', $sent->get_error_message() );
            Griffin_Login_Security::fail( $sent->get_error_message(), 500 );
        }
        $this->log_sms( $phone, $code, 'sent', '' );

        /* آینهٔ کد به کانال‌های پیام‌رسان فعال (تلگرام/بله/ایتا/روبیکا/سروش/واتساپ) */
        if ( $this->core->get( 'otp_mirror_channels', 0 ) && class_exists( 'Griffin_Login_Channels' ) ) {
            Griffin_Login_Channels::broadcast( 'کد تأیید ورود ' . $code . ' برای شماره ' . $phone );
        }

        set_transient(
            'griffin_otp_' . md5( $phone ),
            array(
                'hash'     => wp_hash_password( $code ),
                'created'  => time(),
                'attempts' => 0,
            ),
            (int) $this->core->get( 'otp_expiry', 180 )
        );
        set_transient( $cooldown, 1, (int) $this->core->get( 'otp_resend', 60 ) );

        wp_send_json_success(
            array(
                'message' => 'کد تأیید ارسال شد.',
                'resend'  => (int) $this->core->get( 'otp_resend', 60 ),
            )
        );
    }

    /**
     * ثبت کد ارسال‌شده برای پیگیری مدیر (حداکثر ۵۰ مورد).
     *
     * @param string $phone  شماره.
     * @param string $code   کد.
     * @param string $status وضعیت.
     * @param string $error  خطا.
     * @return void
     */
    private function log_sms( $phone, $code, $status, $error = '' ) {
        $log = get_option( 'griffin_sms_log', array() );
        if ( ! is_array( $log ) ) {
            $log = array();
        }
        $phone = (string) $phone;
        array_unshift(
            $log,
            array(
                'time'     => current_time( 'mysql' ),
                'phone'    => strlen( $phone ) > 7 ? substr( $phone, 0, 4 ) . '***' . substr( $phone, -3 ) : $phone,
                'code'     => (string) $code,
                'provider' => (string) $this->core->get( 'sms_provider', '' ),
                'status'   => $status,
                'error'    => (string) $error,
            )
        );
        update_option( 'griffin_sms_log', array_slice( $log, 0, 50 ), false );
    }

    /**
     * بررسی کد و ورود یا ساخت حساب.
     *
     * @return void
     */
    public function verify_otp() {
        Griffin_Login_Security::verify_ajax();

        $phone = isset( $_POST['phone'] ) ? Griffin_Login_Security::phone( wp_unslash( $_POST['phone'] ) ) : '';
        $code  = ( isset( $_POST['code'] ) && is_string( $_POST['code'] ) ) ? preg_replace( '/[^0-9]/', '', wp_unslash( $_POST['code'] ) ) : '';

        if ( ! Griffin_Login_Security::valid_phone( $phone ) || ! preg_match( '/^[0-9]{4,8}$/', $code ) ) {
            Griffin_Login_Security::fail( 'شماره یا کد واردشده معتبر نیست.', 400 );
        }

        $key     = 'griffin_otp_' . md5( $phone );
        $payload = get_transient( $key );
        if ( ! is_array( $payload ) || empty( $payload['hash'] ) ) {
            Griffin_Login_Security::fail( 'کد منقضی شده است؛ دوباره درخواست کنید.', 400 );
        }

        $payload['attempts'] = isset( $payload['attempts'] ) ? (int) $payload['attempts'] + 1 : 1;
        if ( $payload['attempts'] > 5 ) {
            delete_transient( $key );
            Griffin_Login_Security::fail( 'تعداد تلاش برای این کد بیش از حد مجاز است.', 429 );
        }
        $remaining = max( 1, (int) $this->core->get( 'otp_expiry', 180 ) - ( time() - (int) $payload['created'] ) );
        set_transient( $key, $payload, $remaining );

        if ( ! wp_check_password( $code, $payload['hash'] ) ) {
            Griffin_Login_Security::fail( 'کد تأیید اشتباه است.', 400 );
        }
        delete_transient( $key );

        $found = get_users(
            array(
                'meta_key'   => 'griffin_phone',
                'meta_value' => $phone,
                'number'     => 1,
            )
        );

        if ( ! empty( $found ) ) {
            $user = $found[0];
        } else {
            $role = $this->core->get( 'register_role', 'customer' );
            if ( ! get_role( $role ) ) {
                $role = get_option( 'default_role', 'subscriber' );
            }
            $username = 'user_' . substr( md5( $phone ), 0, 10 );
            $i        = 1;
            while ( username_exists( $username ) ) {
                $username = 'user_' . substr( md5( $phone ), 0, 10 ) . '_' . $i;
                $i++;
            }
            $user_id = wp_insert_user(
                array(
                    'user_login'   => $username,
                    'user_pass'    => wp_generate_password( 32, true, true ),
                    'display_name' => $phone,
                    'role'         => $role,
                )
            );
            if ( is_wp_error( $user_id ) ) {
                Griffin_Login_Security::fail( 'ساخت حساب کاربری ناموفق بود.', 500 );
            }
            update_user_meta( $user_id, 'griffin_phone', $phone );
            update_user_meta( $user_id, 'griffin_register_source', 'otp' );
            $user = get_user_by( 'id', $user_id );
        }

        if ( ! $user ) {
            Griffin_Login_Security::fail( 'حساب کاربری یافت نشد.', 500 );
        }

        wp_set_current_user( $user->ID );
        wp_set_auth_cookie( $user->ID, true, is_ssl() );
        Griffin_Login_Security::log( 'otp_login', 'user_id=' . $user->ID );

        wp_send_json_success(
            array(
                'message'  => 'ورود موفق بود.',
                'redirect' => $this->core->redirect_target( 'login' ),
            )
        );
    }

    /**
     * پاک‌سازی دوره‌ای.
     *
     * @return void
     */
    public function cleanup() {
        global $wpdb;
        // حذف transientهای منقضی‌شده افزونه (الگوی استاندارد وردپرس).
        $wpdb->query(
            "DELETE a, b FROM {$wpdb->options} a LEFT JOIN {$wpdb->options} b
             ON b.option_name = REPLACE(a.option_name, '_transient_timeout_', '_transient_')
             WHERE a.option_name LIKE '_transient_timeout_griffin_%'
             AND a.option_value < UNIX_TIMESTAMP()"
        ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
    }
}
