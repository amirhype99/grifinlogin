<?php
/**
 * هسته اصلی افزونه: تنظیمات، مسیرها، بارگذاری دارایی‌ها و نصب.
 *
 * @package GriffinLogin
 */

defined( 'ABSPATH' ) || exit;

final class Griffin_Login {

    /** @var Griffin_Login|null */
    private static $instance = null;

    /** @var array تنظیمات جاری */
    public $settings = array();

    /**
     * دریافت نمونه یگانه.
     *
     * @return Griffin_Login
     */
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * سازنده: بارگذاری سرویس‌ها.
     */
    private function __construct() {
        $stored         = get_option( GRIFFIN_LOGIN_OPTION, array() );
        $this->settings = wp_parse_args( is_array( $stored ) ? $stored : array(), self::all_defaults() );

$this->load_dependencies();

        /*
         * هر سرویس فقط وقتی ساخته می‌شود که کلاسش واقعاً بارگذاری شده باشد؛
         * اگر روزی یک فایل در بسته‌بندی جا بیفتد، سایت باید بالا بماند، نه اینکه فاتال بدهد.
         */
        if ( class_exists( 'Griffin_Login_Admin' ) ) {
            new Griffin_Login_Admin( $this );
        }
        if ( class_exists( 'Griffin_Login_Frontend' ) ) {
            new Griffin_Login_Frontend( $this );
        }
        if ( class_exists( 'Griffin_Login_OAuth' ) ) {
            new Griffin_Login_OAuth( $this );
        }
        if ( class_exists( 'Griffin_Login_OTP' ) ) {
            new Griffin_Login_OTP( $this );
        }
        if ( class_exists( 'Griffin_Login_Dashboard' ) ) {
            Griffin_Login_Dashboard::instance( $this );
        }

        add_action( 'init', array( $this, 'load_textdomain' ) );
        add_action( 'init', array( $this, 'register_routes' ) );
        add_filter( 'query_vars', array( $this, 'query_vars' ) );
        add_action( 'template_redirect', array( $this, 'maybe_render_route' ), 0 );
        add_filter( 'template_include', array( $this, 'canvas_template' ), 99 );
        add_action( 'admin_init', array( $this, 'maybe_upgrade' ) );
        add_action( 'wp_head', array( $this, 'print_meta' ), 1 );
        add_action( 'phpmailer_init', array( $this, 'smtp_init' ) );
    }

    /* ---------------------------------------------------------------------
     * مقادیر پیش‌فرض و طرح‌واره تنظیمات
     * ------------------------------------------------------------------ */

    /**
     * مقادیر پیش‌فرض؛ کلیدهای محرمانه عمداً خالی هستند.
     *
     * @return array
     */
    public static function defaults() {
        return array(
            /* زبان و ظاهر */
            'language'                => 'fa',
            'form_mode'               => 'both',
            'form_theme'              => 'both',
            'default_form_theme'      => 'light',
            'auto_theme'              => 1,
            'brand_mode'              => 'logo_text',
            'form_primary'            => '#3155a6',
            'form_text'               => '#172554',
            'form_background'         => '#ffffff',
            'form_focus'              => '#6488dc',
            'form_radius'             => 20,
            'form_title'              => 'ورود به حساب کاربری',
            'form_register_title'     => 'ایجاد حساب کاربری',
            'form_subtitle'           => 'برای ادامه، اطلاعات حساب خود را وارد کنید',
            'form_register_subtitle'  => 'در چند ثانیه حساب کاربری بسازید',
            'form_login_label'        => 'ایمیل، نام کاربری یا موبایل',
            'form_social_label'       => 'یا ادامه با',
            'popup_button_text'       => 'ورود / ثبت‌نام',
            'aside_title'             => 'به خانواده ما بپیوندید',
            'aside_text'              => 'دسترسی سریع به سفارش‌ها، کیف پول و پشتیبانی اختصاصی.',
            'aside_image'             => '',
            'footer_text'             => '',
            'terms_text'              => 'قوانین و مقررات سایت را می‌پذیرم',
            'terms_url'               => '',
            'show_remember'           => 1,
            'show_terms'              => 1,

/* روش‌های ورود */
            'enable_password'         => 1,
            'enable_email'            => 1,
            'enable_phone'            => 1,
            'enable_otp'              => 1,
            'license_otp'             => 0,
            'enable_registration'     => 1,
            'auto_login_register'     => 1,
            'register_role'           => 'customer',
            'redirect_after_login'    => '',
            'redirect_after_register' => '',

            /* رمز عبور و اعتبارسنجی */
            'password_policy'         => 1,
            'password_strength'       => 1,
            'password_min'            => 8,
            'password_upper'          => 1,
            'password_number'         => 1,
            'password_symbol'         => 0,
            'username_rtl'            => 1,
            'register_national_id'    => 0,
            'national_id_required'    => 0,
            'register_birthdate'      => 0,
            'birthdate_required'      => 0,
            'register_postal'         => 0,
            'postal_required'         => 0,
            'register_address'        => 0,
            'address_required'        => 0,
            'register_landline'       => 0,
            'landline_required'       => 0,
            'login_style'             => 'both',
            'reg_style'               => 'both',
            'reset_via_otp'           => 1,

            /* کشور و شماره */
            'country_default'         => 'IR',
            'country_detect'          => 0,
            'country_allow'           => '',
            'country_select'          => 0,
            'sms_country_panels'      => '',

            /* فرم ساز */
            'field_order'             => 'name,username,email,phone,password',
            'custom_fields'           => '',
            'custom_css'              => '',

/* ورود اجتماعی */
            'enable_google'           => 0,
            'google_client_id'        => '',
            'google_client_secret'    => '',
            'enable_apple'            => 0,
            'apple_client_id'         => '',
            'apple_team_id'           => '',
            'apple_key_id'            => '',
            'apple_private_key'       => '',
            'apple_client_secret'     => '',
            'enable_github'           => 0,
            'github_client_id'        => '',
            'github_client_secret'    => '',
            'enable_microsoft'        => 0,
            'microsoft_client_id'     => '',
            'microsoft_client_secret' => '',
            'enable_facebook'         => 0,
            'facebook_client_id'      => '',
            'facebook_client_secret'  => '',
            'enable_twitter'          => 0,
            'twitter_client_id'       => '',
            'twitter_client_secret'   => '',
            'enable_linkedin'         => 0,
            'linkedin_client_id'      => '',
            'linkedin_client_secret'  => '',
            'enable_yahoo'            => 0,
            'yahoo_client_id'         => '',
            'yahoo_client_secret'     => '',
            'enable_discord'          => 0,
            'discord_client_id'       => '',
            'discord_client_secret'   => '',
            'enable_reddit'           => 0,
            'reddit_client_id'        => '',
            'reddit_client_secret'    => '',
            'enable_twitch'           => 0,
            'twitch_client_id'        => '',
            'twitch_client_secret'    => '',
            'enable_wordpress'        => 0,
            'wordpress_client_id'     => '',
            'wordpress_client_secret' => '',

            /* اتصال خودکار دکمه‌های ورود */
            'link_detect'             => 1,
            'link_mode'               => 'popup',
            'link_popup'              => 1,
            'link_selectors'          => '',
            'link_floating'           => 0,
            'link_menu'               => 0,
            'login_slug'              => 'griffin-login',
            'dashboard_slug'          => 'dashboard',
            'login_aliases'           => 'login,signin,register,signup',
            'login_page_id'           => 0,
            'replace_wp_login'        => 0,
            'enable_dashboard'        => 1,

            /* پیامک و OTP */
            'sms_provider'            => 'kavenegar',
            'sms_api_key'             => '',
            'sms_sender'              => '',
            'sms_pattern'             => '',
            'sms_username'            => '',
            'sms_password'            => '',
            'sms_endpoint'            => '',
            'otp_length'              => 6,
            'otp_expiry'              => 180,
            'otp_resend'              => 60,
            'otp_daily_limit'         => 10,

            /* امنیت */
            'max_login_attempts'      => 5,
            'lockout_minutes'         => 15,

/* داشبورد */
            'dash_wallet'             => 1,
            'dash_tickets'            => 1,
            'dash_partner'            => 1,
            'dash_wishlist'           => 1,
            'dash_downloads'          => 1,
            'dash_marketing'          => 1,
            'dash_primary'            => '#6d5efc',
            'dash_style'              => 'aurora',
            'dash_link_form'          => 1,
            'dash_layout'             => 'standalone',
            'ticket_email'            => 1,
            'notify_email'            => '',

            /* کانال‌های پیام‌رسان (بله، تلگرام، ایتا، روبیکا، سروش) و واتساپ */
            'ch_telegram_on'          => 0,
            'ch_telegram_token'       => '',
            'ch_telegram_chat'        => '',
            'ch_bale_on'              => 0,
            'ch_bale_token'           => '',
            'ch_bale_chat'            => '',
            'ch_eitaa_on'             => 0,
            'ch_eitaa_token'          => '',
            'ch_eitaa_chat'           => '',
            'ch_rubika_on'            => 0,
            'ch_rubika_token'         => '',
            'ch_rubika_chat'          => '',
            'ch_soroush_on'           => 0,
            'ch_soroush_token'        => '',
            'ch_soroush_chat'         => '',
            'wa_on'                   => 0,
            'wa_token'                => '',
            'wa_phone_id'             => '',
            'otp_mirror_channels'     => 0,

            /* درگاه ایمیل */
            'email_mode'              => 'wp',
            'smtp_host'               => '',
            'smtp_port'               => 587,
            'smtp_enc'                => 'tls',
            'smtp_user'               => '',
            'smtp_pass'               => '',
            'smtp_from'               => '',
            'smtp_from_name'          => '',

            /* درگاه‌های پرداخت ایرانی */
            'pay_default'             => '',
            'pay_snapay_on'           => 0,
            'pay_snapay_merchant'     => '',
            'pay_snapay_key'          => '',
            'pay_digipay_on'          => 0,
            'pay_digipay_merchant'    => '',
            'pay_digipay_key'         => '',
            'pay_torobpay_on'         => 0,
            'pay_torobpay_merchant'   => '',
            'pay_torobpay_key'        => '',
            'pay_salampay_on'         => 0,
            'pay_salampay_merchant'   => '',
            'pay_salampay_key'        => '',
            'pay_teknopay_on'         => 0,
            'pay_teknopay_merchant'   => '',
            'pay_teknopay_key'        => '',
            'pay_tara_on'             => 0,
            'pay_tara_merchant'       => '',
            'pay_tara_key'            => '',
            'pay_azkivam_on'          => 0,
            'pay_azkivam_merchant'    => '',
            'pay_azkivam_key'         => '',

            /* اشتراک و کاربر ویژه */
            'pro_plans'               => 'pro,premium,vip',
            'pro_products'            => '',
            'pro_lock_message'        => 'این بخش فقط برای کاربران ویژه (Pro) فعال است.',
            'pro_enable'              => 0,

            /* تنظیمات جداگانهٔ فرم ثبت‌نام */
            'reg_inherit'             => 1,
            'reg_primary'             => '#3155a6',
            'reg_radius'              => 20,
            'reg_font_size'           => 14,

            /* برداشت از کیف پول */
            'wallet_withdraw'         => 1,
            'wallet_min_withdraw'     => 50000,

            /* تنظیمات مستقل فرم ثبت‌نام (تکمیلی) */
            'reg_glow'                => '#ff7fff',
            'reg_button_radius'       => 14,

            /* سازندهٔ بصری فرم */
            'form_show_aside'         => 0,
            'login_fields'            => '',
            'register_fields'         => '',
            'field_config'            => '',
        );
    }

