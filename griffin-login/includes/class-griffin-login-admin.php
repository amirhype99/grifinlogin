<?php
/**
 * پنل تنظیمات افزونه در پیشخوان وردپرس.
 *
 * @package GriffinLogin
 */

defined( 'ABSPATH' ) || exit;

class Griffin_Login_Admin {

    /** @var Griffin_Login */
    private $core;

    /** @var array کلیدهای فرم جاری — برای ذخیرهٔ درست فرم‌های چندگانه در یک صفحه. */
    private $form_keys = array();

    /**
     * سازنده.
     *
     * @param Griffin_Login $core هسته.
     */
    public function __construct( $core ) {
        $this->core = $core;
        add_action( 'admin_menu', array( $this, 'menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
        add_action( 'admin_post_griffin_clear_events', array( $this, 'clear_events' ) );
        add_action( 'admin_post_griffin_clear_sms_log', array( $this, 'clear_sms_log' ) );
        add_action( 'admin_post_griffin_test_sms', array( $this, 'test_sms' ) );
        add_filter( 'plugin_action_links_' . plugin_basename( GRIFFIN_LOGIN_FILE ), array( $this, 'action_links' ) );
    }

    /**
     * منوی مدیریت.
     *
     * @return void
     */
    public function menu() {
        add_menu_page( 'Griffin Login', 'Griffin Login', 'manage_options', 'griffin-login', array( $this, 'render_overview' ), 'dashicons-shield-alt', 58 );
        add_submenu_page( 'griffin-login', 'داشبورد', 'داشبورد', 'manage_options', 'griffin-login', array( $this, 'render_overview' ) );
        add_submenu_page( 'griffin-login', 'تنظیمات ورود', 'تنظیمات ورود', 'manage_options', 'griffin-login-auth', array( $this, 'render_auth' ) );
        add_submenu_page( 'griffin-login', 'تنظیمات ظاهری و فرم ساز', 'ظاهر و فرم', 'manage_options', 'griffin-login-appearance', array( $this, 'render_form' ) );
        add_submenu_page( 'griffin-login', 'اتصال خودکار', 'تنظیمات اتصال', 'manage_options', 'griffin-login-links', array( $this, 'render_links' ) );
        add_submenu_page( 'griffin-login', 'شبکه‌های اجتماعی', 'شبکه‌های اجتماعی', 'manage_options', 'griffin-login-social', array( $this, 'render_social' ) );
        add_submenu_page( 'griffin-login', 'پیامک و OTP', 'پیامک و OTP', 'manage_options', 'griffin-login-sms', array( $this, 'render_sms' ) );
        add_submenu_page( 'griffin-login', 'درگاه ایمیل', 'درگاه ایمیل', 'manage_options', 'griffin-login-email', array( $this, 'render_email' ) );
        add_submenu_page( 'griffin-login', 'کانال‌های پیام‌رسان', 'کانال‌های پیام‌رسان', 'manage_options', 'griffin-login-channels', array( $this, 'render_channels' ) );
        add_submenu_page( 'griffin-login', 'درگاه‌های پرداخت', 'درگاه‌های پرداخت', 'manage_options', 'griffin-login-pay', array( $this, 'render_pay' ) );
        add_submenu_page( 'griffin-login', 'داشبورد کاربران', 'داشبورد کاربران', 'manage_options', 'griffin-login-dash', array( $this, 'render_dash' ) );
        add_submenu_page( 'griffin-login', 'امنیت و گزارش‌ها', 'امنیت و گزارش‌ها', 'manage_options', 'griffin-login-security', array( $this, 'render_security' ) );
    }

    /**
     * آیتم‌های پنل کنترل با گروه‌بندی — منبع واحد سایدبار.
     *
     * @return array
     */
    private function nav_items() {
        return array(
            array(
                'group' => '',
                'items' => array(
                    array( 'griffin-login', 'داشبورد', 'M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z', 'grid' ),
                    array( 'griffin-login-auth', 'تنظیمات فرم‌ها', 'M12 2a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 12c4.4 0 8 1.8 8 4v2H4v-2c0-2.2 3.6-4 8-4z', 'user' ),
                    array( 'griffin-login-appearance', 'تنظیمات ظاهری و فرم ساز', 'M12 3a9 9 0 0 0 0 18c.8 0 1.5-.7 1.5-1.5 0-.4-.2-.8-.4-1-.2-.3-.4-.6-.4-1 0-.9.7-1.5 1.5-1.5h1.8A5.5 5.5 0 0 0 21 11c0-4.4-4-8-9-8zM6.5 12a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3zm3-4a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3zm5 0a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3zm3 4a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3z', 'palette' ),
                    array( 'griffin-login-links', 'اتصال و آدرس‌ها', 'M10.6 13.4a1 1 0 0 0 1.4 0l4-4a3 3 0 0 0-4.2-4.2l-2 2 1.4 1.4 2-2a1 1 0 1 1 1.4 1.4l-4 4a1 1 0 0 0 0 1.4zm2.8-2.8a1 1 0 0 0-1.4 0l-4 4a3 3 0 1 0 4.2 4.2l2-2-1.4-1.4-2 2a1 1 0 1 1-1.4-1.4l4-4a1 1 0 0 0 0-1.4z', 'link' ),
                ),
            ),
            array(
                'group' => 'درگاه‌ها و احراز هویت',
                'items' => array(
                    array( 'griffin-login-sms', 'درگاه پیامکی', 'M20 4H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h2v3.5L11.5 17H20a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2z', 'sms' ),
                    array( 'griffin-login-email', 'درگاه ایمیل', 'M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 4-8 5-8-5V6l8 5 8-5v2z', 'mail' ),
                    array( 'griffin-login-channels', 'کانال‌های پیام‌رسان', 'M12 2a10 10 0 0 0-8.7 15L2 22l5.2-1.4A10 10 0 1 0 12 2z', 'chat' ),
                    array( 'griffin-login-social', 'شبکه‌های اجتماعی', 'M13 22v-8h3l1-4h-4V7.5c0-1.2.4-2 2-2h2.2V2.1C16.6 2 15.5 2 14.3 2 11 2 9 4 9 7.2V10H6v4h3v8h4z', 'globe' ),
                    array( 'griffin-login-pay', 'درگاه‌های پرداخت اعتباری', 'M21 4H3a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h18a1 1 0 0 0 1-1V5a1 1 0 0 0-1-1zm-1 10h-6a3 3 0 0 1-6 0H4V9h4.1a3 3 0 0 1 5.8 0H20v5z', 'card' ),
                ),
            ),
            array(
                'group' => 'پنل کاربری و امنیت',
                'items' => array(
                    array( 'griffin-login-dash', 'تنظیمات داشبورد (پنل کاربری)', 'M4 4h7v7H4V4zm9 0h7v7h-7V4zM4 13h7v7H4v-7zm9 0h7v7h-7v-7z', 'grid' ),
                    array( 'griffin-login-security', 'امنیت و گزارش‌ها', 'M12 2 4 5v6c0 5.1 3.4 9.4 8 11 4.6-1.6 8-5.9 8-11V5l-8-3zm-1 14-3-3 1.4-1.4L11 13.2l4.6-4.6L17 10l-6 6z', 'shield' ),
                ),
            ),
        );
    }
    /**
     * ثبت تنظیمات.
     *
     * @return void
     */
    public function register_settings() {
        register_setting(
            'griffin_login_group',
            GRIFFIN_LOGIN_OPTION,
            array( $this, 'sanitize_settings' )
        );
    }

    /**
     * کلیدهای هر صفحه (برای جلوگیری از پاک‌شدن تنظیمات صفحات دیگر).
     *
     * @param string $page کلید صفحه.
     * @return array
     */
    public static function page_keys( $page ) {
        $groups = array(
            'appearance' => array_merge(
                array_keys( Griffin_Login::design_defaults() ),
                array(
                    'form_mode', 'form_theme', 'default_form_theme', 'auto_theme', 'brand_mode', 'form_show_aside',
                    'form_title', 'form_register_title', 'form_subtitle', 'form_register_subtitle',
                    'form_login_label', 'form_social_label', 'popup_button_text',
                    'aside_title', 'aside_text', 'aside_image', 'footer_text',
                    'terms_text', 'terms_url', 'show_remember', 'show_terms', 'custom_css',
                    'login_fields', 'register_fields', 'field_config', 'custom_fields',
                    'reg_inherit', 'reg_primary', 'reg_glow', 'reg_radius', 'reg_button_radius', 'reg_font_size',
                )
            ),
            'auth'       => array(
                'login_style', 'reg_style', 'form_show_icons', 'show_remember', 'show_terms',
                'enable_registration', 'auto_login_register', 'register_role',
                'redirect_after_login', 'redirect_after_register',
                'password_policy', 'password_strength', 'password_min', 'password_upper', 'password_number', 'password_symbol',
                'username_rtl', 'register_national_id', 'national_id_required', 'register_birthdate',
                'reset_via_otp', 'country_default', 'country_detect', 'country_allow', 'country_select',
            ),
            'social'     => array(
                'enable_google', 'google_client_id', 'google_client_secret',
                'enable_apple', 'apple_client_id', 'apple_team_id', 'apple_key_id', 'apple_private_key', 'apple_client_secret',
                'enable_github', 'github_client_id', 'github_client_secret',
                'enable_microsoft', 'microsoft_client_id', 'microsoft_client_secret',
                'enable_facebook', 'facebook_client_id', 'facebook_client_secret',
                'enable_twitter', 'twitter_client_id', 'twitter_client_secret',
                'enable_linkedin', 'linkedin_client_id', 'linkedin_client_secret',
                'enable_yahoo', 'yahoo_client_id', 'yahoo_client_secret',
                'enable_discord', 'discord_client_id', 'discord_client_secret',
                'enable_reddit', 'reddit_client_id', 'reddit_client_secret',
                'enable_twitch', 'twitch_client_id', 'twitch_client_secret',
                'enable_wordpress', 'wordpress_client_id', 'wordpress_client_secret',
            ),
            'sms'        => array(
                'sms_provider', 'sms_api_key', 'sms_username', 'sms_password', 'sms_sender', 'sms_pattern', 'sms_endpoint',
                'otp_length', 'otp_expiry', 'otp_resend', 'otp_daily_limit', 'license_otp', 'sms_country_panels',
            ),
            'security'   => array( 'max_login_attempts', 'lockout_minutes', 'replace_wp_login' ),
            'links'      => array( 'link_detect', 'link_mode', 'link_selectors', 'link_floating',
                'link_menu', 'login_slug', 'dashboard_slug', 'login_aliases', 'enable_dashboard' ),
            'dash'       => array( 'dash_wallet', 'dash_tickets', 'dash_partner', 'dash_wishlist', 'dash_downloads', 'dash_marketing', 'dash_primary', 'dash_style', 'dash_link_form', 'dash_layout', 'ticket_email', 'notify_email', 'pro_enable', 'pro_plans', 'pro_products', 'pro_lock_message', 'wallet_withdraw', 'wallet_min_withdraw' ),
            'channels'   => array( 'ch_telegram_on', 'ch_telegram_token', 'ch_telegram_chat', 'ch_bale_on', 'ch_bale_token', 'ch_bale_chat', 'ch_eitaa_on', 'ch_eitaa_token', 'ch_eitaa_chat', 'ch_rubika_on', 'ch_rubika_token', 'ch_rubika_chat', 'ch_soroush_on', 'ch_soroush_token', 'ch_soroush_chat', 'wa_on', 'wa_token', 'wa_phone_id', 'otp_mirror_channels' ),
            'email'      => array( 'email_mode', 'smtp_host', 'smtp_port', 'smtp_enc', 'smtp_user', 'smtp_pass', 'smtp_from', 'smtp_from_name' ),
            'pay'        => array( 'pay_default', 'pay_snapay_on', 'pay_snapay_merchant', 'pay_snapay_key', 'pay_digipay_on', 'pay_digipay_merchant', 'pay_digipay_key', 'pay_torobpay_on', 'pay_torobpay_merchant', 'pay_torobpay_key', 'pay_salampay_on', 'pay_salampay_merchant', 'pay_salampay_key', 'pay_teknopay_on', 'pay_teknopay_merchant', 'pay_teknopay_key', 'pay_tara_on', 'pay_tara_merchant', 'pay_tara_key', 'pay_azkivam_on', 'pay_azkivam_merchant', 'pay_azkivam_key' ),
        );
        return isset( $groups[ $page ] ) ? $groups[ $page ] : array_keys( Griffin_Login::all_defaults() );
    }

    /**
     * لینک‌های سریع در فهرست افزونه‌ها.
     *
     * @param array $links لینک‌های پیش‌فرض.
     * @return array
     */
    public function action_links( $links ) {
        $url = admin_url( 'admin.php?page=griffin-login' );
        array_unshift( $links, '<a href="' . esc_url( $url ) . '">تنظیمات گریفین</a>' );
        return $links;
    }

/**
     * پاک‌سازی تنظیمات فقط برای فیلدهای همان صفحه.
     *
     * @param array $input ورودی فرم.
     * @return array
     */
    public function sanitize_settings( $input ) {
        if ( ! is_array( $input ) ) {
            return $this->core->settings;
        }
        $page  = isset( $_POST['_gl_page'] ) ? sanitize_key( wp_unslash( $_POST['_gl_page'] ) ) : '';
        $keys  = $page ? self::page_keys( $page ) : array_keys( Griffin_Login::all_defaults() );
        $clean = $this->core->settings;
        $base  = Griffin_Login::all_defaults();

        /* هر فرم فقط کلیدهای خودش را ذخیره می‌کند؛ در غیر این صورت ذخیرهٔ یک فرم،
           فیلدهای فرم‌های دیگر همان صفحه را با «خاموش» بازنویسی می‌کرد. */
        $form_keys_raw = isset( $_POST['_gl_keys'] ) ? sanitize_text_field( wp_unslash( $_POST['_gl_keys'] ) ) : '';
        $form_keys     = array_filter( array_map( 'trim', explode( ',', $form_keys_raw ) ) );
        if ( ! empty( $form_keys ) ) {
            $keys = array_values( array_intersect( $keys, $form_keys ) );
        }

        foreach ( $keys as $key ) {
            if ( ! array_key_exists( $key, $base ) ) {
                continue;
            }
            $raw             = array_key_exists( $key, $input ) ? $input[ $key ] : null;
            $old             = isset( $clean[ $key ] ) ? $clean[ $key ] : $base[ $key ];
            $clean[ $key ]   = Griffin_Login::sanitize_value( $key, $raw, $old );
        }
        return $clean;
    }

    /**
     * بارگذاری استایل پیشخوان.
     *
     * @param string $hook شناسه صفحه.
     * @return void
     */
    public function assets( $hook ) {
        if ( false === strpos( $hook, 'griffin-login' ) ) {
            return;
        }
        wp_enqueue_style( 'griffin-login-admin', $this->core->asset( 'css/admin.css' ), array(), GRIFFIN_LOGIN_VERSION );
        wp_enqueue_style( 'griffin-login-panel', $this->core->asset( 'css/panel.css' ), array( 'griffin-login-admin' ), GRIFFIN_LOGIN_VERSION );
        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_media();
        wp_enqueue_script( 'griffin-login-admin', $this->core->asset( 'js/admin.js' ), array( 'jquery', 'wp-color-picker' ), GRIFFIN_LOGIN_VERSION, true );
    }

    /* ---------------------------------------------------------------------
     * اجزای فرم
     * ------------------------------------------------------------------ */

    /**
     * نشان گریفین (SVG طلایی) — بدون فایل تصویری، در هر اندازه‌ای تیز می‌ماند.
     *
     * @return string
     */
    private function griffin_mark() {
        return '<svg viewBox="0 0 64 64" role="img" aria-label="Griffin" xmlns="http://www.w3.org/2000/svg">'
            . '<defs><linearGradient id="glGold" x1="0" y1="0" x2="0.2" y2="1">'
            . '<stop offset="0" stop-color="#FAE3B0"/><stop offset="0.45" stop-color="#D8A84A"/><stop offset="1" stop-color="#9A6A1D"/>'
            . '</linearGradient></defs>'
            . '<circle cx="32" cy="32" r="29.5" fill="none" stroke="url(#glGold)" stroke-width="1.3" opacity="0.4"/>'
            . '<path d="M27 19 L30.5 9.5 L35 18.5 Z" fill="url(#glGold)"/>'
            . '<path d="M33.5 17.5 L39 11 L41 19.5 Z" fill="url(#glGold)" opacity="0.82"/>'
            . '<path d="M24.5 18 C31 15.8 39 19.6 39 27.6 C39 34 34.8 38.2 30 38.2 C24.4 38.2 20 34.2 19.4 28.8 Z" fill="url(#glGold)"/>'
            . '<path d="M19.4 26.2 L8.6 30 L19.4 33.2 Z" fill="url(#glGold)"/>'
            . '<circle cx="28.6" cy="25.6" r="1.85" fill="#3B2809"/>'
            . '<path d="M28.4 38.2 C30.4 45 29.2 50.6 24 55 L40.4 55 C38.2 49.2 38.4 43 36.2 38.2 Z" fill="url(#glGold)" opacity="0.92"/>'
            . '<path d="M42.6 30 Q48 36 46.4 44.4" stroke="url(#glGold)" stroke-width="1.9" fill="none" stroke-linecap="round" opacity="0.9"/>'
            . '<path d="M46.4 34.4 Q51 40.4 49.2 46.6" stroke="url(#glGold)" stroke-width="1.7" fill="none" stroke-linecap="round" opacity="0.6"/>'
            . '</svg>';
    }

    /**
     * سربرگ صفحه.
     *
     * @param string $title       عنوان.
     * @param string $description توضیح.
     * @return void
     */
    private function header( $title, $description = '' ) {
        $current  = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'griffin-login';
        echo '<div class="wrap griffin-admin griffin-panel" dir="rtl">';

        /* ---- سایدبار پنل کنترل ---- */
        echo '<button type="button" class="griffin-burger" aria-label="نمایش فهرست پنل" aria-expanded="false"><span></span><span></span><span></span></button>';
        echo '<aside class="griffin-side">';
        echo '<div class="griffin-brand">';
        echo '<span class="griffin-brand-mark"><img src="' . esc_url( GRIFFIN_LOGIN_URL . 'assets/img/griffin-icon.png' ) . '" alt="Griffin" width="64" height="64" /></span>';
        echo '<span class="griffin-brand-name">گریفین</span>';
        echo '<span class="griffin-brand-ver">v' . esc_html( GRIFFIN_LOGIN_VERSION ) . '</span>';
        echo '</div>';
        echo '<nav class="griffin-nav">';
        foreach ( $this->nav_items() as $group ) {
            echo '<div class="griffin-nav-group"><span class="griffin-nav-title">' . esc_html( $group['group'] ) . '</span>';
            foreach ( $group['items'] as $item ) {
                $active = ( $current === $item[0] ) ? ' is-active' : '';
                echo '<a class="griffin-nav-item' . $active . '" href="' . esc_url( admin_url( 'admin.php?page=' . $item[0] ) ) . '">';
                echo '<svg viewBox="0 0 24 24" width="17" height="17" aria-hidden="true"><path fill="currentColor" d="' . esc_attr( $item[2] ) . '"/></svg>';
                echo '<span>' . esc_html( $item[1] ) . '</span></a>';
            }
            echo '</div>';
        }
        echo '</nav>';
        echo '<div class="griffin-side-foot"><span>توسعه وب لیپ</span></div>';
        echo '</aside>';

        /* ---- ستون اصلی ---- */
        echo '<div class="griffin-main">';
        echo '<div class="griffin-hero"><div><span class="griffin-kicker">GRIFFIN LOGIN · پنل کنترل</span><h1>' . esc_html( $title ) . '</h1>';
        if ( $description ) {
            echo '<p>' . esc_html( $description ) . '</p>';
        }
        echo '</div><span class="griffin-mark">G</span></div>';
        settings_errors();
    }

    /**
     * پابرگ صفحه.
     *
     * @return void
     */
    private function footer() {
        echo '</div></div>'; /* griffin-main + griffin-panel */
    }

    /**
     * آغاز فرم.
     *
     * @param string $page کلید صفحه.
     * @return void
     */
    private function form_start( $page ) {
        $this->form_keys = array();
        echo '<form method="post" action="options.php" class="griffin-card">';
        settings_fields( 'griffin_login_group' );
        echo '<input type="hidden" name="_gl_page" value="' . esc_attr( $page ) . '" />';
        echo '<table class="form-table" role="presentation">';
    }

    /**
     * پایان فرم.
     *
     * @return void
     */
    private function form_end() {
        /* فهرست کلیدهای همین فرم — بدون آن، ذخیرهٔ یک فرم بقیهٔ فرم‌های صفحه را خالی می‌گذاشت. */
        echo '</table>';
        echo '<input type="hidden" name="_gl_keys" value="' . esc_attr( implode( ',', $this->form_keys ) ) . '" />';
        echo '<div class="griffin-actions"><button type="submit" class="button button-primary button-hero">ذخیره تنظیمات</button></div></form>';
    }

    /**
     * آغاز فرم بدون جدول — برای صفحه‌هایی که بخش‌هایشان کارت مستقل هستند.
     *
     * @param string $page کلید صفحه.
     * @return void
     */
    private function form_start_raw( $page ) {
        $this->form_keys = array();
        echo '<form method="post" action="options.php" class="griffin-pageform">';
        settings_fields( 'griffin_login_group' );
        echo '<input type="hidden" name="_gl_page" value="' . esc_attr( $page ) . '" />';
    }

    /**
     * پایان فرم بدون جدول.
     *
     * @return void
     */
    private function form_end_raw() {
        echo '<input type="hidden" name="_gl_keys" value="' . esc_attr( implode( ',', $this->form_keys ) ) . '" />';
        echo '</form>';
    }

    /**
     * یک فیلد.
     *
     * @param string $key         کلید.
     * @param string $label       برچسب.
     * @param string $type        نوع.
     * @param string $description توضیح.
     * @param array  $options     گزینه‌ها.
     * @return void
     */
    private function field( $key, $label, $type = 'text', $description = '', $options = array() ) {
        $value = $this->core->get( $key, '' );
        $name  = GRIFFIN_LOGIN_OPTION . '[' . $key . ']';
        $this->form_keys[] = $key;
        echo '<tr><th scope="row"><label for="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td>';

        if ( 'checkbox' === $type ) {
            echo '<label class="griffin-switch"><input type="checkbox" id="' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="1" ' . checked( $value, 1, false ) . '><span></span></label>';
        } elseif ( 'select' === $type ) {
            echo '<select id="' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '">';
            foreach ( $options as $option => $caption ) {
                echo '<option value="' . esc_attr( $option ) . '" ' . selected( $value, $option, false ) . '>' . esc_html( $caption ) . '</option>';
            }
            echo '</select>';
        } elseif ( 'color' === $type ) {
            echo '<span class="griffin-color-row">';
            echo '<input class="griffin-color" type="text" id="' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" data-default-color="' . esc_attr( $value ) . '" />';
            echo '<span class="griffin-swatch" data-gl-swatch style="background:' . esc_attr( $value ? $value : '#ffffff' ) . '"></span>';
            echo '</span>';
        } elseif ( 'image' === $type ) {
            echo '<span class="griffin-media" data-gl-media>';
            echo '<input class="regular-text griffin-media-url" type="text" id="' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" placeholder="نشانی تصویر" data-gl-media-input />';
            echo '<button type="button" class="button" data-gl-media-pick>انتخاب از کتابخانه</button>';
            echo '<button type="button" class="button button-secondary" data-gl-media-clear' . ( $value ? '' : ' hidden' ) . '>حذف</button>';
            echo '<span class="griffin-media-prev" data-gl-media-prev>' . ( $value ? '<img src="' . esc_url( $value ) . '" alt="" />' : '' ) . '</span>';
            echo '</span>';
        } elseif ( 'textarea' === $type ) {
            echo '<textarea class="large-text code" rows="5" id="' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( (string) $value ) . '</textarea>';
        } elseif ( 'secret' === $type ) {
            echo '<input class="regular-text" type="password" autocomplete="new-password" id="' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="" placeholder="' . ( $value ? 'ذخیره شده — برای تغییر مقدار جدید وارد کنید' : '' ) . '" />';
            if ( $value ) {
                echo '<p class="description griffin-ok">✓ مقدار ذخیره شده است.</p>';
            }
        } else {
            $input_type = in_array( $type, array( 'number', 'url', 'email', 'tel' ), true ) ? $type : 'text';
            echo '<input class="regular-text" type="' . esc_attr( $input_type ) . '" id="' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" />';
        }

        if ( $description ) {
            echo '<p class="description">' . wp_kses_post( $description ) . '</p>';
        }
        echo '</td></tr>';
    }

    /* ---------------------------------------------------------------------
     * صفحات
     * ------------------------------------------------------------------ */

    /** نمای کلی. */
    public function render_overview() {
        $this->header( 'داشبورد Griffin Login', 'وضعیت کلی سامانه ورود، ثبت‌نام و داشبورد کاربران.' );

        $count     = count_users();
        $events    = get_option( 'griffin_login_events', array() );
        $providers = array();
        foreach ( array( 'google' => 'گوگل', 'apple' => 'اپل', 'github' => 'گیت‌هاب', 'microsoft' => 'مایکروسافت' ) as $key => $label ) {
            if ( $this->core->get( 'enable_' . $key ) && $this->core->get( $key . '_client_id' ) ) {
                $providers[] = $label;
            }
        }

        echo '<div class="griffin-stats">';
        echo '<div><strong>' . esc_html( number_format_i18n( isset( $count['total_users'] ) ? $count['total_users'] : 0 ) ) . '</strong><span>کاربران سایت</span></div>';
        echo '<div><strong>' . esc_html( number_format_i18n( count( (array) $events ) ) ) . '</strong><span>رخداد ثبت‌شده</span></div>';
        echo '<div><strong>' . esc_html( $providers ? implode( '، ', $providers ) : 'فعال نیست' ) . '</strong><span>ورود اجتماعی</span></div>';
        echo '<div><strong>' . esc_html( Griffin_Login_Store::tickets_count() ) . '</strong><span>تیکت ثبت‌شده</span></div>';
        echo '</div>';

        $checks = array(
            array( 'ساختار پیوندهای یکتا', (bool) get_option( 'permalink_structure' ), 'برای آدرس‌های تمیز /griffin-login/ و /dashboard/ لازم است.', admin_url( 'options-permalink.php' ) ),
            array( 'اتصال HTTPS', is_ssl(), 'ورود اجتماعی و پیامک بدون HTTPS امن نیست.', '' ),
            array( 'افزونه ووکامرس', Griffin_Login::has_woocommerce(), 'برای سفارش‌ها، پرداخت‌ها، دانلودها و کوپن‌ها.', admin_url( 'plugins.php' ) ),
            array( 'پشتیبانی OpenSSL (اپل)', extension_loaded( 'openssl' ), 'برای ساخت Client Secret اپل به‌صورت خودکار.', '' ),
        );
        echo '<div class="griffin-card"><h2>وضعیت راه‌اندازی</h2><ul class="griffin-checks">';
        foreach ( $checks as $check ) {
            echo '<li class="' . ( $check[1] ? 'is-ok' : 'is-warn' ) . '"><span class="griffin-dot"></span><strong>' . esc_html( $check[0] ) . '</strong><em>' . esc_html( $check[2] ) . '</em>';
            if ( ! $check[1] && $check[3] ) {
                echo '<a href="' . esc_url( $check[3] ) . '">اصلاح</a>';
            }
            echo '</li>';
        }
        echo '</ul></div>';

        echo '<div class="griffin-card"><h2>شروع سریع</h2><ol class="griffin-steps">';
        echo '<li>یک قالب از صفحه <a href="' . esc_url( admin_url( 'admin.php?page=griffin-login-appearance' ) ) . '">قالب‌ها و ظاهر</a> انتخاب کنید (۱۲ قالب آماده).</li>';
        echo '<li>روش‌های ورود و ثبت‌نام را در <a href="' . esc_url( admin_url( 'admin.php?page=griffin-login-auth' ) ) . '">تنظیمات ورود</a> مشخص کنید.</li>';
        echo '<li>برای فعال‌کردن دکمه‌های ورود قالب، صفحه <a href="' . esc_url( admin_url( 'admin.php?page=griffin-login-links' ) ) . '">اتصال خودکار</a> را تنظیم کنید.</li>';
        echo '<li>کلیدهای OAuth را در <a href="' . esc_url( admin_url( 'admin.php?page=griffin-login-social' ) ) . '">شبکه‌های اجتماعی</a> وارد کنید.</li>';
        echo '<li>داشبورد کاربران از <a href="' . esc_url( $this->core->dashboard_url() ) . '" target="_blank">' . esc_html( $this->core->dashboard_url() ) . '</a> در دسترس است.</li>';
        echo '</ol></div>';

        echo '<div class="griffin-card"><h2>شورت‌کدها</h2><table class="widefat striped griffin-codes"><tbody>';
        echo '<tr><td><code>[griffin_login]</code></td><td>فرم کامل ورود و ثبت‌نام</td></tr>';
        echo '<tr><td><code>[griffin_login mode="login"]</code></td><td>فقط فرم ورود</td></tr>';
        echo '<tr><td><code>[griffin_register]</code></td><td>فقط فرم ثبت‌نام</td></tr>';
        echo '<tr><td><code>[griffin_login style="aurora"]</code></td><td>فرم با قالب مشخص</td></tr>';
        echo '<tr><td><code>[griffin_login_popup text="ورود"]</code></td><td>دکمه بازکننده پاپ‌آپ</td></tr>';
        echo '<tr><td><code>[griffin_login_button style="link" text="حساب من"]</code></td><td>لینک ورود</td></tr>';
        echo '</tbody></table></div>';

        $this->footer();
    }

    /**
     * برچسب نوع چیدمان قالب.
     *
     * @param string $layout کلید چیدمان.
     * @return string
     */
    private function layout_label( $layout ) {
        $map = array(
            'card'  => 'کارت استاندارد',
            'flat'  => 'بدون کارت',
            'split' => 'دو ستونه',
            'phone' => 'قاب موبایل',
        );
        return isset( $map[ $layout ] ) ? $map[ $layout ] : 'کارت';
    }

    /** تنظیمات فرم: سازندهٔ بصری + توکن‌های طراحی (جایگزین قالب‌های آماده). */
public function render_form() {
        $this->header( 'تنظیمات ظاهری و فرم ساز', 'روش ورود، روشن/خاموش کردن بخش‌ها و ترتیب فیلدهای فرم. هر تغییری همین‌جا اعمال می‌شود.' );
        $this->form_start_raw( 'appearance' );
        $this->builder_block();
        echo '<div class="griffin-card">';
        $this->design_block();
        echo '<div class="griffin-actions"><button type="submit" class="button button-primary">ذخیرهٔ ظاهر فرم</button></div>';
        echo '</div>';
        $this->form_end_raw();
        $this->footer();
    }

    /**
     * سیستم ورود و ثبت‌نام — دو تنظیم مستقل، داخل صفحهٔ «تنظیمات ورود».
     * به‌صورت ردیف‌های form-table چاپ می‌شود تا با همان دکمهٔ ذخیرهٔ صفحه ذخیره شود.
     *
     * @return void
     */
    private function method_block() {
        $styles = array(
            'classic' => array( 'رمز عبور', 'ورود با ایمیل/موبایل و رمز عبور. فیلدهایی که در «تنظیمات فرم» چیده‌اید فقط در این حالت اعمال می‌شود.' ),
            'otp'     => array( 'کد پیامکی (OTP)', 'فقط شمارهٔ موبایل؛ کد به موبایل پیامک می‌شود و تنظیمات فیلدها نادیده گرفته می‌شود.' ),
            'both'    => array( 'هر دو', 'کاربر بین رمز عبور و کد پیامکی انتخاب می‌کند و می‌تواند هر لحظه جابه‌جا شود.' ),
        );

        $login_style = (string) $this->core->get( 'login_style', 'both' );
        $reg_style   = (string) $this->core->get( 'reg_style', 'both' );
        if ( ! isset( $styles[ $login_style ] ) ) {
            $login_style = 'both';
        }
        if ( ! isset( $styles[ $reg_style ] ) ) {
            $reg_style = 'both';
        }
        $this->form_keys[] = 'login_style';
        $this->form_keys[] = 'reg_style';

        foreach ( array( 'login' => array( 'روش ورود', $login_style ), 'reg' => array( 'روش ثبت‌نام', $reg_style ) ) as $group => $conf ) {
            $key  = 'login' === $group ? 'login_style' : 'reg_style';
            $name = GRIFFIN_LOGIN_OPTION . '[' . $key . ']';
            echo '<tr><th scope="row"><label>' . esc_html( $conf[0] ) . '</label></th><td>';
            echo '<div class="griffin-radios">';
            foreach ( $styles as $value => $row ) {
                echo '<label class="griffin-radio"><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" ' . checked( $conf[1], $value, false ) . ' /><span class="griffin-radio-dot"></span><span>' . esc_html( $row[0] ) . '</span></label>';
            }
            echo '</div>';
            $lead = 'login' === $group ? 'ورود کاربران موجود: ' : 'ساخت حساب جدید: ';
            echo '<p class="description"><strong>' . esc_html( $lead ) . '</strong>' . esc_html( $styles[ $conf[1] ][1] ) . '</p>';
            echo '</td></tr>';
        }
    }

/**
     * دکمهٔ ذخیرهٔ داخل هر بخش — همه یک فرم را ثبت می‌کنند.
     *
     * @return void
     */
    private function section_save() {
        echo '</table><div class="griffin-actions"><button type="submit" class="button button-primary">ذخیرهٔ فیلدها</button></div>';
    }

    /** سازندهٔ بصری فیلدها. */
    private function preset_block() {
        $presets = Griffin_Login::design_presets();
        echo '<h2 class="griffin-section-title">شروع سریع (پریست رنگ)</h2>';
        echo '<p class="griffin-hint">اینها فقط مجموعه‌ای از توکن‌های رنگ و گردی هستند؛ با کلیک، فیلدهای پایین پر می‌شوند و بعد از «ذخیره تغییرات» اعمال می‌شوند. هیچ چیز قفل نمی‌شود.</p>';
        echo '<div class="griffin-presets">';
        foreach ( $presets as $key => $preset ) {
            $tokens = isset( $preset['tokens'] ) ? $preset['tokens'] : array();
            $bg     = isset( $tokens['form_page_bg'] ) ? $tokens['form_page_bg'] : '#111111';
            $card   = isset( $tokens['form_card_bg'] ) ? $tokens['form_card_bg'] : '#222222';
            $brand  = isset( $tokens['form_primary'] ) ? $tokens['form_primary'] : '#ff7fff';
            $br     = isset( $tokens['form_radius'] ) ? (int) $tokens['form_radius'] : 16;
            echo '<button type="button" class="griffin-preset" data-gl-preset="' . esc_attr( $key ) . '">';
            echo '<span class="griffin-preset-swatch" style="background:' . esc_attr( $bg ) . '">';
            echo '<span class="griffin-preset-card" style="background:' . esc_attr( $card ) . ';border-radius:' . (int) $br . 'px">';
            echo '<span class="griffin-preset-dot" style="background:' . esc_attr( $brand ) . '"></span>';
            echo '</span></span>';
            echo '<span class="griffin-preset-name">' . esc_html( $preset['label'] ) . '</span>';
            echo '</button>';
        }
        echo '</div>';
        echo '<script>window.GLB_PRESETS = ' . wp_json_encode( $presets ) . ';</script>';
    }

private function builder_block() {
        $catalog = Griffin_Login::field_catalog();
        $types   = array(
            'text'     => 'متن',
            'email'    => 'ایمیل',
            'tel'      => 'شماره موبایل',
            'number'   => 'عدد',
            'password' => 'رمز عبور',
            'textarea' => 'متن چندخطی',
            'select'   => 'انتخابی',
            'checkbox' => 'چک‌باکس',
            'jalali'   => 'تاریخ شمسی',
        );

        echo '<div class="griffin-card">';
        echo '<h2 class="griffin-section-title">تنظیم فیلدهای فرم</h2>';
        echo '<p class="griffin-hint">فیلد را انتخاب کنید، نوع ورودی را تعیین کنید و با + اضافه کنید. برای تغییر ترتیب، دستگیرهٔ سمت راست هر ردیف را بکشید. با ✕ هر فیلد حذف می‌شود.</p>';

        echo '<div class="griffin-bbuilder" data-gl-builder>';
        echo '<div class="griffin-builder-tabs">';
        echo '<button type="button" class="griffin-btab is-active" data-gl-btab="login">فرم ورود</button>';
        echo '<button type="button" class="griffin-btab" data-gl-btab="register">فرم ثبت‌نام</button>';
        echo '</div>';

        foreach ( array( 'login', 'register' ) as $form ) {
            $fields = Griffin_Login::builder_fields( $this->core, $form );
            $used   = wp_list_pluck( $fields, 'key' );
            $avail  = array();
            foreach ( $catalog as $key => $def ) {
                if ( in_array( $form, $def['forms'], true ) && ! in_array( $key, $used, true ) ) {
                    $avail[ $key ] = $def['label'];
                }
            }

            $active = 'login' === $form ? ' is-active' : '';
            echo '<div class="griffin-bpane' . $active . '" data-gl-bpane="' . esc_attr( $form ) . '">';

            /* ردیف افزودن: انتخاب فیلد + نوع ورودی + دکمهٔ + */
            echo '<div class="griffin-badd">';
            echo '<select data-gl-bavail><option value="">— انتخاب فیلد —</option>';
            foreach ( $avail as $key => $label ) {
                echo '<option value="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</option>';
            }
            echo '</select>';
            echo '<select data-gl-bnewtype>';
            foreach ( $types as $t => $tl ) {
                echo '<option value="' . esc_attr( $t ) . '">' . esc_html( $tl ) . '</option>';
            }
            echo '</select>';
            echo '<button type="button" class="button griffin-bplus" data-gl-badd title="افزودن فیلد" aria-label="افزودن فیلد">+</button>';
            echo '</div>';

            echo '<div class="griffin-blist" data-gl-blist="' . esc_attr( $form ) . '">';
            foreach ( $fields as $bf ) {
                $this->builder_row( $bf, $form );
            }
            echo '</div>';

            echo '<div class="griffin-badd griffin-badd-ghost"><button type="button" class="button button-secondary" data-gl-bcustom>+ فیلد دلخواه</button><span class="griffin-hint">برچسب و نوع ورودی را خودتان تعیین می‌کنید.</span></div>';
            echo '</div>';
        }

        /* ورودی‌های پنهان که JS مقدارشان را نگه می‌دارد. */
        $name = GRIFFIN_LOGIN_OPTION;
        foreach ( array( 'login_fields', 'register_fields', 'field_config', 'custom_fields' ) as $hidden ) {
            $this->form_keys[] = $hidden;
            echo '<input type="hidden" name="' . esc_attr( $name . '[' . $hidden . ']' ) . '" data-gl-bstore="' . esc_attr( $hidden ) . '" value="' . esc_attr( (string) $this->core->get( $hidden, '' ) ) . '" />';
        }

        echo '<div class="griffin-bpreview"><div class="griffin-bpreview-bar"><span>پیش‌نمایش زنده <a href="' . esc_url( $this->core->login_url() ) . '?gl_preview=1" target="_blank" rel="noopener">تمام‌صفحه ↗</a></span>';
        echo '<button type="button" class="button button-secondary" data-gl-bpreview-refresh>به‌روزرسانی پیش‌نمایش</button></div>';
        echo '<iframe class="griffin-bpreview-frame" title="پیش‌نمایش فرم" data-gl-bpreview src="' . esc_url( $this->core->login_url() ) . '?gl_preview=1" loading="lazy"></iframe></div>';
        echo '</div></div>';
        echo '<div class="griffin-actions"><button type="submit" class="button button-primary">ذخیرهٔ فیلدها</button></div>';
    }

    /**
     * یک ردیف از فهرست فیلدها.
     *
     * @param array  $bf   تعریف فیلد.
     * @param string $form نام فرم.
     * @return void
     */
    private function builder_row( $bf, $form ) {
        $key    = $bf['key'];
        $custom = ! empty( $bf['custom'] );
        $req    = ! empty( $bf['required'] );

        echo '<div class="griffin-brow" data-gl-brow draggable="true" data-key="' . esc_attr( $key ) . '" data-type="' . esc_attr( $bf['type'] ) . '" data-custom="' . ( $custom ? '1' : '0' ) . '" data-form="' . esc_attr( $form ) . '">';
        echo '<span class="griffin-bgrip" title="کشیدن برای جابه‌جایی" aria-hidden="true">⠿</span>';
        echo '<input class="griffin-blabel" type="text" data-gl-blabel value="' . esc_attr( $bf['label'] ) . '" placeholder="برچسب فیلد" />';
        echo '<input class="griffin-bph" type="text" data-gl-bph value="' . esc_attr( $bf['placeholder'] ) . '" placeholder="متن داخل فیلد" />';
        echo '<label class="griffin-bchk"><input type="checkbox" data-gl-breq value="1" ' . checked( $req, true, false ) . ' /><span class="griffin-bstat">' . ( $req ? 'اجباری' : 'اختیاری' ) . '</span></label>';
        echo '<button type="button" class="griffin-bdel" data-gl-bdel title="حذف فیلد" aria-label="حذف">✕</button>';
        echo '<input type="hidden" data-gl-bwidth value="' . esc_attr( $bf['width'] ) . '" />';

        if ( $custom ) {
            echo '<div class="griffin-bextra"><select data-gl-bctype>';
            foreach ( array( 'text' => 'متن', 'email' => 'ایمیل', 'tel' => 'تلفن', 'number' => 'عدد', 'textarea' => 'چندخطی', 'select' => 'انتخابی', 'checkbox' => 'چک‌باکس', 'jalali' => 'تاریخ شمسی' ) as $t => $tl ) {
                echo '<option value="' . esc_attr( $t ) . '" ' . selected( $bf['type'], $t, false ) . '>' . esc_html( $tl ) . '</option>';
            }
            echo '</select><input class="griffin-bopts" type="text" data-gl-bopts value="' . esc_attr( isset( $bf['options'] ) ? $bf['options'] : '' ) . '" placeholder="گزینه‌ها (هر خط یکی)" /></div>';
        }

        echo '</div>';
    }

    /** توکن‌های طراحی: رنگ، پس‌زمینه، تایپوگرافی، شکل، کنترل‌ها و متن‌ها. */
    private function design_block() {
        $d = Griffin_Login::design_defaults();

        echo '<h2 class="griffin-section-title">رنگ‌ها</h2><table class="form-table" role="presentation">';
        $this->field( 'form_card_bg', 'پس‌زمینهٔ کارت', 'color', 'رنگ زمینهٔ خود فرم.' );
        $this->field( 'form_page_bg', 'پس‌زمینهٔ صفحه', 'color', 'رنگ پشت کارت (در صفحهٔ جداگانه).' );
        $this->field( 'form_primary', 'رنگ اصلی / دکمه', 'color' );
        $this->field( 'form_glow', 'رنگ هاله (Glow)', 'color', 'برای دکمه و حاشیهٔ نئونی.' );
        $this->field( 'form_glow_strength', 'شدت هاله', 'number', 'پیکسل؛ صفر یعنی بدون هاله.' );
        $this->field( 'form_text', 'رنگ متن', 'color' );
        $this->field( 'form_muted', 'رنگ متن کم‌رنگ', 'color', 'توضیحات و برچسب‌های ثانویه.' );
        $this->field( 'form_border', 'رنگ حاشیه', 'color' );
        $this->field( 'form_border_opacity', 'شفافیت حاشیه ٪', 'number' );
        $this->field( 'form_input_bg', 'پس‌زمینهٔ فیلد', 'color' );
        $this->field( 'form_input_text', 'رنگ متن فیلد', 'color' );
        $this->field( 'form_focus', 'رنگ فوکوس', 'color' );
        $this->field( 'form_error', 'رنگ خطا', 'color' );
        $this->field( 'form_success', 'رنگ موفقیت', 'color' );
        echo '</table>';

        echo '<h2 class="griffin-section-title">تصویر پس‌زمینه</h2><table class="form-table" role="presentation">';
        $this->field( 'form_bg_image', 'نشانی تصویر', 'image', 'خالی یعنی بدون تصویر. روی صفحهٔ ورود و ثبت‌نام اعمال می‌شود.' );
        $this->field( 'form_bg_size', 'حالت نمایش', 'select', '', array( 'cover' => 'پوششی (cover)', 'contain' => 'کامل (contain)', 'auto' => 'اندازهٔ اصلی' ) );
        $this->field( 'form_bg_position', 'موقعیت', 'select', '', array( 'center center' => 'وسط', 'top center' => 'بالا وسط', 'bottom center' => 'پایین وسط', 'center right' => 'راست وسط', 'center left' => 'چپ وسط' ) );
        $this->field( 'form_bg_repeat', 'تکرار', 'select', '', array( 'no-repeat' => 'بدون تکرار', 'repeat' => 'تکرار کامل', 'repeat-x' => 'تکرار افقی', 'repeat-y' => 'تکرار عمودی' ) );
        $this->field( 'form_bg_fixed', 'ثابت هنگام اسکرول', 'checkbox' );
        $this->field( 'form_overlay', 'رنگ لایهٔ روی تصویر', 'color', 'برای خوانا ماندن فرم روی تصویر.' );
        $this->field( 'form_overlay_opacity', 'شفافیت لایه ٪', 'number' );
        echo '</table>';

        echo '<h2 class="griffin-section-title">تایپوگرافی</h2><table class="form-table" role="presentation">';
        $this->field( 'form_font', 'فونت', 'select', '', Griffin_Login::font_choices() );
        $this->field( 'form_font_custom', 'فونت دلخواه (CSS)', 'text', 'مثال: <code>"My Font", Tahoma, sans-serif</code> — فقط وقتی فونت روی «دلخواه» باشد.' );
        $this->field( 'form_title_size', 'اندازهٔ عنوان', 'number', 'پیکسل.' );
        $this->field( 'form_title_weight', 'وزن عنوان', 'number', 'مثلاً ۴۰۰ تا ۹۰۰.' );
        $this->field( 'form_title_align', 'چینش عنوان', 'select', '', array( 'right' => 'راست', 'center' => 'وسط', 'left' => 'چپ' ) );
        $this->field( 'form_label_size', 'اندازهٔ برچسب', 'number' );
        $this->field( 'form_label_weight', 'وزن برچسب', 'number' );
        $this->field( 'form_input_size', 'اندازهٔ متن فیلد', 'number' );
        $this->field( 'form_button_size', 'اندازهٔ متن دکمه', 'number' );
        $this->field( 'form_line_height', 'ارتفاع خط (×۱۰)', 'number', 'مثلاً ۱۸ یعنی ۱.۸.' );
        echo '</table>';

        echo '<h2 class="griffin-section-title">شکل و اندازه</h2><table class="form-table" role="presentation">';
        $this->field( 'form_radius', 'گردی کارت', 'number' );
        $this->field( 'form_input_radius', 'گردی فیلد', 'number' );
        $this->field( 'form_button_radius', 'گردی دکمه', 'number' );
        $this->field( 'form_padding', 'فاصلهٔ داخلی کارت', 'number' );
        $this->field( 'form_max_width', 'حداکثر عرض فرم', 'number', 'پیکسل.' );
        $this->field( 'form_gap', 'فاصلهٔ بین فیلدها', 'number' );
        $this->field( 'form_border_width', 'ضخامت حاشیه', 'number' );
        $this->field( 'form_shadow', 'سایهٔ کارت', 'checkbox' );
        echo '</table>';

        echo '<h2 class="griffin-section-title">کنترل‌ها</h2><table class="form-table" role="presentation">';
        $this->field( 'form_input_height', 'ارتفاع فیلد', 'number' );
        $this->field( 'form_input_style', 'سبک فیلد', 'select', '', array( 'boxed' => 'کادردار', 'filled' => 'پرشده (بدون حاشیه)', 'underline' => 'خط زیرین' ) );
        $this->field( 'form_label_pos', 'جای برچسب', 'select', '', array( 'top' => 'بالای فیلد', 'inside' => 'داخل فیلد (placeholder)', 'float' => 'شناور' ) );
        $this->field( 'form_show_icons', 'نمایش آیکون فیلدها', 'checkbox' );
        $this->field( 'form_button_full', 'دکمهٔ تمام‌عرض', 'checkbox' );
        $this->field( 'form_button_style', 'سبک دکمه', 'select', '', array( 'glow' => 'نئونی با هاله', 'solid' => 'تک‌رنگ', 'gradient' => 'گرادیانت', 'outline' => 'حاشیه‌دار' ) );
        $this->field( 'form_social_style', 'سبک دکمه‌های اجتماعی', 'select', '', array( 'outline' => 'حاشیه‌دار', 'solid' => 'تک‌رنگ', 'icons' => 'فقط آیکون', 'soft' => 'نرم' ) );
        $this->field( 'form_show_aside', 'نمایش ستون کناری تبلیغاتی', 'checkbox', 'همراه با عنوان/متن/تصویر ستون کناری در بخش متن‌ها.' );
        echo '</table>';

        echo '<h2 class="griffin-section-title">متن‌ها</h2><table class="form-table" role="presentation">';
        $this->field( 'form_title', 'عنوان فرم ورود' );
        $this->field( 'form_register_title', 'عنوان فرم ثبت‌نام' );
        $this->field( 'form_subtitle', 'زیرعنوان ورود' );
        $this->field( 'form_register_subtitle', 'زیرعنوان ثبت‌نام' );
        $this->field( 'form_login_label', 'برچسب فیلد شناسهٔ ورود' );
        $this->field( 'form_social_label', 'عنوان بخش ورود اجتماعی' );
        $this->field( 'popup_button_text', 'متن دکمهٔ پاپ‌آپ' );
        $this->field( 'aside_title', 'عنوان ستون کناری' );
        $this->field( 'aside_text', 'متن ستون کناری', 'textarea' );
        $this->field( 'aside_image', 'تصویر ستون کناری', 'image' );
        $this->field( 'terms_text', 'متن پذیرش قوانین' );
        $this->field( 'terms_url', 'نشانی قوانین', 'url' );
        $this->field( 'footer_text', 'متن پاورقی فرم' );
        echo '</table>';

        echo '<h2 class="griffin-section-title">CSS دلخواه</h2><table class="form-table" role="presentation">';
        $this->field( 'custom_css', 'CSS اختصاصی', 'textarea', 'بدون تگ <code>&lt;style&gt;</code>. روی همهٔ فرم‌ها اعمال می‌شود و اولویتش از تنظیمات بالاست.' );
        echo '</table>';
    }

    public function render_auth() {
        $this->header( 'تنظیمات ورود و ثبت‌نام', 'روش ورود و ثبت‌نام، نقش کاربران، مسیر بازگشت، سیاست رمز عبور و کشور. ظاهر و فیلدها در «تنظیمات فرم» است.' );
        $this->form_start( 'auth' );
        $this->method_block();

        echo '<tr><th colspan="2"><h2 class="griffin-sub-title">ثبت‌نام و مسیر بازگشت</h2></th></tr>';
        $this->field( 'enable_registration', 'فعال بودن ثبت‌نام', 'checkbox' );
        $this->field( 'auto_login_register', 'ورود خودکار پس از ثبت‌نام', 'checkbox' );
        $this->field( 'register_role', 'نقش کاربران جدید', 'select', '', $this->role_options() );
        $this->field( 'redirect_after_login', 'آدرس انتقال پس از ورود', 'url', 'خالی بگذارید تا به داشبورد کاربر هدایت شود.' );
        $this->field( 'redirect_after_register', 'آدرس انتقال پس از ثبت‌نام', 'url' );

        echo '<tr><th colspan="2"><h2 class="griffin-sub-title">سیاست رمز عبور و اعتبارسنجی</h2></th></tr>';
        $this->field( 'password_policy', 'اعمال سیاست رمز عبور', 'checkbox', 'اگر روشن باشد، رمزهای ضعیف پذیرفته نمی‌شوند (حداقل ۸ کاراکتر و ترکیب حروف و ارقام).' );
        $this->field( 'password_min', 'حداقل تعداد کاراکتر', 'number', 'عدد بین ۶ تا ۳۰.' );
        $this->field( 'password_upper', 'الزام حرف بزرگ انگلیسی (A-Z)', 'checkbox' );
        $this->field( 'password_number', 'الزام عدد', 'checkbox' );
        $this->field( 'password_symbol', 'الزام کاراکتر ویژه (!@#$%)', 'checkbox' );
        $this->field( 'password_strength', 'نمایش نوار قدرت رمز', 'checkbox', 'نوار رنگی «خیلی ضعیف / ضعیف / متوسط / قوی / خیلی قوی» زیر فیلد رمز.' );
        $this->field( 'reset_via_otp', 'بازیابی رمز با کد پیامکی', 'checkbox', 'به‌جای «رمز را فراموش کردم؟» کد پیامکی ارسال می‌شود.' );

        echo '<tr><th colspan="2"><h2 class="griffin-sub-title">کشور و شماره موبایل</h2></th></tr>';
        $countries = array();
        foreach ( Griffin_Login::countries() as $code => $row ) {
            $countries[ $code ] = $row[1] . ( $row[0] ? ' (+' . $row[0] . ')' : '' );
        }
        $this->field( 'country_default', 'کد پیش‌فرض کشور', 'select', 'برای نمایش قالب پیش‌فرض شمارهٔ موبایل.', $countries );
        $this->field( 'country_select', 'انتخاب کد کشور در فرم', 'checkbox', 'انتخاب کشور توسط کاربر در فرم فعال می‌شود.' );
        $this->field( 'country_detect', 'تشخیص کشور از IP بازدیدکننده', 'checkbox', 'با سرویس CDN (مثل Cloudflare) دقیق‌تر کار می‌کند.' );
        $this->field( 'country_allow', 'محدود کردن ثبت‌نام به کشورها', 'text', 'با کد دو حرفی و کاما: <code>IR, AF, IQ</code>. خالی = بدون محدودیت.' );

        $this->form_end();

        echo '<div class="griffin-card"><h2 class="griffin-section-title">یادداشت</h2><ul class="griffin-steps">';
        echo '<li>در حالت «کد پیامکی» فقط شمارهٔ موبایل پرسیده می‌شود؛ فیلدهای دلخواه و ترتیب آن‌ها فقط در حالت «رمز عبور» اعمال می‌شود.</li>';
        echo '<li>در حالت «هر دو» کاربر می‌تواند بین رمز عبور و کد پیامکی جابه‌جا شود.</li>';
        echo '<li>برای چیدن فیلدها، برچسب‌ها و انتخاب تصویر پس‌زمینه به «تنظیمات فرم» بروید.</li>';
        echo '</ul></div>';
        $this->footer();
    }

/** اتصال خودکار. */
    public function render_links() {
        $this->header( 'تنظیمات اتصال', 'اتصال خودکار دکمه‌های ورود قالب، نشانی صفحه ورود و داشبورد، دکمه شناور و آیتم منو.' );

        echo '<div class="griffin-card"><h2>وضعیت فعلی</h2><div class="griffin-inline-stats">';
        echo '<div><span>نشانی صفحه ورود</span><code dir="ltr">' . esc_html( $this->core->login_url() ) . '</code></div>';
        echo '<div><span>نشانی داشبورد</span><code dir="ltr">' . esc_html( $this->core->dashboard_url() ) . '</code></div>';
        echo '<div><span>پیوندهای یکتا</span><strong>' . ( $this->core->pretty_links() ? 'فعال (آدرس‌ها تمیز)' : 'غیرفعال — در تنظیمات وردپرس، پیوندهای یکتا را روی «نام نوشته» بگذارید تا آدرس‌ها تمیز شوند' ) . '</strong></div>';
        echo '</div></div>';

        $this->form_start( 'links' );
        $this->field( 'link_detect', 'تشخیص خودکار دکمه‌های ورود', 'checkbox', 'دکمه‌ها و لینک‌های «ورود»، «ثبت‌نام»، «حساب کاربری» و wp-login را در سربرگ، منوی پایین موبایل و بخش‌های AJAX قالب پیدا می‌کند و به فرم افزونه وصل می‌کند.' );
        $this->field( 'link_mode', 'رفتار پس از کلیک روی دکمه ورود', 'select', '«پاپ‌آپ» فرم را وسط صفحه باز می‌کند؛ «انتقال» کاربر را به صفحه ورود می‌برد؛ «فقط لینک» فقط نشانی لینک را عوض می‌کند و هیچ کاری با کلیک نمی‌کند.', array( 'popup' => 'بازکردن پاپ‌آپ ورود', 'redirect' => 'انتقال به صفحه ورود', 'off' => 'فقط تغییر آدرس لینک (بدون دخالت در کلیک)' ) );
        $this->field( 'link_selectors', 'سلکتورهای اضافی (اختیاری)', 'text', 'اگر دکمه‌ای شناسایی نشد، سلکتور CSS آن را با کاما اضافه کنید؛ مثلاً <code>.header-login a, #enter-btn</code>. این سلکتورها به تشخیص خودکار اضافه می‌شوند، جای آن را نمی‌گیرند.' );
        $this->field( 'link_floating', 'دکمه شناور ورود', 'checkbox', 'یک دکمه ثابت کوچک در گوشهٔ صفحه؛ مهمان با کلیک به فرم می‌رسد، کاربر واردشده به داشبورد.' );
        $this->field( 'link_menu', 'افزودن آیتم ورود به منوی سایت', 'checkbox', 'به آخرین منوی ثبت‌شده یک آیتم «ورود / ثبت‌نام» (مهمان) یا «حساب کاربری من» (کاربر) اضافه می‌کند.' );
        $this->field( 'login_slug', 'بخش آخر آدرس صفحه ورود', 'text', 'مثلاً <code>login</code>؛ پس از تغییر، یک‌بار «تنظیمات ← پیوندهای یکتا» را ذخیره کنید.' );
        $this->field( 'login_aliases', 'نام‌های دیگر صفحه ورود (اختیاری)', 'text', 'با کاما جدا کنید؛ مثلاً <code>login,signin,register,signup</code>. این نام‌ها حتی اگر قوانین بازنویسی وردپرس معلق نباشند هم کار می‌کنند و پیوند دستی دکمه ورود هرگز 404 نمی‌شود.' );
        $this->field( 'dashboard_slug', 'بخش آخر آدرس داشبورد', 'text', 'مثلاً <code>dashboard</code>.' );
        $this->field( 'enable_dashboard', 'فعال بودن داشبورد کاربران', 'checkbox' );
        $this->form_end();

        echo '<div class="griffin-card"><h2>چطور کار می‌کند؟</h2><ol class="griffin-steps">';
        echo '<li>اسکریپت افزونه همه لینک‌ها را بررسی می‌کند: <code>wp-login.php</code>، <code>/my-account</code>، لینک‌هایی با متن «ورود»، «ثبت‌نام»، «حساب کاربری»، منوهای پایین موبایل (<code>mobile-nav</code>، <code>bottom-nav</code>) و سلکتورهای دلخواه شما.</li>';
        echo '<li>لینک‌های خروج، سبد خرید، تسویه حساب و بازیابی رمز نادیده گرفته می‌شوند.</li>';
        echo '<li>اگر جاوااسکریپت قالب روی دکمه preventDefault کند، افزونه با شنوندهٔ اولویت‌دار کلیک را خودش مدیریت می‌کند؛ برای همین دکمهٔ منوی پایین موبایل همیشه کار می‌کند.</li>';
        echo '<li>محتواهایی که با AJAX یا اسلایدر بعداً اضافه می‌شوند هم به‌صورت خودکار شناسایی می‌شوند.</li>';
        echo '<li>برای اتصال دقیق یک دکمهٔ خاص، به آن ویژگی <code>data-griffin-login</code> بدهید یا از سلکتورهای اضافی بالا استفاده کنید.</li>';
        echo '</ol></div>';
        $this->footer();
    }
public function render_social() {
        $this->header( 'شبکه‌های اجتماعی', 'روی نشان هر سرویس کلیک کنید تا تنظیمات همان سرویس باز شود.' );
        $this->form_start( 'social' );

        $providers = array(
            'google'    => array( 'Google', '#ea4335', 'در Google Cloud Console → Credentials یک OAuth Client ID از نوع Web بسازید.' ),
            'apple'     => array( 'Apple', '#ffffff', 'به حساب Apple Developer (سطح paid) نیاز دارد.' ),
            'github'    => array( 'GitHub', '#ffffff', 'GitHub → Settings → Developer settings → OAuth Apps.' ),
            'microsoft' => array( 'Microsoft', '#00a4ef', 'Azure Portal → App registrations.' ),
            'facebook'  => array( 'Meta (Facebook)', '#1877f2', 'Meta for Developers → Facebook Login (برای ایمیل، دسترسی email لازم است).' ),
            'twitter'   => array( 'X (Twitter)', '#ffffff', 'X Developer Portal → OAuth 2.0 Client.' ),
            'linkedin'  => array( 'LinkedIn', '#0a66c2', 'LinkedIn Developers → Sign In with LinkedIn (OpenID Connect).' ),
            'yahoo'     => array( 'Yahoo', '#6001d2', 'Yahoo Developer Network → Apps.' ),
            'discord'   => array( 'Discord', '#5865f2', 'Discord Developer Portal → OAuth2.' ),
            'reddit'    => array( 'Reddit', '#ff4500', 'reddit.com/prefs/apps → web app.' ),
            'twitch'    => array( 'Twitch', '#9146ff', 'dev.twitch.tv/console → Applications.' ),
            'wordpress' => array( 'WordPress.com', '#21759b', 'developer.wordpress.com/apps → OAuth2 Application.' ),
        );

        /* ---- شبکهٔ نشان‌ها ---- */
        echo '<div class="griffin-card">';
        echo '<h2 class="griffin-section-title">سرویس‌ها</h2>';
        echo '<p class="griffin-hint">نشان هر سرویس را انتخاب کنید؛ تنظیمات مربوط به همان سرویس پایین باز می‌شود. نشان روشن یعنی آن سرویس فعال است.</p>';
        echo '<div class="griffin-socialgrid">';
        foreach ( $providers as $key => $row ) {
            $on    = (int) $this->core->get( 'enable_' . $key, 0 ) ? ' is-on' : '';
            $sel   = 'google' === $key ? ' is-sel' : '';
            $brand = $providers[ $key ][1];
            echo '<button type="button" class="griffin-sic' . $on . $sel . '" style="--b:' . esc_attr( $brand ) . '" data-gl-sic="' . esc_attr( $key ) . '" aria-label="' . esc_attr( $row[0] ) . '">';
            echo Griffin_Login_Form::icon( $key );
            echo '</button>';
        }
        echo '</div></div>';

        /* ---- پنل هر سرویس ---- */
        foreach ( $providers as $key => $row ) {
            $first = 'google' === $key ? ' is-on' : '';
            echo '<div class="griffin-spane' . $first . '" data-gl-spane="' . esc_attr( $key ) . '" style="--b:' . esc_attr( $row[1] ) . '">';
            echo '<div class="griffin-spane-head"><span class="griffin-sdot"></span><strong>' . esc_html( $row[0] ) . '</strong><em>Callback: <code dir="ltr">' . esc_html( Griffin_Login_OAuth::callback_url( $key ) ) . '</code></em></div>';
            echo '<p class="griffin-hint">' . esc_html( $row[2] ) . '</p>';
            echo '<table class="form-table" role="presentation">';
            $this->field( 'enable_' . $key, 'فعال‌سازی ' . $row[0], 'checkbox' );

            if ( 'apple' === $key ) {
                $this->field( 'apple_client_id', 'Services ID', 'text', 'شناسهٔ سرویس (Identifier)؛ مثل <code>ir.example.login</code>.' );
                $this->field( 'apple_team_id', 'Team ID', 'text', 'از صفحهٔ Membership حساب توسعه‌دهنده.' );
                $this->field( 'apple_key_id', 'Key ID', 'text', 'شناسهٔ کلید Sign in with Apple (.p8).' );
                $this->field( 'apple_private_key', 'محتوای کلید .p8', 'textarea', 'کل متن فایل <code>AuthKey_XXXX.p8</code> را بچسبانید؛ Client Secret خودکار ساخته می‌شود.' );
                $this->field( 'apple_client_secret', 'یا Client Secret آماده (JWT)', 'secret', 'اگر کلید خصوصی را وارد نکرده‌اید، JWT ساخته‌شده در پنل اپل را اینجا بگذارید.' );
            } else {
                $this->field( $key . '_client_id', 'Client ID' );
                $this->field( $key . '_client_secret', 'Client Secret', 'secret' );
            }
            echo '</table></div>';
        }

        $this->form_end();

        echo '<div class="griffin-card"><h2 class="griffin-section-title">راهنمای Apple</h2><ol class="griffin-steps">';
        echo '<li>در <a href="https://developer.apple.com/account" target="_blank" rel="noopener">Apple Developer</a> یک App ID بسازید و قابلیت <em>Sign in with Apple</em> را فعال کنید.</li>';
        echo '<li>در بخش Services ID یک شناسه بسازید، دامنهٔ سایت را ثبت و نشانی بازگشت را اضافه کنید.</li>';
        echo '<li>یک کلید (Keys → +) از نوع Sign in with Apple بسازید و فایل <code>.p8</code> را دانلود کنید.</li>';
        echo '<li>Team ID، Key ID، Services ID و محتوای فایل p8 را در تب Apple وارد کنید.</li>';
        echo '</ol></div>';
        $this->footer();
    }

    /** پیامک. */
    public function render_sms() {
        $this->header( 'پیامک و رمز یک‌بارمصرف', 'درگاه پیامک و محدودیت‌های ارسال کد را تنظیم کنید.' );
        $this->form_start( 'sms' );
        $this->field(
            'sms_provider',
            'درگاه پیامکی',
            'select',
            'پارامترها بر اساس قرارداد هر سرویس ارسال می‌شوند.',
            array(
                'kavenegar'   => 'کاوه‌نگار',
                'melipayamak' => 'ملی‌پیامک',
                'farazsms'    => 'فراز اس‌ام‌اس / IPPanel',
                'iranpayamak' => 'ایران پیامک / IPPanel',
                'custom'      => 'پنل اختصاصی (HTTP API)',
            )
        );
        $this->field( 'sms_api_key', 'API Key / توکن', 'secret' );
        $this->field( 'sms_username', 'نام کاربری (در صورت نیاز)' );
        $this->field( 'sms_password', 'رمز عبور (در صورت نیاز)', 'secret' );
        $this->field( 'sms_sender', 'شماره فرستنده' );
        $this->field( 'sms_pattern', 'کد الگو یا متن پیام', 'text', 'برای کاوه‌نگار نام template و برای IPPanel کد الگو. اگر <code>%token%</code> در متن باشد، همان‌جا جایگزین می‌شود.' );
        $this->field( 'sms_endpoint', 'آدرس API اختصاصی', 'url', 'فقط برای درگاه «پنل اختصاصی».' );
        $this->field( 'otp_length', 'طول کد', 'number' );
        $this->field( 'otp_expiry', 'اعتبار کد (ثانیه)', 'number' );
        $this->field( 'otp_resend', 'فاصله ارسال مجدد (ثانیه)', 'number' );
        $this->field( 'otp_daily_limit', 'سقف ارسال روزانه هر شماره', 'number' );
        $this->form_end();

        echo '<div class="griffin-card"><h2>آزمایش سریع</h2><p>برای بررسی اتصال، یک کد آزمایشی به شماره خود ارسال کنید. این عملیات از همان تنظیمات ذخیره‌شده استفاده می‌کند.</p>';
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="griffin-inline-form">';
        wp_nonce_field( 'griffin_test_sms' );
        echo '<input type="hidden" name="action" value="griffin_test_sms" />';
        echo '<input type="tel" name="phone" dir="ltr" placeholder="09121234567" required />';
        echo '<button class="button button-primary" type="submit">ارسال کد آزمایشی</button></form>';
        if ( isset( $_GET['sms_test'] ) ) {
            $state = sanitize_key( wp_unslash( $_GET['sms_test'] ) );
            echo '<p class="' . ( 'ok' === $state ? 'griffin-ok' : 'griffin-bad' ) . '">' . ( 'ok' === $state ? 'کد آزمایشی ارسال شد.' : 'ارسال ناموفق بود؛ تنظیمات درگاه را بررسی کنید.' ) . '</p>';
        }
        echo '</div>';
        $this->footer();
    }

    /** درگاه ایمیل (SMTP). */
    public function render_email() {
        $this->header( 'درگاه ایمیل', 'اگر ایمیل‌های سایت به دست کاربران نمی‌رسد، ارسال را از طریق SMTP انجام دهید.' );
        $this->form_start( 'email' );
        $this->field( 'email_mode', 'روش ارسال', 'select', 'WP Mail از پیکربندی خود وردپرس استفاده می‌کند؛ SMTP مطمئن‌تر است.', array( 'wp' => 'پیش‌فرض وردپرس (WP Mail)', 'smtp' => 'SMTP اختصاصی' ) );
        $this->field( 'smtp_host', 'نشانی سرور SMTP', 'text', 'مثلاً <code>smtp.gmail.com</code> یا <code>mail.example.com</code>.' );
        $this->field( 'smtp_port', 'پورت', 'number', '۴۶۵ با SSL، ۵۸۷ با TLS، ۲۵ بدون رمزنگاری.' );
        $this->field( 'smtp_enc', 'رمزنگاری', 'select', '', array( 'tls' => 'TLS', 'ssl' => 'SSL', 'none' => 'بدون رمزنگاری' ) );
        $this->field( 'smtp_user', 'نام کاربری SMTP', 'text' );
        $this->field( 'smtp_pass', 'رمز عبور SMTP', 'secret' );
        $this->field( 'smtp_from', 'ایمیل فرستنده', 'url', 'مثلاً <code>no-reply@example.com</code> — باید روی سرور مجاز باشد.' );
        $this->field( 'smtp_from_name', 'نام فرستنده', 'text' );
        $this->form_end();
        echo '<div class="griffin-card"><h2>کجا استفاده می‌شود؟</h2><ul class="griffin-list"><li>ایمیل بازیابی رمز عبور</li><li>اعلان تیکت جدید برای مدیر</li><li>همهٔ ایمیل‌های وردپرس و ووکامرس نیز از همین درگاه می‌روند.</li></ul></div>';
        $this->footer();
    }

    /** کانال‌های پیام‌رسان ایرانی. */
    public function render_channels() {
        $this->header( 'کانال‌های پیام‌رسان', 'کد OTP و اعلان‌ها را به بات‌های تلگرام، بله، ایتا، روبیکا، سروش و واتساپ هم بفرستید.' );
        $channels = array(
            'telegram' => array( 'تلگرام', 'توکن بات را از @BotFather بگیرید. Chat ID عددی کاربر/گروه است.' ),
            'bale'     => array( 'بله', 'در بله یک بات بسازید؛ توکن را از ربات سازنده بگیرید.' ),
            'eitaa'    => array( 'ایتا', 'توکن ایتایار (eitanet) و شناسه چت را وارد کنید.' ),
            'rubika'   => array( 'روبیکا', 'توکن بات روبیکا و شناسه چت. در صورت تغییر API از فیلتر griffin_channel_url_rubika استفاده کنید.' ),
            'soroush'  => array( 'سروش', 'توکن بات سروش پلاس و chat_key مقصد.' ),
            'whatsapp' => array( 'واتساپ (Cloud API)', 'توکن دائم Meta Business و Phone Number ID از پنل Meta for Developers.' ),
        );
        foreach ( $channels as $key => $row ) {
            $this->form_start( 'channels' );
            echo '<tr><th colspan="2"><h2 class="griffin-section-title">' . esc_html( $row[0] ) . '</h2><p class="description">' . esc_html( $row[1] ) . '</p></th></tr>';
            $this->field( ( 'whatsapp' === $key ? 'wa_on' : 'ch_' . $key . '_on' ), 'فعال‌سازی ' . $row[0], 'checkbox' );
            if ( 'whatsapp' === $key ) {
                $this->field( 'wa_token', 'توکن دسترسی', 'secret' );
                $this->field( 'wa_phone_id', 'Phone Number ID', 'text' );
            } else {
                $this->field( 'ch_' . $key . '_token', 'توکن بات', 'secret' );
                $this->field( 'ch_' . $key . '_chat', 'شناسه چت مقصد', 'text' );
            }
            $this->form_end();
        }
        $this->form_start( 'channels' );
        $this->field( 'otp_mirror_channels', 'آینهٔ کد OTP در کانال‌ها', 'checkbox', 'علاوه بر پیامک، متن کد تأیید به همهٔ کانال‌های فعال بالا هم فرستاده می‌شود (برای پشتیبان‌گیری از ارسال).' );
        $this->form_end();
        echo '<div class="griffin-card"><h2>نکته</h2><p>کانال‌ها جای درگاه پیامکی را نمی‌گیرند؛ آن‌ها پیام پشتیبان و اعلان هستند. برای ارسال کد به کاربر نهایی، درگاه پیامکی صفحهٔ «درگاه پیامکی» لازم است.</p></div>';
        $this->footer();
    }

    /** درگاه‌های پرداخت ایرانی. */
    public function render_pay() {
        $this->header( 'درگاه‌های پرداخت', 'اعتبارنامهٔ درگاه‌های ایرانی را یک‌جا ذخیره کنید تا شارژ کیف پول و طرح‌ها از آن‌ها استفاده کنند.' );
        $gateways = array(
            'snapay'   => 'اسنپ‌پی (SnapPay)',
            'digipay'  => 'دیجی‌پی (Digipay)',
            'torobpay' => 'ترب‌پی (TorobPay)',
            'salampay' => 'سلام‌پی (SalamPay)',
            'teknopay' => 'تکنوپی (TeknoPay)',
            'tara'     => 'تارا (TARA)',
            'azkivam'  => 'آژکیوم (Azkivam — خریدnow پرداخت اقساطی)',
        );
        foreach ( $gateways as $key => $label ) {
            $this->form_start( 'pay' );
            echo '<tr><th colspan="2"><h2 class="griffin-section-title">' . esc_html( $label ) . '</h2></th></tr>';
            $this->field( 'pay_' . $key . '_on', 'فعال‌سازی ' . $label, 'checkbox' );
            $this->field( 'pay_' . $key . '_merchant', 'شناسه پذیرنده / مرچنت', 'text' );
            $this->field( 'pay_' . $key . '_key', 'کلید API', 'secret' );
            $this->form_end();
        }
        $this->form_start( 'pay' );
        $this->field( 'pay_default', 'درگاه پیش‌فرض شارژ کیف پول', 'select', '', array_merge( array( '' => '— انتخاب نشده —' ), array_combine( array_keys( $gateways ), array_values( $gateways ) ) ) );
        $this->form_end();
        echo '<div class="griffin-card"><h2>وضعیت اتصال</h2><div class="griffin-inline-stats">';
        $core = $this->core;
        foreach ( $gateways as $key => $label ) {
            $on      = $core->get( 'pay_' . $key . '_on', 0 ) && $core->get( 'pay_' . $key . '_merchant', '' );
            $state   = $on ? 'آماده' : 'غیرفعال';
            $cls     = $on ? 'griffin-ok' : '';
            echo '<div><span>' . esc_html( $label ) . '</span><strong class="' . $cls . '">' . esc_html( $state ) . '</strong></div>';
        }
        echo '</div><p class="description">هر سرویس برای تراکنش واقعی به پذیرندگی فعال و قرارداد نیاز دارد. با فعال‌سازی، اطلاعات درگاه در <code>griffin_login_gateways()</code> برای توسعه‌دهنده در دسترس است.</p></div>';
        $this->footer();
    }

    /** داشبورد. */
    public function render_dash() {
        $this->header( 'داشبورد کاربران و مدیر', 'بخش‌های داشبورد، محل نمایش، رنگ و اعلان‌ها را مدیریت کنید.' );
        echo '<div class="griffin-card"><h2>پیش‌نمایش</h2>';
        $loc = 'theme' === $this->core->get( 'dash_layout', 'standalone' ) ? 'داخل قالب سایت (با هدر و فوتر)' : 'صفحه مستقل (بدون سربرگ و پابرگ قالب)';
        echo '<p>داشبورد الان به‌صورت <strong>' . esc_html( $loc ) . '</strong> در نشانی زیر باز می‌شود:</p>';
        echo '<p><code dir="ltr">' . esc_html( $this->core->dashboard_url() ) . '</code> — <a class="button" href="' . esc_url( $this->core->dashboard_url() ) . '" target="_blank">بازکردن داشبورد</a></p>';
        echo '<p class="description">بخش‌های مدیریتی فقط برای نقش‌هایی نمایش داده می‌شود که دسترسی <code>manage_options</code> یا <code>manage_woocommerce</code> دارند.</p></div>';

        $this->form_start( 'dash' );
        $this->field( 'dash_layout', 'محل نمایش داشبورد', 'select', 'در حالت «داخل قالب سایت»، سربرگ و پابرگ قالب بالای داشبورد می‌آید (مثل صفحه حساب کاربری ووکامرس).', array( 'standalone' => 'صفحه مستقل (تمام‌صفحه)', 'theme' => 'داخل قالب سایت (با هدر و فوتر)' ) );
        $this->field( 'dash_link_form', 'هماهنگ با فرم ورود', 'checkbox', 'رنگ، تم روشن/تیره و گردی گوشه‌ها از تنظیمات فرم ورود خوانده می‌شود.' );
        $this->field( 'dash_style', 'ظاهر داشبورد (وقتی هماهنگی خاموش است)', 'select', '', array( 'aurora' => 'آرورا (تیره بنفش)', 'midnight' => 'نیمه‌شب (تیره آبی)', 'light' => 'روشن' ) );
        $this->field( 'dash_primary', 'رنگ اصلی داشبورد (دستی)', 'color' );
        $this->field( 'dash_wallet', 'بخش کیف پول', 'checkbox' );
        $this->field( 'dash_tickets', 'بخش تیکت پشتیبانی', 'checkbox' );
        $this->field( 'dash_partner', 'بخش درخواست همکاری', 'checkbox' );
        $this->field( 'dash_wishlist', 'بخش علاقه‌مندی‌ها', 'checkbox' );
        $this->field( 'dash_downloads', 'بخش دانلودها', 'checkbox' );
        $this->field( 'dash_marketing', 'بخش بازاریابی (مدیر)', 'checkbox' );
        $this->field( 'ticket_email', 'ارسال ایمیل برای تیکت جدید', 'checkbox' );
        $this->field( 'notify_email', 'ایمیل دریافت اعلان‌ها', 'email', 'خالی بگذارید تا ایمیل مدیر سایت استفاده شود.' );
        $this->form_end();

        /* ---------------- اشتراک و کاربر ویژه ---------------- */
        echo '<h2 style="margin:26px 0 6px;font-size:16px">اشتراک و کاربر ویژه (Pro) و کیف پول</h2>';
        $this->form_start( 'dash' );
        $this->field( 'pro_enable', 'فعال بودن سامانه اشتراک', 'checkbox', 'قفل کردن بخش‌های سایت و محصولات برای کاربران عادی و باز کردن برای اشتراک‌گذاران.' );
        $this->field( 'pro_plans', 'نام طرح‌های ویژه', 'text', 'با کاما جدا کنید؛ مثلاً <code>pro,premium,vip</code>. داشتن یکی از این طرح‌ها = کاربر ویژه.' );
        $this->field( 'pro_products', 'محصولات فقط برای ویژه (شناسه‌ها)', 'text', 'شناسه محصولات با کاما؛ کاربران عادی نمی‌توانند آن‌ها را بخرند. مثال: <code>102,215</code>' );
        $this->field( 'pro_lock_message', 'پیام قفل برای کاربران عادی', 'textarea' );
        $this->field( 'wallet_withdraw', 'برداشت از کیف پول', 'checkbox', 'کاربر می‌تواند درخواست برداشت ثبت کند و مدیر آن را تأیید یا رد کند.' );
        $this->field( 'wallet_min_withdraw', 'حداقل مبلغ برداشت (تومان)', 'number' );
        $this->form_end();

        echo '<div class="griffin-card"><h2>بخش‌های داشبورد</h2><div class="griffin-two-col">';
        echo '<div><h3>پنل کاربر</h3><ul class="griffin-list"><li>نمای کلی و آمار</li><li>اطلاعات کاربری</li><li>سفارش‌ها، پرداخت‌ها و دانلودها</li><li>کیف پول و شارژ</li><li>تخفیف‌ها و کد اختصاصی</li><li>لیست علاقه‌مندی‌ها</li><li>تیکت پشتیبانی</li><li>طرح‌ها و اشتراک</li><li>درخواست همکاری</li><li>تنظیمات حساب و خروج</li></ul></div>';
        echo '<div><h3>پنل مدیر</h3><ul class="griffin-list"><li>مدیریت کاربران و نقش‌ها</li><li>مدیریت سفارش‌ها</li><li>پیام‌ها و تیکت‌ها</li><li>تأیید شارژ کیف پول</li><li>تعریف کد تخفیف</li><li>مدیریت طرح‌ها</li><li>بازاریابی و کمپین</li><li>کانال‌ها و اتصال پیام‌رسان</li><li>درخواست‌های همکاری</li><li>گزارش‌ها و رخدادها</li></ul></div>';
        echo '</div></div>';

        echo '<div class="griffin-card"><h2>کدهای ارسال‌شده</h2>';
        $log = get_option( 'griffin_sms_log', array() );
        if ( empty( $log ) || ! is_array( $log ) ) {
            echo '<p class="description">هنوز کدی ارسال نشده است. پس از اولین ارسال، ۵۰ مورد آخر اینجا نمایش داده می‌شود.</p>';
        } else {
            echo '<table class="widefat striped"><thead><tr><th>زمان</th><th>شماره</th><th>کد</th><th>درگاه</th><th>وضعیت</th></tr></thead><tbody>';
            foreach ( array_slice( $log, 0, 30 ) as $row ) {
                $ok = isset( $row['status'] ) && 'sent' === $row['status'];
                echo '<tr><td>' . esc_html( isset( $row['time'] ) ? $row['time'] : '' ) . '</td>';
                echo '<td><code dir="ltr">' . esc_html( isset( $row['phone'] ) ? $row['phone'] : '' ) . '</code></td>';
                echo '<td><code dir="ltr">' . esc_html( isset( $row['code'] ) ? $row['code'] : '' ) . '</code></td>';
                echo '<td>' . esc_html( isset( $row['provider'] ) ? $row['provider'] : '' ) . '</td>';
                echo '<td class="' . ( $ok ? 'griffin-ok' : 'griffin-bad' ) . '">' . ( $ok ? 'ارسال شد' : esc_html( isset( $row['error'] ) && $row['error'] ? $row['error'] : 'ناموفق' ) ) . '</td></tr>';
            }
            echo '</tbody></table>';
            echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="griffin-actions">';
            wp_nonce_field( 'griffin_clear_sms_log' );
            echo '<input type="hidden" name="action" value="griffin_clear_sms_log" />';
            echo '<button class="button" type="submit">پاک کردن فهرست</button></form>';
        }
        echo '</div>';
        $this->footer();
    }

    /** امنیت. */
    public function render_security() {
        $this->header( 'امنیت و گزارش‌ها', 'محدودسازی تلاش‌های ورود و مشاهده رخدادهای سامانه.' );
        $this->form_start( 'security' );
        $this->field( 'max_login_attempts', 'حداکثر تلاش ناموفق', 'number', 'به ازای هر شناسه و IP.' );
        $this->field( 'lockout_minutes', 'مدت قفل (دقیقه)', 'number' );
        $this->field( 'replace_wp_login', 'جایگزینی کامل wp-login.php', 'checkbox', 'با فعال‌سازی، همه لینک‌های ورود وردپرس به فرم افزونه هدایت می‌شوند. پیش از فعال‌سازی یک نسخه پشتیبان بگیرید.' );
        $this->form_end();

        $events = get_option( 'griffin_login_events', array() );
        echo '<div class="griffin-card"><h2>گزارش رخدادها</h2>';
        if ( empty( $events ) || ! is_array( $events ) ) {
            echo '<p>هنوز رخدادی ثبت نشده است.</p>';
        } else {
            echo '<table class="widefat striped"><thead><tr><th>زمان</th><th>رخداد</th><th>شرح</th></tr></thead><tbody>';
            foreach ( array_slice( $events, 0, 60 ) as $event ) {
                echo '<tr><td>' . esc_html( isset( $event['time'] ) ? $event['time'] : '' ) . '</td><td><code>' . esc_html( isset( $event['event'] ) ? $event['event'] : '' ) . '</code></td><td>' . esc_html( isset( $event['detail'] ) ? $event['detail'] : '' ) . '</td></tr>';
            }
            echo '</tbody></table>';
            echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="griffin-actions">';
            wp_nonce_field( 'griffin_clear_events' );
            echo '<input type="hidden" name="action" value="griffin_clear_events" />';
            echo '<button class="button" type="submit">پاک‌کردن گزارش</button></form>';
        }
        echo '</div>';
        $this->footer();
    }

    /* ---------------------------------------------------------------------
     * اکشن‌ها
     * ------------------------------------------------------------------ */

    /**
     * پاک‌کردن گزارش رخدادها.
     *
     * @return void
     */
    public function clear_events() {
        if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'griffin_clear_events' ) ) {
            wp_die( 'دسترسی مجاز نیست.' );
        }
        delete_option( 'griffin_login_events' );
        wp_safe_redirect( admin_url( 'admin.php?page=griffin-login-security' ) );
        exit;
    }