    /**
     * همهٔ کلیدهای تنظیمات = مقادیر پایه + توکن‌های طراحی.
     *
     * @return array
     */
    public static function all_defaults() {
        return array_merge( self::defaults(), self::design_defaults() );
    }

    /**
     * کلیدهای بولی.
     *
     * @return array
     */
public static function bool_keys() {
        return array(
            'auto_theme', 'show_remember', 'show_terms',
            'enable_password', 'enable_email', 'enable_phone', 'enable_otp', 'license_otp',
            'enable_registration', 'auto_login_register',
            'enable_google', 'enable_apple', 'enable_github', 'enable_microsoft',
            'enable_facebook', 'enable_twitter', 'enable_linkedin', 'enable_yahoo',
            'enable_discord', 'enable_reddit', 'enable_twitch', 'enable_wordpress',
            'link_detect', 'link_floating', 'link_menu', 'replace_wp_login', 'enable_dashboard',
            'dash_wallet', 'dash_tickets', 'dash_partner', 'dash_wishlist', 'dash_downloads', 'dash_marketing',
            'dash_link_form',
            'password_policy', 'password_strength', 'password_upper', 'password_number', 'password_symbol',
            'username_rtl', 'register_national_id', 'national_id_required', 'register_birthdate',
            'reset_via_otp', 'country_detect', 'country_select',
            'ticket_email',
            'ch_telegram_on', 'ch_bale_on', 'ch_eitaa_on', 'ch_rubika_on', 'ch_soroush_on', 'wa_on',
            'otp_mirror_channels',
            'pay_snapay_on', 'pay_digipay_on', 'pay_torobpay_on', 'pay_salampay_on', 'pay_teknopay_on', 'pay_tara_on', 'pay_azkivam_on',
            'pro_enable', 'reg_inherit', 'wallet_withdraw',
        );
    }

    /**
     * کلیدهای عددی به همراه بازه مجاز.
     *
     * @return array
     */
public static function int_keys() {
        return array(
            'form_radius'        => array( 0, 40, 20 ),
            'password_min'       => array( 6, 32, 8 ),
            'otp_length'         => array( 4, 8, 6 ),
            'otp_expiry'         => array( 60, 900, 180 ),
            'otp_resend'         => array( 30, 600, 60 ),
            'otp_daily_limit'    => array( 1, 50, 10 ),
            'max_login_attempts' => array( 3, 30, 5 ),
            'lockout_minutes'    => array( 1, 1440, 15 ),
            'login_page_id'      => array( 0, PHP_INT_MAX, 0 ),
            'smtp_port'          => array( 1, 65535, 587 ),
            'reg_radius'         => array( 0, 40, 20 ),
            'reg_font_size'      => array( 12, 22, 14 ),
            'wallet_min_withdraw' => array( 1000, PHP_INT_MAX, 50000 ),
        );
    }

    /**
     * کلیدهای رنگ.
     *
     * @return array
     */
    public static function color_keys() {
        return array(
            'form_primary', 'form_text', 'form_background', 'form_focus', 'dash_primary', 'reg_primary',
            'form_card_bg', 'form_page_bg', 'form_glow', 'form_muted', 'form_border', 'form_input_bg',
            'form_input_text', 'form_error', 'form_success', 'form_overlay', 'reg_glow',
        );
    }

    /**
     * کلیدهای محرمانه (اگر خالی بمانند مقدار قبلی حفظ می‌شود).
     *
     * @return array
     */
public static function secret_keys() {
        return array(
            'google_client_secret', 'apple_private_key', 'apple_client_secret',
            'github_client_secret', 'microsoft_client_secret',
            'facebook_client_secret', 'twitter_client_secret', 'linkedin_client_secret', 'yahoo_client_secret',
            'discord_client_secret', 'reddit_client_secret', 'twitch_client_secret', 'wordpress_client_secret',
            'sms_api_key', 'sms_password',
            'ch_telegram_token', 'ch_bale_token', 'ch_eitaa_token', 'ch_rubika_token', 'ch_soroush_token',
            'wa_token', 'smtp_pass',
            'pay_snapay_key', 'pay_digipay_key', 'pay_torobpay_key', 'pay_salampay_key', 'pay_teknopay_key', 'pay_tara_key', 'pay_azkivam_key',
        );
    }

    /**
     * کلیدهای انتخابی محدود.
     *
     * @return array
     */
    public static function enum_keys() {
        return array(
            'form_mode'         => array( 'both', 'login', 'register' ),
            'form_theme'        => array( 'both', 'light', 'dark' ),
            'default_form_theme'=> array( 'light', 'dark' ),
            'brand_mode'        => array( 'logo_text', 'logo_only', 'text_only', 'none' ),
            'form_font'         => array_keys( self::font_choices() ),
            'form_title_align'  => array( 'right', 'center', 'left' ),
            'form_bg_size'      => array( 'cover', 'contain', 'auto' ),
            'form_bg_position'  => array( 'center center', 'top center', 'bottom center', 'center right', 'center left' ),
            'form_bg_repeat'    => array( 'no-repeat', 'repeat', 'repeat-x', 'repeat-y' ),
            'form_input_style'  => array( 'boxed', 'filled', 'underline' ),
            'form_label_pos'    => array( 'top', 'inside', 'float' ),
            'form_button_style' => array( 'glow', 'solid', 'gradient', 'outline' ),
            'form_social_style' => array( 'outline', 'solid', 'icons', 'soft' ),
            'link_mode'         => array( 'popup', 'redirect', 'off' ),
            'login_style'       => array( 'both', 'classic', 'otp' ),
            'reg_style'         => array( 'both', 'classic', 'otp' ),
            'sms_provider'      => array( 'kavenegar', 'melipayamak', 'farazsms', 'iranpayamak', 'ippanel', 'smsir', 'ghasedak', 'custom' ),
            'dash_style'        => array( 'aurora', 'midnight', 'light' ),
            'dash_layout'       => array( 'standalone', 'theme' ),
            'country_default'   => array( 'IR', 'AF', 'IQ', 'TR', 'AE', 'SA', 'DE', 'US', 'CA', 'GB', 'AU', 'SE', 'NL', 'OTHER' ),
            'email_mode'        => array( 'wp', 'smtp' ),
            'smtp_enc'          => array( 'ssl', 'tls', 'none' ),
            'pay_default'       => array( '', 'snapay', 'digipay', 'torobpay', 'salampay', 'teknopay', 'tara', 'azkivam' ),
        );
    }

    /**
     * کلیدهای نشانی و ایمیل.
     *
     * @return array
     */
    public static function url_keys() {
        return array( 'redirect_after_login', 'redirect_after_register', 'terms_url', 'aside_image', 'sms_endpoint', 'smtp_from' );
    }

    /**
     * توکن‌های طراحی فرم — جایگزین کامل قالب‌های آماده.
     *
     * به‌جای انتخاب یکی از چند قالب ثابت، هر جنبهٔ بصری فرم یک توکن مستقل
     * است: رنگ‌ها، تایپوگرافی، شکل، کنترل‌ها و تصویر پس‌زمینه. مقادیر
     * پیش‌فرض، همان ظاهر «نئون» طراحی‌شده در فیگما است (کارت مشکی با
     * هالهٔ صورتی).
     *
     * @return array
     */
    public static function design_defaults() {
        return array(
            /* رنگ‌ها */
            'form_card_bg'         => '#0b0b14',
            'form_page_bg'         => '#05050a',
            'form_primary'         => '#ff7fff',
            'form_glow'            => '#ff7fff',
            'form_glow_strength'   => 26,
            'form_text'            => '#fef7ff',
            'form_muted'           => '#b8b6c0',
            'form_border'          => '#ffffff',
            'form_border_opacity'  => 14,
            'form_input_bg'        => '#14141f',
            'form_input_text'      => '#fef7ff',
            'form_focus'           => '#69e0cd',
            'form_error'           => '#ff6b81',
            'form_success'         => '#69e0cd',
            'form_overlay'         => '#05050a',
            'form_overlay_opacity' => 55,

            /* تصویر پس‌زمینه */
            'form_bg_image'        => '',
            'form_bg_size'         => 'cover',
            'form_bg_position'     => 'center center',
            'form_bg_repeat'       => 'no-repeat',
            'form_bg_fixed'        => 0,

            /* تایپوگرافی */
            'form_font'            => 'vazirmatn',
            'form_font_custom'     => '',
            'form_title_size'      => 26,
            'form_title_weight'    => 800,
            'form_title_align'     => 'center',
            'form_label_size'      => 13,
            'form_label_weight'    => 600,
            'form_input_size'      => 14,
            'form_button_size'     => 15,
            'form_line_height'     => 18,

            /* شکل و اندازه */
            'form_radius'          => 24,
            'form_input_radius'    => 14,
            'form_button_radius'   => 14,
            'form_padding'         => 34,
            'form_max_width'       => 440,
            'form_gap'             => 16,
            'form_border_width'    => 1,
            'form_shadow'          => 1,

            /* کنترل‌ها */
            'form_input_height'    => 48,
            'form_input_style'     => 'boxed',
            'form_label_pos'       => 'top',
            'form_show_icons'      => 1,
            'form_button_full'     => 1,
            'form_button_style'    => 'glow',
            'form_social_style'    => 'outline',
        );
    }

    /**
     * کلیدهایی که عدد صحیح هستند.
     *
     * @return array
     */
    public static function design_int_keys() {
        return array(
            'form_glow_strength', 'form_border_opacity', 'form_overlay_opacity', 'form_bg_fixed',
            'form_title_size', 'form_title_weight', 'form_label_size', 'form_label_weight',
            'form_input_size', 'form_button_size', 'form_line_height', 'form_radius',
            'form_input_radius', 'form_button_radius', 'form_padding', 'form_max_width',
            'form_gap', 'form_border_width', 'form_shadow', 'form_input_height',
            'form_show_icons', 'form_button_full',
        );
    }

    /**
     * فهرست فونت‌های قابل انتخاب.
     *
     * @return array
     */
    public static function font_choices() {
        return array(
            'vazirmatn' => 'وزیرمتن (پیش‌فرض)',
            'estedad'   => 'استعداد',
            'shabnam'   => 'شبنم',
            'system'    => 'فونت سیستم / پوسته',
            'custom'    => 'فونت دلخواه (CSS)',
        );
    }

    /**
     * stack فونت نهایی بر اساس انتخاب کاربر.
     *
     * @param string $key    کلید فونت.
     * @param string $custom مقدار دلخواه.
     * @return string
     */
    public static function font_stack( $key, $custom = '' ) {
        $map = array(
            'vazirmatn' => 'Vazirmatn, "Segoe UI", Tahoma, sans-serif',
            'estedad'   => 'Estedad, Vazirmatn, Tahoma, sans-serif',
            'shabnam'   => 'Shabnam, Vazirmatn, Tahoma, sans-serif',
            'system'    => 'inherit',
        );
        if ( 'custom' === $key && '' !== trim( (string) $custom ) ) {
            return trim( (string) $custom );
        }
        return isset( $map[ $key ] ) ? $map[ $key ] : $map['vazirmatn'];
    }

    /**
     * کاتالوگ فیلدهای سازندهٔ فرم.
     *
     * هر فیلد: برچسب پیش‌فرض، نوع، آیکون و اینکه در کدام فرم موجود است.
     * سازندهٔ بصری از همین فهرست برای ترتیب/نمایش/الزام استفاده می‌کند.
     *
     * @return array
     */
    public static function field_catalog() {
        return array(
            'name'             => array( 'label' => 'نام و نام خانوادگی', 'type' => 'text',     'icon' => 'user',     'forms' => array( 'register' ) ),
            'username'         => array( 'label' => 'نام کاربری',        'type' => 'text',     'icon' => 'user',     'forms' => array( 'login', 'register' ) ),
            'email'            => array( 'label' => 'ایمیل',             'type' => 'email',    'icon' => 'mail',     'forms' => array( 'login', 'register' ) ),
            'phone'            => array( 'label' => 'شماره موبایل',      'type' => 'tel',      'icon' => 'phone',    'forms' => array( 'login', 'register' ) ),
            'password'         => array( 'label' => 'رمز عبور',          'type' => 'password', 'icon' => 'lock',     'forms' => array( 'login', 'register' ) ),
            'password_confirm' => array( 'label' => 'تکرار رمز عبور',    'type' => 'password', 'icon' => 'lock',     'forms' => array( 'register' ) ),
            'national_id'      => array( 'label' => 'کد ملی',            'type' => 'text',     'icon' => 'shield',   'forms' => array( 'register' ) ),
            'birthdate'        => array( 'label' => 'تاریخ تولد',        'type' => 'jalali',   'icon' => 'calendar', 'forms' => array( 'register' ) ),
            'postal'           => array( 'label' => 'کد پستی',           'type' => 'text',     'icon' => 'pin',      'forms' => array( 'register' ) ),
            'address'          => array( 'label' => 'نشانی',             'type' => 'textarea', 'icon' => 'pin',      'forms' => array( 'register' ) ),
            'landline'         => array( 'label' => 'تلفن ثابت',         'type' => 'tel',      'icon' => 'phone',    'forms' => array( 'register' ) ),
            'remember'         => array( 'label' => 'مرا به خاطر بسپار', 'type' => 'checkbox', 'icon' => '',         'forms' => array( 'login' ) ),
            'terms'            => array( 'label' => 'پذیرش قوانین',      'type' => 'checkbox', 'icon' => '',         'forms' => array( 'register' ) ),
        );
    }