    /**
     * پاک‌کردن فهرست کدهای ارسال‌شده.
     *
     * @return void
     */
    public function clear_sms_log() {
        if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'griffin_clear_sms_log' ) ) {
            wp_die( 'دسترسی مجاز نیست.' );
        }
        delete_option( 'griffin_sms_log' );
        wp_safe_redirect( admin_url( 'admin.php?page=griffin-login-sms' ) );
        exit;
    }

    /**
     * ارسال کد آزمایشی پیامک.
     *
     * @return void
     */
    public function test_sms() {
        if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'griffin_test_sms' ) ) {
            wp_die( 'دسترسی مجاز نیست.' );
        }
        $phone = isset( $_POST['phone'] ) ? Griffin_Login_Security::phone( wp_unslash( $_POST['phone'] ) ) : '';
        $state = 'fail';
        if ( Griffin_Login_Security::valid_phone( $phone ) ) {
            $sms    = new Griffin_Login_SMS( $this->core );
            $result = $sms->send( $phone, '123456' );
            $state  = is_wp_error( $result ) ? 'fail' : 'ok';
            if ( is_wp_error( $result ) ) {
                set_transient( 'griffin_sms_test_error', $result->get_error_message(), 60 );
            }
        }
        wp_safe_redirect( admin_url( 'admin.php?page=griffin-login-sms&sms_test=' . $state ) );
        exit;
    }

    /**
     * گزینه‌های نقش.
     *
     * @return array
     */
    private function role_options() {
        $out = array();
        foreach ( wp_roles()->roles as $key => $role ) {
            $out[ $key ] = $role['name'];
        }
        return $out;
    }
}