    /**
     * ترتیب پیش‌فرض فیلدهای هر فرم.
     *
     * @param string $form نام فرم (login|register).
     * @return array
     */
    public static function default_field_order( $form ) {
        $order = array(
            'login'    => array( 'username', 'email', 'phone', 'password', 'remember' ),
            'register' => array( 'name', 'username', 'email', 'phone', 'password', 'password_confirm' ),
        );
        return isset( $order[ $form ] ) ? $order[ $form ] : array();
    }

    /**
     * پیکربندی ذخیره‌شدهٔ سازندهٔ فرم را با مقادیر پیش‌فرض ادغام می‌کند.
     *
     * @param Griffin_Login $core هسته.
     * @param string        $form نام فرم.
     * @return array فهرست فیلدها به ترتیب، هرکدام با label/placeholder/required/enabled.
     */
    public static function builder_fields( $core, $form ) {
        $catalog = self::field_catalog();
        $raw     = (string) $core->get( 'register' === $form ? 'register_fields' : 'login_fields', '' );
        $keys    = array_filter( array_map( 'sanitize_key', explode( ',', $raw ) ) );
        if ( ! $keys ) {
            $keys = self::default_field_order( $form );
        }

        $cfg   = json_decode( (string) $core->get( 'field_config', '' ), true );
        $cfg   = is_array( $cfg ) ? $cfg : array();
        $out   = array();

        foreach ( $keys as $key ) {
            if ( ! isset( $catalog[ $key ] ) ) {
                continue;
            }
            $def      = $catalog[ $key ];
            $saved    = isset( $cfg[ $key ] ) && is_array( $cfg[ $key ] ) ? $cfg[ $key ] : array();
            $out[]    = array(
                'key'         => $key,
                'type'        => $def['type'],
                'icon'        => $def['icon'],
                'label'       => isset( $saved['label'] ) && '' !== $saved['label'] ? $saved['label'] : $def['label'],
                'placeholder' => isset( $saved['placeholder'] ) ? $saved['placeholder'] : $def['label'],
                'required'    => ! empty( $saved['required'] ),
                'width'       => isset( $saved['width'] ) && in_array( $saved['width'], array( 'full', 'half' ), true ) ? $saved['width'] : 'full',
                'custom'      => false,
            );
        }

        /* فیلدهای سفارشی تعریف‌شده توسط مدیر. */
        $custom = json_decode( (string) $core->get( 'custom_fields', '' ), true );
        if ( is_array( $custom ) ) {
            foreach ( $custom as $field ) {
                if ( ! is_array( $field ) || empty( $field['key'] ) ) {
                    continue;
                }
                $forms = isset( $field['forms'] ) && is_array( $field['forms'] ) ? $field['forms'] : array( 'register' );
                if ( ! in_array( $form, $forms, true ) ) {
                    continue;
                }
                $out[] = array(
                    'key'         => sanitize_key( $field['key'] ),
                    'type'        => isset( $field['type'] ) ? sanitize_key( $field['type'] ) : 'text',
                    'icon'        => '',
                    'label'       => isset( $field['label'] ) ? $field['label'] : '',
                    'placeholder' => isset( $field['placeholder'] ) ? $field['placeholder'] : '',
                    'required'    => ! empty( $field['required'] ),
                    'width'       => isset( $field['width'] ) && 'half' === $field['width'] ? 'half' : 'full',
                    'options'     => isset( $field['options'] ) ? $field['options'] : '',
                    'custom'      => true,
                );
            }
        }

        return $out;
    }

    /**
     * رشتهٔ متغیرهای CSS فرم از روی توکن‌های طراحی.
     *
     * @param Griffin_Login $core هسته.
     * @param string        $mode حالت فرم (login|register|both).
     * @return string
     */
    public static function design_css_vars( $core, $mode = 'both' ) {
        $d = self::design_defaults();
        foreach ( array_keys( $d ) as $key ) {
            $d[ $key ] = $core->get( $key, $d[ $key ] );
        }

        /* فرم ثبت‌نام می‌تواند رنگ/شکل مستقل داشته باشد. */
        if ( 'register' === $mode && ! $core->get( 'reg_inherit', 1 ) ) {
            $d['form_primary']       = $core->get( 'reg_primary', $d['form_primary'] );
            $d['form_glow']          = $core->get( 'reg_glow', $d['form_glow'] );
            $d['form_radius']        = (int) $core->get( 'reg_radius', $d['form_radius'] );
            $d['form_button_radius'] = (int) $core->get( 'reg_button_radius', $d['form_button_radius'] );
        }

        $border = self::rgba( $d['form_border'], (int) $d['form_border_opacity'] );
        $font   = self::font_stack( $d['form_font'], $d['form_font_custom'] );

        $vars = array(
            '--gl-brand'          => $d['form_primary'],
            '--gl-brand-rgb'      => self::rgb( $d['form_primary'] ),
            '--gl-on-brand'       => self::contrast( $d['form_primary'] ),
            '--gl-glow'           => $d['form_glow'],
            '--gl-glow-rgb'       => self::rgb( $d['form_glow'] ),
            '--gl-glow-strength'  => max( 0, (int) $d['form_glow_strength'] ) . 'px',
            '--gl-card-bg'        => $d['form_card_bg'],
            '--gl-page-bg'        => $d['form_page_bg'],
            '--gl-user-text'      => $d['form_text'],
            '--gl-user-bg'        => $d['form_card_bg'],
            '--gl-muted'          => $d['form_muted'],
            '--gl-line'           => $border,
            '--gl-input-bg'       => $d['form_input_bg'],
            '--gl-input-text'     => $d['form_input_text'],
            '--gl-focus-brand'    => $d['form_focus'],
            '--gl-focus-rgb'      => self::rgb( $d['form_focus'] ),
            '--gl-error'          => $d['form_error'],
            '--gl-success'        => $d['form_success'],
            '--gl-overlay'        => self::rgba( $d['form_overlay'], (int) $d['form_overlay_opacity'] ),
            '--gl-font'           => $font,
            '--gl-title-size'     => (int) $d['form_title_size'] . 'px',
            '--gl-title-weight'   => (int) $d['form_title_weight'],
            '--gl-title-align'    => $d['form_title_align'],
            '--gl-label-size'     => (int) $d['form_label_size'] . 'px',
            '--gl-label-weight'   => (int) $d['form_label_weight'],
            '--gl-fsize'          => (int) $d['form_input_size'] . 'px',
            '--gl-btn-size'       => (int) $d['form_button_size'] . 'px',
            '--gl-lh'             => ( (int) $d['form_line_height'] / 10 ),
            '--gl-radius'         => (int) $d['form_radius'] . 'px',
            '--gl-input-radius'   => (int) $d['form_input_radius'] . 'px',
            '--gl-btn-radius'     => (int) $d['form_button_radius'] . 'px',
            '--gl-pad'            => (int) $d['form_padding'] . 'px',
            '--gl-maxw'           => (int) $d['form_max_width'] . 'px',
            '--gl-gap'            => (int) $d['form_gap'] . 'px',
            '--gl-border-w'       => (int) $d['form_border_width'] . 'px',
            '--gl-input-h'        => (int) $d['form_input_height'] . 'px',
        );

        $out = array();
        foreach ( $vars as $name => $value ) {
            $out[] = $name . ':' . $value;
        }
        return implode( ';', $out ) . ';';
    }

    /**
     * کلاس‌های ساختاری فرم از روی توکن‌های کنترل.
     *
     * @param Griffin_Login $core هسته.
     * @return array
     */
    public static function design_classes( $core ) {
        $classes = array(
            'gl-input-' . sanitize_key( $core->get( 'form_input_style', 'boxed' ) ),
            'gl-label-' . sanitize_key( $core->get( 'form_label_pos', 'top' ) ),
            'gl-btn-' . sanitize_key( $core->get( 'form_button_style', 'glow' ) ),
            'gl-social-' . sanitize_key( $core->get( 'form_social_style', 'outline' ) ),
        );
        $classes[] = $core->get( 'form_button_full', 1 ) ? 'gl-btn-full' : 'gl-btn-inline';
        $classes[] = $core->get( 'form_show_icons', 1 ) ? 'gl-has-icons' : 'gl-no-icons';
        $classes[] = $core->get( 'form_shadow', 1 ) ? 'gl-has-shadow' : 'gl-flat';
        if ( $core->get( 'form_bg_image', '' ) ) {
            $classes[] = 'gl-has-bgimg';
        }
        return $classes;
    }

    /**
     * تبدیل هگز به rgba با درصدopacity.
     *
     * @param string $hex     رنگ.
     * @param int    $percent درصد ۰ تا ۱۰۰.
     * @return string
     */
    public static function rgba( $hex, $percent ) {
        $rgb    = self::rgb( $hex );
        $alpha  = max( 0, min( 100, (int) $percent ) ) / 100;
        return 'rgba(' . str_replace( ' ', ',', $rgb ) . ',' . round( $alpha, 3 ) . ')';
    }

    /**
     * HEX به «R G B».
     *
     * @param string $hex رنگ.
     * @return string
     */
    public static function rgb( $hex ) {
        $hex = ltrim( (string) $hex, '#' );
        if ( 3 === strlen( $hex ) ) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if ( 6 !== strlen( $hex ) ) {
            return '255 255 255';
        }
        return hexdec( substr( $hex, 0, 2 ) ) . ' ' . hexdec( substr( $hex, 2, 2 ) ) . ' ' . hexdec( substr( $hex, 4, 2 ) );
    }

    /**
     * رنگ متن خوانا روی یک پس‌زمینه.
     *
     * @param string $hex پس‌زمینه.
     * @return string
     */
    public static function contrast( $hex ) {
        $hex = ltrim( (string) $hex, '#' );
        if ( 3 === strlen( $hex ) ) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if ( 6 !== strlen( $hex ) ) {
            return '#ffffff';
        }
        $r = hexdec( substr( $hex, 0, 2 ) ) / 255;
        $g = hexdec( substr( $hex, 2, 2 ) ) / 255;
        $b = hexdec( substr( $hex, 4, 2 ) ) / 255;
        $lin = function ( $c ) {
            return $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
        };
        $l = 0.2126 * $lin( $r ) + 0.7152 * $lin( $g ) + 0.0722 * $lin( $b );
        return $l > 0.40 ? '#0b0b14' : '#ffffff';
    }

    /**
     * پریست‌های طراحی (فقط مجموعه توکن؛ نه قالب).
     *
     * @return array
     */
    public static function design_presets() {
        return array(
            'classic'  => array(
                'label'  => 'کلاسیک روشن',
                'tokens' => array(
                    'form_card_bg'      => '#ffffff',
                    'form_page_bg'      => '#f2f5fc',
                    'form_primary'      => '#2563eb',
                    'form_glow'         => '#2563eb',
                    'form_glow_strength'=> 18,
                    'form_text'         => '#101828',
                    'form_muted'        => '#667085',
                    'form_border'       => '#101828',
                    'form_border_opacity'=> 10,
                    'form_input_bg'     => '#f7f8fb',
                    'form_input_text'   => '#101828',
                    'form_focus'        => '#2563eb',
                    'form_radius'       => 18,
                    'form_input_radius' => 12,
                    'form_button_radius'=> 12,
                    'form_input_style'  => 'boxed',
                    'form_button_style' => 'solid',
                    'form_label_pos'    => 'top',
                    'form_shadow'       => 1,
                    'form_show_aside'   => 0,
                ),
            ),
            'glass'    => array(
                'label'  => 'گلَس مورفیزم',
                'tokens' => array(
                    'form_card_bg'      => 'rgba(255,255,255,0.12)',
                    'form_page_bg'      => '#1b1035',
                    'form_primary'      => '#a78bfa',
                    'form_glow'         => '#a78bfa',
                    'form_glow_strength'=> 34,
                    'form_text'         => '#f8f7ff',
                    'form_muted'        => '#cfc9e8',
                    'form_border'       => '#ffffff',
                    'form_border_opacity'=> 26,
                    'form_input_bg'     => 'rgba(255,255,255,0.10)',
                    'form_input_text'   => '#ffffff',
                    'form_focus'        => '#7ef0c4',
                    'form_radius'       => 26,
                    'form_input_radius' => 16,
                    'form_button_radius'=> 16,
                    'form_input_style'  => 'glass',
                    'form_button_style' => 'glow',
                    'form_label_pos'    => 'top',
                    'form_shadow'       => 1,
                ),
            ),
            'minimal'  => array(
                'label'  => 'مینیمال',
                'tokens' => array(
                    'form_card_bg'      => '#ffffff',
                    'form_page_bg'      => '#ffffff',
                    'form_primary'      => '#0b0b14',
                    'form_glow'         => '#0b0b14',
                    'form_glow_strength'=> 0,
                    'form_text'         => '#0b0b14',
                    'form_muted'        => '#6b7280',
                    'form_border'       => '#0b0b14',
                    'form_border_opacity'=> 14,
                    'form_input_bg'     => 'transparent',
                    'form_input_text'   => '#0b0b14',
                    'form_focus'        => '#0b0b14',
                    'form_radius'       => 0,
                    'form_input_radius' => 0,
                    'form_button_radius'=> 0,
                    'form_input_style'  => 'underline',
                    'form_button_style' => 'solid',
                    'form_label_pos'    => 'inside',
                    'form_shadow'       => 0,
                    'form_show_icons'   => 0,
                ),
            ),
            'gradient' => array(
                'label'  => 'گرادیان سه‌بعدی',
                'tokens' => array(
                    'form_card_bg'      => '#0b0b14',
                    'form_page_bg'      => '#05050a',
                    'form_primary'      => '#ff7fff',
                    'form_glow'         => '#69e0cd',
                    'form_glow_strength'=> 42,
                    'form_text'         => '#fef7ff',
                    'form_muted'        => '#b8b6c0',
                    'form_border'       => '#ff7fff',
                    'form_border_opacity'=> 30,
                    'form_input_bg'     => '#14141f',
                    'form_input_text'   => '#fef7ff',
                    'form_focus'        => '#69e0cd',
                    'form_radius'       => 28,
                    'form_input_radius' => 16,
                    'form_button_radius'=> 16,
                    'form_input_style'  => 'filled',
                    'form_button_style' => 'glow',
                    'form_label_pos'    => 'top',
                    'form_shadow'       => 1,
                ),
            ),
        );
    }

    /**
     * فهرست کشورها با کد تلفن و نام فارسی.
     *
     * @return array
     */
    public static function countries() {
        return array(
            'IR' => array( '98', 'ایران', '🇮🇷' ),
            'AF' => array( '93', 'افغانستان', '🇦🇫' ),
            'IQ' => array( '964', 'عراق', '🇮🇶' ),
            'TR' => array( '90', 'ترکیه', '🇹🇷' ),
            'AE' => array( '971', 'امارات', '🇦🇪' ),
            'SA' => array( '966', 'عربستان', '🇸🇦' ),
            'DE' => array( '49', 'آلمان', '🇩🇪' ),
            'US' => array( '1', 'آمریکا', '🇺🇸' ),
            'CA' => array( '1', 'کانادا', '🇨🇦' ),
            'GB' => array( '44', 'انگلستان', '🇬🇧' ),
            'AU' => array( '61', 'استرالیا', '🇦🇺' ),
            'SE' => array( '46', 'سوئد', '🇸🇪' ),
            'NL' => array( '31', 'هلند', '🇳🇱' ),
            'OTHER' => array( '', 'سایر کشورها', '🌍' ),
        );
    }

    /**
     * کشور پیش‌فرض و کد تلفن آن.
     *
     * @return array
     */
    public function default_country() {
        $code = $this->get( 'country_default', 'IR' );
        $list = self::countries();
        if ( ! isset( $list[ $code ] ) ) {
            $code = 'IR';
        }
        return array( $code, $list[ $code ][0] );
    }

    /**
     * کشور کاربر بر اساس هدرهای CDN/پراکسی (بدون درخواست خارجی).
     *
     * @return string
     */
    public function visitor_country() {
        $code = $this->get( 'country_default', 'IR' );
        if ( ! $this->get( 'country_detect', 0 ) ) {
            return $code;
        }
        foreach ( array( 'HTTP_CF_IPCOUNTRY', 'HTTP_X_COUNTRY_CODE', 'HTTP_CLOUDFRONT_VIEWER_COUNTRY', 'GEOIP_COUNTRY_CODE' ) as $key ) {
            if ( ! empty( $_SERVER[ $key ] ) ) {
                $detected = strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', (string) $_SERVER[ $key ] ), 0, 2 ) );
                $list     = self::countries();
                if ( isset( $list[ $detected ] ) ) {
                    return $detected;
                }
                return $detected ? $detected : $code;
            }
        }
        return $code;
    }

    /**
     * آیا ثبت‌نام از این کشور مجاز است؟
     *
     * @param string $country کد کشور.
     * @return bool
     */
    public function country_allowed( $country ) {
        $allowed = trim( (string) $this->get( 'country_allow', '' ) );
        if ( '' === $allowed ) {
            return true;
        }
        $list = array_filter( array_map( 'strtoupper', array_map( 'trim', explode( ',', $allowed ) ) ) );
        return in_array( strtoupper( (string) $country ), $list, true );
    }

    /**
     * رنگ و سبک داشبورد؛ با گزینه «هماهنگ با فرم ورود» از تنظیمات فرم گرفته می‌شود.
     *
     * @return array آرایه شامل رنگ اصلی، سبک و گردی گوشه.
     */
    public function dash_palette() {
        $primary = (string) $this->get( 'dash_primary', '#6d5efc' );
        $style   = (string) $this->get( 'dash_style', 'aurora' );

        if ( $this->get( 'dash_link_form', 1 ) ) {
            $primary = (string) $this->get( 'form_primary', '#ff7fff' );
            $theme   = (string) $this->get( 'form_theme', 'both' );

            if ( 'light' === $theme && ! self::is_dark_design( $this ) ) {
                $style = 'light';
            } elseif ( self::is_dark_design( $this ) || 'dark' === $theme ) {
                $style = 'midnight';
            } else {
                $style = 'aurora';
            }
        }

        return array( $primary, $style, (int) $this->get( 'form_radius', 24 ) );
    }

    /**
     * آیا طراحی فعلی فرم تیره است؟
     *
     * به‌جای فهرست قالب‌های ثابت، روشنایی رنگ پس‌زمینهٔ کارت محاسبه می‌شود؛
     * بنابراین با هر رنگی که کاربر انتخاب کند درست کار می‌کند.
     *
     * @param Griffin_Login $core هسته.
     * @return bool
     */
    public static function is_dark_design( $core ) {
        $hex = (string) $core->get( 'form_card_bg', '#0b0b14' );
        $hex = ltrim( $hex, '#' );
        if ( 3 === strlen( $hex ) ) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if ( 6 !== strlen( $hex ) ) {
            return true;
        }
        $r = hexdec( substr( $hex, 0, 2 ) );
        $g = hexdec( substr( $hex, 2, 2 ) );
        $b = hexdec( substr( $hex, 4, 2 ) );
        /* روشنایی ادراک‌شده (ITU-R BT.601). */
        return ( ( 0.299 * $r ) + ( 0.587 * $g ) + ( 0.114 * $b ) ) < 140;
    }

    /**
     * بارگذاری کلاس‌ها.
     *
     * @return void
     */
    private function load_dependencies() {
        $classes = array(
            'class-griffin-login-security.php',
            'class-griffin-login-sms.php',
            'class-griffin-login-channels.php',
            'class-griffin-login-store.php',
            'class-griffin-login-form.php',
            'class-griffin-login-admin.php',
            'class-griffin-login-frontend.php',
            'class-griffin-login-oauth.php',
            'class-griffin-login-otp.php',
            'class-griffin-login-dashboard.php',
        );
foreach ( $classes as $class ) {
            $path = GRIFFIN_LOGIN_PATH . 'includes/' . $class;
            if ( file_exists( $path ) ) {
                require_once $path;
            }
        }
    }

    /* ---------------------------------------------------------------------
     * دسترسی به تنظیمات
     * ------------------------------------------------------------------ */

    /**
     * دریافت یک تنظیم.
     *
     * @param string $key      کلید.
     * @param mixed  $fallback مقدار جایگزین.
     * @return mixed
     */
    public function get( $key, $fallback = '' ) {
        return array_key_exists( $key, $this->settings ) ? $this->settings[ $key ] : $fallback;
    }

    /**
     * ذخیره تنظیمات.
     *
     * @param array $settings تنظیمات پاک‌شده.
     * @return void
     */
    public function update_settings( $settings ) {
        $this->settings = wp_parse_args( $settings, self::all_defaults() );
        update_option( GRIFFIN_LOGIN_OPTION, $this->settings, false );
    }

    /**
     * پاک‌سازی یک مقدار.
     *
     * @param string $key   کلید.
     * @param mixed  $value مقدار خام.
     * @param mixed  $old   مقدار قبلی.
     * @return mixed
     */
public static function sanitize_value( $key, $value, $old = '' ) {
        /* ورودی آرایه‌ای (مثلاً name[]=x) نباید به trim/sanitize برسد؛ در PHP 8 خطای نوع می‌دهد. */
        if ( is_array( $value ) || is_object( $value ) ) {
            $value = '';
        }
        if ( in_array( $key, self::secret_keys(), true ) ) {
            $value = is_string( $value ) ? trim( $value ) : '';
            return '' === $value ? $old : trim( wp_unslash( $value ) );
        }
        if ( in_array( $key, self::bool_keys(), true ) ) {
            return ( '1' === (string) $value || 1 === $value || true === $value || 'on' === $value ) ? 1 : 0;
        }
        if ( isset( self::int_keys()[ $key ] ) ) {
            $range = self::int_keys()[ $key ];
            $num   = is_numeric( $value ) ? (int) $value : (int) $range[2];
            return (int) min( $range[1], max( $range[0], $num ) );
        }
        if ( in_array( $key, self::color_keys(), true ) ) {
$value = is_string( $value ) ? trim( $value ) : '';
            if ( preg_match( '/^#[0-9a-fA-F]{3,8}$/', $value ) ) {
                return strtolower( $value );
            }
            /* شفافیت (گلَس/گرادیان) هم مجاز است. */
            if ( preg_match( '/^rgba?\(\s*[\d.]+\s*,\s*[\d.]+\s*,\s*[\d.]+\s*(,\s*[\d.]+\s*)?\)$/', $value ) ) {
                return $value;
            }
            return (string) $old;
        }
        $enums = self::enum_keys();
        if ( isset( $enums[ $key ] ) ) {
            return in_array( $value, $enums[ $key ], true ) ? $value : (string) $old;
        }
        if ( 'login_slug' === $key || 'dashboard_slug' === $key ) {
            $value = sanitize_title( (string) $value );
            return $value ? $value : (string) $old;
        }
        if ( 'register_role' === $key ) {
            $role = sanitize_key( (string) $value );
            return get_role( $role ) ? $role : 'customer';
        }
        if ( 'notify_email' === $key ) {
            $value = sanitize_email( (string) $value );
            return $value ? $value : get_option( 'admin_email' );
        }
        if ( in_array( $key, self::url_keys(), true ) ) {
            return esc_url_raw( trim( (string) $value ) );
        }
if ( 'aside_text' === $key || 'footer_text' === $key ) {
            return wp_kses_post( (string) $value );
        }
        /* این دو مقدار چندخطی‌اند و نباید فشرده شوند. */
        if ( 'custom_fields' === $key || 'custom_css' === $key || 'field_order' === $key || 'sms_country_panels' === $key ) {
            return trim( wp_strip_all_tags( (string) $value ) );
        }
        return sanitize_text_field( (string) $value );
    }

    /* ---------------------------------------------------------------------
     * مسیرها
     * ------------------------------------------------------------------ */

    /**
     * ثبت قواعد بازنویسی.
     *
     * @return void
     */
    public function register_routes() {
        $login = $this->get( 'login_slug', 'griffin-login' );
        $dash  = $this->get( 'dashboard_slug', 'dashboard' );
        add_rewrite_rule( '^' . preg_quote( $login, '/' ) . '/?$', 'index.php?griffin_route=login', 'top' );
        add_rewrite_rule( '^' . preg_quote( $dash, '/' ) . '/?$', 'index.php?griffin_route=dashboard', 'top' );
        add_rewrite_rule( '^griffin-oauth/([a-z]+)/?$', 'index.php?griffin_oauth=$matches[1]', 'top' );

        /* اگر سلاگ‌ها تغییر کرده باشند قوانین بازنویسی یک‌بار تازه‌سازی می‌شود؛
           آپلود به‌روزشداده افزونه تابع فعال‌سازی را اجرا نمی‌کند، پس باید اینجا باشد. */
        $hash = md5( $login . '|' . $dash );
        if ( get_option( 'griffin_login_slug_hash' ) !== $hash ) {
            flush_rewrite_rules();
            update_option( 'griffin_login_slug_hash', $hash, false );
        }
    }

    /**
     * ثبت متغیر کوئری.
     *
     * @param array $vars متغیرها.
     * @return array
     */
    public function query_vars( $vars ) {
        $vars[] = 'griffin_route';
        $vars[] = 'griffin_login';
        $vars[] = 'griffin_oauth';
        return $vars;
    }

    /**
     * آیا بازنویسی پیوندها فعال است؟
     *
     * @return bool
     */
    public function pretty_links() {
        return (bool) get_option( 'permalink_structure' );
    }

    /**
     * نشانی صفحه ورود (مستقل از قالب سایت).
     *
     * @param array $args پارامترهای اضافی.
     * @return string
     */
    public function login_url( $args = array() ) {
        $base = $this->pretty_links()
            ? home_url( '/' . $this->get( 'login_slug', 'griffin-login' ) . '/' )
            : home_url( '/?griffin_login=1' );
        return $args ? add_query_arg( $args, $base ) : $base;
    }

    /**
     * نشانی داشبورد.
     *
     * @param array $args پارامترهای اضافی.
     * @return string
     */
    public function dashboard_url( $args = array() ) {
        if ( ! $this->get( 'enable_dashboard', 1 ) ) {
            return $args ? add_query_arg( $args, home_url( '/' ) ) : home_url( '/' );
        }
        $base = $this->pretty_links()
            ? home_url( '/' . $this->get( 'dashboard_slug', 'dashboard' ) . '/' )
            : home_url( '/?griffin_route=dashboard' );
        return $args ? add_query_arg( $args, $base ) : $base;
    }

    /**
     * نشانی ثبت‌نام.
     *
     * @return string
     */
    public function register_url() {
        return $this->login_url( array( 'mode' => 'register' ) );
    }

    /**
     * مسیر جاری افزونه.
     *
     * @return string
     */
    public function current_route() {
        $route = get_query_var( 'griffin_route' );
        if ( ! $route && isset( $_GET['griffin_route'] ) && is_string( $_GET['griffin_route'] ) ) {
            $route = sanitize_key( wp_unslash( $_GET['griffin_route'] ) );
        }
        if ( ! $route && isset( $_GET['griffin_login'] ) ) {
            $route = 'login';
        }
        if ( ! $route ) {
            $route = $this->route_from_path();
        }
        return in_array( $route, array( 'login', 'dashboard' ), true ) ? $route : '';
    }

    /**
     * تشخیص مسیر از روی آدرس درخواست، حتی اگر قوانین بازنویسی نشانی‌ها
     * در پایگاه‌داده معلق نباشند (دلیل اصلی خطای 404 پیوند دستی).
     *
     * @return string
     */
    private function route_from_path() {
        if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
            return '';
        }
        $request = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
        if ( ! $request ) {
            return '';
        }
        $path = wp_parse_url( $request, PHP_URL_PATH );
        if ( ! is_string( $path ) || '' === $path ) {
            return '';
        }
        $home_path = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
        if ( is_string( $home_path ) && '' !== $home_path && 0 === strpos( $path, $home_path ) ) {
            $path = substr( $path, strlen( $home_path ) );
        }
        $path = trim( rawurldecode( $path ), '/' );
        /* فقط سگمنت تکی؛ از تصاحب برگه‌های چندبخشی خودداری می‌کنیم. */
        if ( '' === $path || false !== strpos( $path, '/' ) ) {
            return '';
        }
        $login = strtolower( trim( (string) $this->get( 'login_slug', 'griffin-login' ), '/' ) );
        $dash  = strtolower( trim( (string) $this->get( 'dashboard_slug', 'dashboard' ), '/' ) );
        $test  = strtolower( $path );

        $aliases = preg_split( '/[\s,،]+/u', (string) $this->get( 'login_aliases', 'login,signin,register,signup' ) );
        foreach ( (array) $aliases as $alias ) {
            $alias = strtolower( trim( (string) $alias ) );
            if ( '' === $alias ) {
                continue;
            }
            if ( $test === $alias ) {
                if ( in_array( $alias, array( 'register', 'signup', 'عضویت', 'ثبت-نام' ), true ) ) {
                    $_GET['mode'] = 'register';
                }
                return 'login';
            }
        }
        if ( '' !== $login && $test === $login ) {
            return 'login';
        }
        if ( '' !== $dash && $test === $dash ) {
            return 'dashboard';
        }
        return '';
    }

    /**
     * رندر مسیرهای اختصاصی بدون سربرگ و پابرگ قالب.
     *
     * @return void
     */
    public function maybe_render_route() {
        $route = $this->current_route();
        if ( ! $route ) {
            return;
        }

if ( 'login' === $route ) {
            $preview = isset( $_GET['gl_preview'] );
            if ( $preview && ! current_user_can( 'manage_options' ) ) {
                return;
            }
            /* کاربر واردشده نباید فرم ورود ببیند؛ مثل شورت‌کد راهی داشبورد می‌شود.
               عمداً از redirect_after_login استفاده نمی‌کنیم: اگر آن مقدار برابر همین
               صفحه ورود باشد، حلقه بی‌پایان ریدایرکت می‌سازد. */
            if ( ! $preview && is_user_logged_in() ) {
                $target = ( isset( $_GET['redirect_to'] ) && is_string( $_GET['redirect_to'] ) )
                    ? wp_validate_redirect( wp_unslash( $_GET['redirect_to'] ), '' )
                    : '';
                if ( ! $target ) {
                    $target = $this->get( 'enable_dashboard', 1 ) ? $this->dashboard_url() : home_url( '/' );
                }
                if ( $target && untrailingslashit( $target ) !== untrailingslashit( $this->login_url() ) ) {
                    wp_safe_redirect( $target );
                    exit;
                }
            }
            $content = Griffin_Login_Form::render(
                $this,
                array(
                    'style'   => $preview && isset( $_GET['gl_style'] ) ? sanitize_key( wp_unslash( $_GET['gl_style'] ) ) : '',
                    'mode'    => $preview && isset( $_GET['gl_mode'] ) ? sanitize_key( wp_unslash( $_GET['gl_mode'] ) ) : ( isset( $_GET['mode'] ) && is_string( $_GET['mode'] ) ? sanitize_key( wp_unslash( $_GET['mode'] ) ) : '' ),
                    'preview' => $preview,
                    'context' => 'page',
                )
            );
            $this->render_shell( $content, $preview ? 'پیش‌نمایش قالب' : 'ورود و ثبت‌نام', $preview );
            return;
        }

        if ( 'dashboard' === $route ) {
            Griffin_Login_Dashboard::instance( $this )->render_route();
        }
    }

    /**
     * خروجی صفحه مستقل.
     *
     * @param string $content  محتوای اصلی.
     * @param string $title    عنوان.
     * @param bool   $preview  حالت پیش‌نمایش.
     * @return void
     */
    public function render_shell( $content, $title = '', $preview = false ) {
$griffin_title   = $title ? $title . ' — ' . get_bloginfo( 'name' ) : get_bloginfo( 'name' );
        $griffin_content = $content;
        $griffin_preview = (bool) $preview;
        $griffin_core    = $this;
        nocache_headers();
        status_header( 200 );
        include GRIFFIN_LOGIN_PATH . 'templates/standalone.php';
        exit;
    }

    /**
     * اگر شورت‌کد در یک برگه معمولی استفاده شده باشد، قالب خالی جایگزین می‌شود.
     *
     * @param string $template قالب فعلی.
     * @return string
     */
    public function canvas_template( $template ) {
        if ( is_admin() || is_embed() ) {
            return $template;
        }
        $page_id = (int) $this->get( 'login_page_id', 0 );
        if ( ! $page_id || ! is_page( $page_id ) ) {
            return $template;
        }
        $canvas = GRIFFIN_LOGIN_PATH . 'templates/canvas.php';
        return file_exists( $canvas ) ? $canvas : $template;
    }

    /**
     * متا تگ‌های حداقلی.
     *
     * @return void
     */
    public function print_meta() {
        if ( 'login' !== $this->current_route() ) {
            return;
        }
        echo '<meta name="robots" content="noindex, nofollow" />' . "\n";
    }

    /* ---------------------------------------------------------------------
     * دارایی‌ها
     * ------------------------------------------------------------------ */

    /**
     * نشانی یک فایل دارایی.
     *
     * @param string $path مسیر نسبی.
     * @return string
     */
    public function asset( $path ) {
        return GRIFFIN_LOGIN_URL . 'assets/' . ltrim( $path, '/' );
    }

/**
     * نشانی فونت وب فرم.
     *
     * @return string
     */
    public function font_url() {
        return 'https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap';
    }

    /**
     * ثبت استایل و اسکریپت مشترک فرم.
     *
     * @param bool $with_font فونت وب هم بارگذاری شود؟
     * @return void
     */
    public function enqueue_form_assets( $with_font = true ) {
        if ( $with_font ) {
            wp_enqueue_style( 'griffin-login-fonts', $this->font_url(), array(), null );
        }
        wp_enqueue_style( 'griffin-login-front', $this->asset( 'css/frontend.css' ), array(), GRIFFIN_LOGIN_VERSION );

        $custom = trim( (string) $this->get( 'custom_css', '' ) );
        if ( '' !== $custom ) {
            wp_add_inline_style( 'griffin-login-front', wp_strip_all_tags( $custom ) );
        }

        wp_enqueue_script(
            'griffin-login-front',
            $this->asset( 'js/frontend.js' ),
            array(),
            GRIFFIN_LOGIN_VERSION,
            array(
                'in_footer' => true,
                'strategy'  => 'defer',
            )
        );
    }

/**
     * داده‌های مشترک جاوااسکریپت.
     *
     * @param array $extra داده اضافی.
     * @return array
     */
    public function js_config( $extra = array() ) {
        $mode   = $this->get( 'form_theme', 'both' );
        $policy = 'both' === $mode ? ( $this->get( 'auto_theme', 1 ) ? 'auto' : $this->get( 'default_form_theme', 'light' ) ) : $mode;
        return array_merge(
            array(
                'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
                'nonce'       => wp_create_nonce( 'griffin_login_nonce' ),
                'themePolicy' => $policy,
                'linkMode'    => $this->get( 'link_mode', 'popup' ),
                'loginUrl'    => $this->login_url(),
                'dashUrl'     => $this->dashboard_url(),
                'detect'      => (int) $this->get( 'link_detect', 1 ),
                'selectors'   => trim( (string) $this->get( 'link_selectors', '' ) ),
                'fontUrl'     => $this->font_url(),
                'loggedIn'    => is_user_logged_in() ? 1 : 0,
                'messages'    => array(
                    'working'  => 'در حال پردازش…',
                    'error'    => 'خطایی رخ داد. دوباره تلاش کنید.',
                    'sending'  => 'در حال ارسال کد…',
                    'sent'     => 'کد تأیید ارسال شد.',
                    'checking' => 'در حال بررسی اطلاعات…',
                    'creating' => 'در حال ایجاد حساب…',
                ),
            ),
            $extra
        );
    }

    /**
     * تزریق داده‌های جاوااسکریپت در صفحات معمولی.
     *
     * @param array $extra داده اضافی.
     * @return void
     */
    public function localize( $extra = array() ) {
        wp_localize_script( 'griffin-login-front', 'GriffinLogin', $this->js_config( $extra ) );
    }

    /* ---------------------------------------------------------------------
     * نصب و ارتقا
     * ------------------------------------------------------------------ */

    /**
     * فعال‌سازی.
     *
     * @return void
     */
    public static function activate() {
        $stored = get_option( GRIFFIN_LOGIN_OPTION, array() );
        update_option( GRIFFIN_LOGIN_OPTION, wp_parse_args( is_array( $stored ) ? $stored : array(), self::all_defaults() ), false );

        require_once GRIFFIN_LOGIN_PATH . 'includes/class-griffin-login-store.php';
        Griffin_Login_Store::install();

        update_option( 'griffin_login_db_version', GRIFFIN_LOGIN_DB_VERSION, false );
        delete_option( 'griffin_login_rewrite_flushed' );

        if ( ! wp_next_scheduled( 'griffin_login_cleanup' ) ) {
            wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', 'griffin_login_cleanup' );
        }
    }

    /**
     * غیرفعال‌سازی.
     *
     * @return void
     */
    public static function deactivate() {
        wp_clear_scheduled_hook( 'griffin_login_cleanup' );
        flush_rewrite_rules();
    }

    /**
     * ارتقای پایگاه داده و بازنویسی پیوندها در صورت تغییر نسخه.
     *
     * @return void
     */
    public function maybe_upgrade() {
        if ( GRIFFIN_LOGIN_DB_VERSION === get_option( 'griffin_login_db_version' ) ) {
            return;
        }
        Griffin_Login_Store::install();
        update_option( 'griffin_login_db_version', GRIFFIN_LOGIN_DB_VERSION, false );
        flush_rewrite_rules();
    }

    /**
     * بارگذاری فایل ترجمه.
     *
     * @return void
     */
    public function load_textdomain() {
        load_plugin_textdomain( 'griffin-login', false, dirname( plugin_basename( GRIFFIN_LOGIN_FILE ) ) . '/languages' );
    }

    /**
     * پیکربندی SMTP برای درگاه ایمیل افزونه.
     *
     * @param PHPMailer $phpmailer نمونهٔ PHPMailer.
     * @return void
     */
    public function smtp_init( $phpmailer ) {
        if ( 'smtp' !== $this->get( 'email_mode', 'wp' ) ) {
            return;
        }
        $host = trim( (string) $this->get( 'smtp_host', '' ) );
        if ( '' === $host ) {
            return;
        }
        $user = trim( (string) $this->get( 'smtp_user', '' ) );
        $pass = (string) $this->get( 'smtp_pass', '' );
        $phpmailer->isSMTP();
        $phpmailer->Host       = $host;
        $phpmailer->Port       = (int) $this->get( 'smtp_port', 587 );
        $enc                   = $this->get( 'smtp_enc', 'tls' );
        if ( 'ssl' === $enc ) {
            $phpmailer->SMTPSecure = 'ssl';
        } elseif ( 'tls' === $enc ) {
            $phpmailer->SMTPSecure = 'tls';
        } else {
            $phpmailer->SMTPSecure = '';
        }
        if ( '' !== $user ) {
            $phpmailer->SMTPAuth = true;
            $phpmailer->Username = $user;
            $phpmailer->Password = $pass;
        }
        $from = trim( (string) $this->get( 'smtp_from', '' ) );
        if ( '' !== $from && is_email( $from ) ) {
            try {
                $phpmailer->setFrom( $from, (string) $this->get( 'smtp_from_name', '' ) );
            } catch ( \Exception $e ) {
                /* نشانی فرستنده نامعتبر بود؛ فرستندهٔ پیش‌فرض می‌ماند. */
            }
        }
    }

/**
     * نشانی بازگشت پس از ورود.
     *
     * @param string $kind login|register.
     * @return string
     */
public function redirect_target( $kind = 'login' ) {
        $requested = '';
        /* ورودی آرایه‌ای (?redirect_to[]=x) در PHP 8 خطای نوع می‌دهد؛ فقط رشته پذیرفته می‌شود. */
        if ( isset( $_REQUEST['redirect_to'] ) && is_string( $_REQUEST['redirect_to'] ) ) {
            $requested = wp_validate_redirect( wp_unslash( $_REQUEST['redirect_to'] ), '' );
        }
        $setting = 'login' === $kind ? $this->get( 'redirect_after_login', '' ) : $this->get( 'redirect_after_register', '' );
        if ( $requested ) {
            return $requested;
        }
        if ( $setting ) {
            return $setting;
        }
        return $this->get( 'enable_dashboard', 1 ) ? $this->dashboard_url() : home_url( '/' );
    }

/**
     * آیا ووکامرس فعال است؟
     *
     * @return bool
     */
    public static function has_woocommerce() {
        return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_orders' );
    }

    /**
     * نخستین کاراکتر یک رشته (سازگار با UTF-8 بدون نیاز به mbstring).
     *
     * @param string $text متن.
     * @return string
     */
    public static function first_char( $text ) {
        $text = (string) $text;
        if ( preg_match( '/^./u', $text, $match ) ) {
            return $match[0];
        }
        return substr( $text, 0, 1 );
    }

    /**
     * کوتاه‌کردن رشته فارسی.
     *
     * @param string $text متن.
     * @param int    $length طول.
     * @return string
     */
    public static function shorten( $text, $length = 60 ) {
        $text = (string) $text;
        if ( function_exists( 'mb_substr' ) ) {
            return mb_substr( $text, 0, $length );
        }
        if ( preg_match( '/^.{0,' . (int) $length . '}/us', $text, $match ) ) {
            return $match[0];
        }
        return substr( $text, 0, $length );
    }
}