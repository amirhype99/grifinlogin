<?php
/**
 * فرانت‌اند: شورت‌کدها، پردازش ورود/ثبت‌نام، پاپ‌آپ و اتصال خودکار دکمه‌های ورود.
 *
 * @package GriffinLogin
 */

defined( 'ABSPATH' ) || exit;

class Griffin_Login_Frontend {

    /** @var Griffin_Login */
    private $core;

    /** @var bool آیا آیتم منو افزوده شده است. */
    private $menu_added = false;

    /** @var bool|null نتیجه کش‌شده بررسی نیاز صفحه به دارایی‌ها. */
    private static $needs_assets = null;

    /**
     * سازنده.
     *
     * @param Griffin_Login $core هسته.
     */
    public function __construct( $core ) {
        $this->core = $core;

        add_shortcode( 'griffin_login', array( $this, 'shortcode' ) );
        add_shortcode( 'griffin_register', array( $this, 'shortcode_register' ) );
        add_shortcode( 'griffin_login_popup', array( $this, 'popup_shortcode' ) );
        add_shortcode( 'griffin_login_button', array( $this, 'button_shortcode' ) );

        add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
        add_action( 'wp_footer', array( $this, 'footer_markup' ), 5 );

        add_action( 'wp_ajax_nopriv_griffin_login', array( $this, 'password_login' ) );
        add_action( 'wp_ajax_griffin_login', array( $this, 'password_login' ) );
        add_action( 'wp_ajax_nopriv_griffin_password_login', array( $this, 'password_login' ) );
        add_action( 'wp_ajax_griffin_password_login', array( $this, 'password_login' ) );
        add_action( 'wp_ajax_nopriv_griffin_register', array( $this, 'register_user' ) );
        add_action( 'wp_ajax_nopriv_griffin_lost_password', array( $this, 'lost_password' ) );
        add_action( 'wp_ajax_nopriv_griffin_wishlist', array( $this, 'wishlist_guest' ) );
        add_action( 'wp_ajax_griffin_wishlist', array( $this, 'wishlist_toggle' ) );

        add_filter( 'wp_login_url', array( $this, 'filter_login_url' ), 20, 2 );
        add_filter( 'register', array( $this, 'filter_register_link' ), 20 );
        add_filter( 'wp_registration_url', array( $this, 'filter_registration_url' ), 20 );
        add_filter( 'woocommerce_login_url', array( $this, 'filter_login_url' ), 20, 2 );
        add_filter( 'woocommerce_registration_url', array( $this, 'filter_registration_url' ), 20 );
        add_filter( 'lostpassword_url', array( $this, 'filter_lost_url' ), 20 );
        add_action( 'login_init', array( $this, 'redirect_wp_login' ), 1 );
        add_filter( 'wp_nav_menu_items', array( $this, 'menu_item' ), 10, 2 );

        if ( Griffin_Login::has_woocommerce() ) {
            add_action( 'woocommerce_after_add_to_cart_button', array( $this, 'wishlist_button' ), 15 );
            /* قلب علاقه‌مندی روی کارت محصولات فروشگاه و حلقه‌ها */
            add_action( 'woocommerce_before_shop_loop_item_title', array( $this, 'wishlist_loop_button' ), 35 );
        }

        add_action( 'rest_api_init', array( $this, 'rest_routes' ) );
        add_action( 'wp_loaded', array( $this, 'ensure_wishlist_page' ) );
        add_shortcode( 'griffin_wishlist', array( $this, 'shortcode_wishlist' ) );
        add_shortcode( 'griffin_wishlist_count', array( $this, 'shortcode_wishlist_count' ) );

        /* سامانه اشتراک و کاربر ویژه */
        add_shortcode( 'griffin_pro', array( $this, 'shortcode_pro' ) );
        add_shortcode( 'griffin_lock', array( $this, 'shortcode_lock' ) );
        add_filter( 'woocommerce_is_purchasable', array( $this, 'pro_purchasable' ), 20, 2 );
        add_action( 'woocommerce_single_product_summary', array( $this, 'pro_product_notice' ), 25 );
        add_action( 'add_meta_boxes', array( $this, 'lock_metabox' ) );
        add_action( 'save_post', array( $this, 'lock_metabox_save' ) );
        add_filter( 'the_content', array( $this, 'lock_content' ), 30 );
        add_filter( 'woocommerce_customer_get_downloadable_products', array( $this, 'lock_downloads' ) );
    }

    /**
     * آیا این صفحه به دارایی‌های فرم نیاز دارد؟
     *
     * فرم فقط در سه حالت روی صفحه ظاهر می‌شود: مسیر اختصاصی ورود، مسیر داشبورد،
     * یا برگه‌ای که شورت‌کد دارد. به‌علاوه پاپ‌آپ/دکمه شناور که به همه صفحات تزریق می‌شوند.
     * در بقیه صفحات هیچ فایلی بارگذاری نمی‌شود تا سایت سبک بماند.
     *
     * @return bool
     */
    public function needs_assets() {
        if ( null !== self::$needs_assets ) {
            return self::$needs_assets;
        }

        $needs = (bool) $this->core->current_route();
        $mode  = $this->core->get( 'link_mode', 'popup' );

        if ( ! $needs && ! is_user_logged_in() && 'popup' === $mode && $this->core->get( 'link_detect', 1 ) ) {
            $needs = true; // پاپ‌آپ سراسری ورود.
        }
        if ( ! $needs && ( $this->core->get( 'link_floating', 0 ) || $this->core->get( 'link_menu', 0 ) ) ) {
            $needs = true;
        }
        if ( ! $needs && is_singular() ) {
            $post = get_post();
            if ( $post && is_string( $post->post_content ) ) {
                foreach ( array( 'griffin_login', 'griffin_register', 'griffin_login_popup', 'griffin_login_button' ) as $tag ) {
                    if ( has_shortcode( $post->post_content, $tag ) ) {
                        $needs = true;
                        break;
                    }
                }
            }
        }

        self::$needs_assets = (bool) apply_filters( 'griffin_login_needs_assets', $needs );
        return self::$needs_assets;
    }

    /**
     * بارگذاری دارایی‌ها فقط در صفحاتی که فرم لازم دارند.
     *
     * فونت وب عمداً در صفحات عادی بارگذاری نمی‌شود؛ فقط هنگام باز شدن پاپ‌آپ
     * با جاوااسکریپت اضافه می‌شود. درخواست فونت گوگل روی هاست‌های ایران
     * می‌تواند رندر صفحه را ثانیه‌ها متوقف کند.
     *
     * @return void
     */
    public function assets() {
        if ( is_admin() || is_feed() || is_embed() ) {
            return;
        }
        /* اسکریپت تشخیص دکمه‌های ورود باید در «همهٔ» صفحات اجرا شود، نه فقط
           جایی که فرم هست — وگرنه هدر و منوی پایین قالب هرگز پیدا نمی‌شد.
           پاپ‌آپ و دکمهٔ شناور هم مستقل از تشخیص به JS نیاز دارند.
           علاقه‌مندی‌ها هم به همین اسکریپت نیاز دارند. */
        $mode_popup = 'popup' === $this->core->get( 'link_mode', 'popup' ) && ! is_user_logged_in();
        $want_js    = $this->core->get( 'link_detect', 1 )
            || $this->core->get( 'link_floating', 0 )
            || $this->core->get( 'link_menu', 0 )
            || $mode_popup
            || ( Griffin_Login::has_woocommerce() && ( is_shop() || is_product_taxonomy() || is_product() ) );

        if ( ! $this->needs_assets() ) {
            if ( $want_js ) {
                wp_enqueue_script(
                    'griffin-login-front',
                    $this->core->asset( 'js/frontend.js' ),
                    array(),
                    GRIFFIN_LOGIN_VERSION,
                    array(
                        'in_footer' => true,
                        'strategy'  => 'defer',
                    )
                );
                wp_localize_script( 'griffin-login-front', 'GriffinLogin', $this->core->js_config() );
                /* استایل قلب علاقه‌مندی و دکمهٔ شناور هم لازم است. */
                if ( Griffin_Login::has_woocommerce() && ( is_shop() || is_product_taxonomy() || is_product() ) ) {
                    wp_enqueue_style( 'griffin-login-front', $this->core->asset( 'css/frontend.css' ), array(), GRIFFIN_LOGIN_VERSION );
                }
            }
            return;
        }
        $this->core->enqueue_form_assets( (bool) $this->core->current_route() );
        $this->core->localize();
    }

    /**
     * خروجی فرم ورود.
     *
     * @param array $atts ویژگی‌ها.
     * @return string
     */
    public function shortcode( $atts ) {
        $atts = shortcode_atts(
            array(
                'style'  => '',
                'mode'   => '',
                'title'  => '',
                'context'=> 'shortcode',
            ),
            $atts,
            'griffin_login'
        );
        if ( is_user_logged_in() ) {
            return $this->account_card();
        }
        return Griffin_Login_Form::render(
            $this->core,
            array(
                'style'   => $atts['style'],
                'mode'    => $atts['mode'],
                'context' => 'shortcode',
                'title'   => $atts['title'],
            )
        );
    }

    /**
     * شورت‌کد فرم ثبت‌نام مستقل.
     *
     * @param array $atts ویژگی‌ها.
     * @return string
     */
    public function shortcode_register( $atts ) {
        $atts = shortcode_atts( array( 'style' => '', 'title' => '' ), $atts, 'griffin_register' );
        if ( is_user_logged_in() ) {
            return $this->account_card();
        }
        return Griffin_Login_Form::render(
            $this->core,
            array(
                'style'   => $atts['style'],
                'mode'    => 'register',
                'context' => 'shortcode',
                'title'   => $atts['title'],
            )
        );
    }

    /**
     * کارت حساب برای کاربر واردشده.
     *
     * @return string
     */
    public function account_card() {
        $user   = wp_get_current_user();
        $wallet = Griffin_Login_Store::wallet_balance( $user->ID );
        $out    = '<div class="griffin-account-card" dir="rtl">';
        $out   .= '<div class="gac-head">' . get_avatar( $user->ID, 56, '', '', array( 'class' => 'gac-avatar' ) ) . '<div><strong>' . esc_html( $user->display_name ) . '</strong><span>' . esc_html( $user->user_email ) . '</span></div></div>';
        if ( $wallet > 0 ) {
            $out .= '<div class="gac-wallet"><span>موجودی کیف پول</span><strong>' . esc_html( number_format_i18n( $wallet ) ) . ' تومان</strong></div>';
        }
        $out .= '<div class="gac-links">';
        $out .= '<a class="gac-btn primary" href="' . esc_url( $this->core->dashboard_url() ) . '">داشبورد حساب</a>';
        $out .= '<a class="gac-btn" href="' . esc_url( $this->core->dashboard_url( array( 'view' => 'orders' ) ) ) . '">سفارش‌های من</a>';
        $out .= '<a class="gac-btn danger" href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">خروج</a>';
        $out .= '</div></div>';
        return $out;
    }

    /**
     * شورت‌کد دکمه بازکننده پاپ‌آپ.
     *
     * @param array $atts ویژگی‌ها.
     * @return string
     */
    public function popup_shortcode( $atts ) {
        $atts = shortcode_atts(
            array(
                'text'  => $this->core->get( 'popup_button_text', 'ورود / ثبت‌نام' ),
                'class' => '',
                'mode'  => '',
            ),
            $atts,
            'griffin_login_popup'
        );
        if ( is_user_logged_in() ) {
            return '<a class="griffin-popup-trigger " href="' . esc_url( $this->core->dashboard_url() ) . '">حساب کاربری من</a>';
        }
        return '<button type="button" class="griffin-popup-trigger ' . esc_attr( $atts['class'] ) . '" data-gl-open="1" aria-haspopup="dialog">' . esc_html( $atts['text'] ) . '</button>';
    }

    /**
     * شورت‌کد دکمه/لینک ورود.
     *
     * @param array $atts ویژگی‌ها.
     * @return string
     */
    public function button_shortcode( $atts ) {
        $atts = shortcode_atts(
            array(
                'text' => $this->core->get( 'popup_button_text', 'ورود / ثبت‌نام' ),
                'style'=> 'button',
                'class'=> '',
            ),
            $atts,
            'griffin_login_button'
        );
        if ( is_user_logged_in() ) {
            return '<a class="griffin-popup-trigger ' . esc_attr( $atts['class'] ) . '" href="' . esc_url( $this->core->dashboard_url() ) . '">حساب کاربری من</a>';
        }
        $tag = 'link' === $atts['style'] ? 'a' : 'button';
        if ( 'a' === $tag ) {
            return '<a class="griffin-login-link ' . esc_attr( $atts['class'] ) . '" href="' . esc_url( $this->core->login_url() ) . '">' . esc_html( $atts['text'] ) . '</a>';
        }
        return '<button type="button" class="griffin-popup-trigger ' . esc_attr( $atts['class'] ) . '" data-gl-open="1" aria-haspopup="dialog">' . esc_html( $atts['text'] ) . '</button>';
    }

    /**
     * چاپ پاپ‌آپ سراسری و دکمه شناور در پابرگ.
     *
     * @return void
     */
    public function footer_markup() {
        if ( is_admin() || $this->core->current_route() ) {
            return;
        }
        /* پاپ‌آپ سراسری: هرگاه رفتار «پاپ‌آپ» انتخاب شده باشد، مودال باید
           وجود داشته باشد — حتی اگر تشخیص خودکار خاموش باشد، تا دکمهٔ
           شناور و شورت‌کد دکمه همیشه کاری برای انجام دادن داشته باشند. */
        $open_modal = ! is_user_logged_in() && 'popup' === $this->core->get( 'link_mode', 'popup' );
        if ( $open_modal ) {
            echo '<div class="griffin-modal" id="griffin-login-modal" hidden aria-hidden="true">';
            echo '<div class="griffin-modal-backdrop" data-gl-close="1"></div>';
            echo '<div class="griffin-modal-dialog" role="dialog" aria-modal="true" aria-label="ورود و ثبت‌نام">';
            echo '<button type="button" class="griffin-modal-close" data-gl-close="1" aria-label="بستن">&times;</button>';
            echo Griffin_Login_Form::render( $this->core, array( 'context' => 'popup' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo '</div></div>';
        }
        if ( $this->core->get( 'link_floating', 0 ) ) {
            if ( is_user_logged_in() ) {
                $label = '<span class="glf-ico">' . Griffin_Login_Form::icon( 'user' ) . '</span><span>حساب من</span>';
                $href  = $this->core->dashboard_url();
                echo '<a class="griffin-floating" href="' . esc_url( $href ) . '">' . $label . '</a>'; // phpcs:ignore
            } else {
                echo '<button type="button" class="griffin-floating" data-gl-open="1"><span class="glf-ico">' . Griffin_Login_Form::icon( 'user' ) . '</span><span>ورود / ثبت‌نام</span></button>'; // phpcs:ignore
            }
        }
    }

    /* ---------------------------------------------------------------------
     * پردازش فرم‌ها
     * ------------------------------------------------------------------ */

    /**
     * ورود با رمز عبور (نام کاربری، ایمیل یا موبایل).
     *
     * @return void
     */
    public function password_login() {
        Griffin_Login_Security::verify_ajax();
        if ( ! in_array( (string) $this->core->get( 'login_style', 'both' ), array( 'classic', 'both' ), true ) ) {
            Griffin_Login_Security::fail( 'ورود با رمز عبور غیرفعال است.', 403 );
        }

        $login    = isset( $_POST['login'] ) ? sanitize_text_field( wp_unslash( $_POST['login'] ) ) : '';
        $password = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';
        $remember = ! empty( $_POST['remember'] );

        if ( '' === $login || '' === $password ) {
            Griffin_Login_Security::fail( 'نام کاربری و رمز عبور الزامی است.', 400 );
        }

        $limit = (int) $this->core->get( 'max_login_attempts', 5 );
        if ( ! Griffin_Login_Security::allow( 'login', $limit, (int) $this->core->get( 'lockout_minutes', 15 ) * MINUTE_IN_SECONDS, strtolower( $login ) ) ) {
            Griffin_Login_Security::log( 'login_locked', 'limit reached' );
            Griffin_Login_Security::fail( 'تلاش‌های ناموفق بیش از حد مجاز است. چند دقیقه بعد دوباره تلاش کنید.', 429 );
        }

        $user_login = $login;
        if ( is_email( $login ) ) {
            $by_email = get_user_by( 'email', $login );
            if ( $by_email ) {
                $user_login = $by_email->user_login;
            }
        } else {
            $phone = Griffin_Login_Security::phone( $login );
            if ( Griffin_Login_Security::valid_phone( $phone ) ) {
                $found = get_users(
                    array(
                        'meta_key'   => 'griffin_phone',
                        'meta_value' => $phone,
                        'number'     => 1,
                    )
                );
                if ( ! empty( $found ) ) {
                    $user_login = $found[0]->user_login;
                }
            }
        }

        $user = wp_signon(
            array(
                'user_login'    => $user_login,
                'user_password' => $password,
                'remember'      => $remember,
            ),
            is_ssl()
        );

        if ( is_wp_error( $user ) ) {
            Griffin_Login_Security::log( 'password_failed', substr( md5( strtolower( $login ) ), 0, 8 ) );
            Griffin_Login_Security::fail( 'ایمیل یا رمز عبور صحیح نیست.', 401 );
        }

        Griffin_Login_Security::reset( 'login', strtolower( $login ) );
        wp_set_current_user( $user->ID );
        Griffin_Login_Security::log( 'password_login', 'user_id=' . $user->ID );
        wp_send_json_success(
            array(
                'message'  => 'ورود موفق بود.',
                'redirect' => $this->core->redirect_target( 'login' ),
            )
        );
    }

    /**
     * ثبت‌نام کاربر جدید.
     *
     * @return void
     */
    public function register_user() {
        Griffin_Login_Security::verify_ajax();
        if ( ! $this->core->get( 'enable_registration', 1 ) ) {
            Griffin_Login_Security::fail( 'ثبت‌نام در این سایت غیرفعال است.', 403 );
        }
        if ( ! Griffin_Login_Security::allow( 'register', 6, HOUR_IN_SECONDS ) ) {
            Griffin_Login_Security::fail( 'تلاش‌های ثبت‌نام بیش از حد مجاز است. کمی بعد تلاش کنید.', 429 );
        }

        $name  = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
        $user  = isset( $_POST['username'] ) ? sanitize_user( wp_unslash( $_POST['username'] ), true ) : '';
        $email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
        $phone = isset( $_POST['phone'] ) ? Griffin_Login_Security::phone( wp_unslash( $_POST['phone'] ) ) : '';
        $pass  = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';
        $pass2 = isset( $_POST['password2'] ) ? (string) wp_unslash( $_POST['password2'] ) : '';
        $terms = ! empty( $_POST['terms'] );
        $cc    = isset( $_POST['gl_cc'] ) ? preg_replace( '/[^0-9]/', '', (string) wp_unslash( $_POST['gl_cc'] ) ) : '';

        /* شماره‌های خارج از ایران با کد کشور ذخیره می‌شوند. */
        if ( $phone && $cc && '98' !== $cc ) {
            $digits = ltrim( preg_replace( '/[^0-9]/', '', $phone ), '0' );
            $phone  = '+' . $cc . $digits;
        }
        $international = '' !== $phone && '+' === $phone[0];

        /* محدودیت کشور برای ثبت‌نام. */
        $country = isset( $_POST['country'] ) ? strtoupper( preg_replace( '/[^A-Za-z]/', '', (string) wp_unslash( $_POST['country'] ) ) ) : '';
        if ( ! $country ) {
            $country = $this->core->visitor_country();
        }
        if ( ! $this->core->country_allowed( $country ) ) {
            Griffin_Login_Security::fail( 'ثبت‌نام از کشور شما مجاز نیست.', 403 );
        }

        if ( '' !== $email && ! is_email( $email ) ) {
            Griffin_Login_Security::fail( 'آدرس ایمیل معتبر نیست.', 400 );
        }
        if ( '' !== $email && email_exists( $email ) ) {
            Griffin_Login_Security::fail( 'این ایمیل قبلاً ثبت شده است. وارد شوید یا رمز خود را بازیابی کنید.', 409 );
        }
        if ( '' === $email ) {
            /* ثبت‌نام بدون ایمیل: شناسه ساختگی و قابل‌تغییر ساخته می‌شود. */
            $email = $phone ? $phone . '@phone.local' : 'user' . wp_rand( 10000, 99999 ) . '@' . wp_parse_url( home_url(), PHP_URL_HOST );
        }
        if ( '' === $name ) {
            $name = $phone ? $phone : current( explode( '@', $email ) );
        }
        if ( '' === $user ) {
            $user = $phone ? 'u' . preg_replace( '/[^0-9]/', '', $phone ) : sanitize_user( current( explode( '@', $email ) ), true );
        }
        if ( strlen( $user ) < 3 || ! validate_username( $user ) ) {
            Griffin_Login_Security::fail( 'نام کاربری معتبر (حداقل ۳ کاراکتر و بدون فاصله) وارد کنید.', 400 );
        }
        if ( username_exists( $user ) ) {
            $user .= wp_rand( 100, 9999 );
        }

        /* ثبت‌نام بدون رمز (سبک OTP): رمز قوی تصادفی ساخته می‌شود. */
        $otp_register = ! empty( $_POST['otp_register'] );
        if ( $otp_register && '' === $pass ) {
            $pass = wp_generate_password( 16, true, true );
            $pass2 = $pass;
        }

        /* سیاست رمز عبور: طول، حرف بزرگ/کوچک، عدد و کاراکتر ویژه. */
        if ( ! $otp_register && $this->core->get( 'password_policy', 1 ) ) {
            $min   = max( 6, (int) $this->core->get( 'password_min', 8 ) );
            $error = '';
            if ( strlen( $pass ) < $min ) {
                $error = 'رمز عبور باید حداقل ' . $min . ' کاراکتر باشد.';
            } elseif ( $this->core->get( 'password_upper', 1 ) && ! preg_match( '/[A-Z]/', $pass ) ) {
                $error = 'رمز عبور باید حداقل یک حرف بزرگ انگلیسی داشته باشد.';
            } elseif ( ! preg_match( '/[a-z]/', $pass ) ) {
                $error = 'رمز عبور باید حداقل یک حرف کوچک انگلیسی داشته باشد.';
            } elseif ( $this->core->get( 'password_number', 1 ) && ! preg_match( '/[0-9]/', $pass ) ) {
                $error = 'رمز عبور باید حداقل یک عدد داشته باشد.';
            } elseif ( $this->core->get( 'password_symbol', 0 ) && ! preg_match( '/[^A-Za-z0-9]/', $pass ) ) {
                $error = 'رمز عبور باید حداقل یک کاراکتر ویژه (!@#$%) داشته باشد.';
            } elseif ( false !== stripos( $pass, $user ) || ( $email && false !== stripos( $pass, strstr( $email, '@', true ) ) ) ) {
                $error = 'رمز عبور نباید شبیه نام کاربری یا ایمیل باشد.';
            }
            if ( $error ) {
                Griffin_Login_Security::fail( $error, 400 );
            }
        }
        if ( ! $otp_register && strlen( $pass ) < 6 ) {
            Griffin_Login_Security::fail( 'رمز عبور بسیار کوتاه است.', 400 );
        }
        if ( ! $otp_register && $pass !== $pass2 ) {
            Griffin_Login_Security::fail( 'رمز عبور و تکرار آن یکسان نیست.', 400 );
        }
        if ( $this->core->get( 'show_terms', 1 ) && ! $terms ) {
            Griffin_Login_Security::fail( 'پذیرش قوانین سایت الزامی است.', 400 );
        }
        if ( $phone && ! $international && ! Griffin_Login_Security::valid_phone( $phone ) ) {
            Griffin_Login_Security::fail( 'شماره موبایل معتبر نیست (مثال: 09121234567).', 400 );
        }
        if ( $phone ) {
            $taken = get_users(
                array(
                    'meta_key'   => 'griffin_phone',
                    'meta_value' => $phone,
                    'number'     => 1,
                )
            );
            if ( ! empty( $taken ) ) {
                Griffin_Login_Security::fail( 'این شماره موبایل قبلاً ثبت شده است.', 409 );
            }
        }
        if ( 'otp' === (string) $this->core->get( 'login_style', 'both' ) && ! $phone ) {
            Griffin_Login_Security::fail( 'شماره موبایل الزامی است.', 400 );
        }

        /* کد ملی. */
        $national_id = isset( $_POST['national_id'] ) ? preg_replace( '/[^0-9]/', '', (string) wp_unslash( $_POST['national_id'] ) ) : '';
        if ( '' !== $national_id && ! Griffin_Login_Security::valid_national_id( $national_id ) ) {
            Griffin_Login_Security::fail( 'کد ملی واردشده معتبر نیست.', 400 );
        }
        if ( '' === $national_id && $this->core->get( 'national_id_required', 0 ) ) {
            Griffin_Login_Security::fail( 'کد ملی الزامی است.', 400 );
        }

        /* فیلدهای اختیاری: کد پستی، نشانی و شماره ثابت (پیش از ساخت کاربر بررسی می‌شوند). */
        $postal = isset( $_POST['postal_code'] ) ? preg_replace( '/[^0-9]/', '', (string) wp_unslash( $_POST['postal_code'] ) ) : '';
        if ( '' === $postal && $this->core->get( 'postal_required', 0 ) ) {
            Griffin_Login_Security::fail( 'کد پستی الزامی است.', 400 );
        }
        $address = isset( $_POST['address'] ) ? sanitize_textarea_field( wp_unslash( $_POST['address'] ) ) : '';
        if ( '' === $address && $this->core->get( 'address_required', 0 ) ) {
            Griffin_Login_Security::fail( 'نشانی الزامی است.', 400 );
        }
        $landline = isset( $_POST['landline'] ) ? preg_replace( '/[^0-9+]/', '', (string) wp_unslash( $_POST['landline'] ) ) : '';
        if ( '' === $landline && $this->core->get( 'landline_required', 0 ) ) {
            Griffin_Login_Security::fail( 'شماره ثابت الزامی است.', 400 );
        }

        $role = $this->core->get( 'register_role', 'customer' );
        if ( ! get_role( $role ) ) {
            $role = get_option( 'default_role', 'subscriber' );
        }

        $user_id = wp_insert_user(
            array(
                'user_login'   => $user,
                'user_email'   => $email,
                'user_pass'    => $pass,
                'display_name' => $name,
                'first_name'   => $name,
                'role'         => $role,
            )
        );
        if ( is_wp_error( $user_id ) ) {
            Griffin_Login_Security::fail( $user_id->get_error_message(), 400 );
        }

        if ( $phone ) {
            update_user_meta( $user_id, 'griffin_phone', $phone );
        }
        /* ذخیره فیلدهای اختیاری. */
        if ( '' !== $postal ) {
            update_user_meta( $user_id, 'griffin_postal_code', $postal );
        }
        if ( '' !== $address ) {
            update_user_meta( $user_id, 'griffin_address', $address );
        }
        if ( '' !== $landline ) {
            update_user_meta( $user_id, 'griffin_landline', $landline );
        }
        if ( '' !== $national_id ) {
            update_user_meta( $user_id, 'griffin_national_id', $national_id );
        }
        if ( $country ) {
            update_user_meta( $user_id, 'griffin_country', $country );
        }
        /* فیلدهای سفارشی. */
        if ( ! empty( $_POST['gl_custom'] ) && is_array( $_POST['gl_custom'] ) ) {
            foreach ( wp_unslash( $_POST['gl_custom'] ) as $ck => $cv ) {
                $ck = sanitize_key( $ck );
                if ( '' === $ck || ! is_scalar( $cv ) ) {
                    continue;
                }
                update_user_meta( $user_id, 'griffin_cf_' . $ck, sanitize_text_field( (string) $cv ) );
            }
        }
        /* تاریخ تولد شمسی → میلادی. */
        if ( ! empty( $_POST['gl_bd'] ) && is_array( $_POST['gl_bd'] ) ) {
            $bd = wp_unslash( $_POST['gl_bd'] );
            $bd = array( 'd' => (int) $bd['d'], 'm' => (int) $bd['m'], 'y' => (int) $bd['y'] );
            if ( $bd['d'] && $bd['m'] && $bd['y'] ) {
                update_user_meta( $user_id, 'griffin_birthdate_jalali', $bd['y'] . '-' . $bd['m'] . '-' . $bd['d'] );
            }
        }
        update_user_meta( $user_id, 'griffin_register_source', 'griffin-login' );
        Griffin_Login_Security::log( 'register', 'user_id=' . $user_id );

        if ( function_exists( 'wp_new_user_notification' ) ) {
            wp_new_user_notification( $user_id, null, 'both' );
        }

        $redirect = $this->core->redirect_target( 'register' );
        if ( $this->core->get( 'auto_login_register', 1 ) ) {
            wp_set_current_user( $user_id );
            wp_set_auth_cookie( $user_id, true, is_ssl() );
        } else {
            $redirect = $this->core->login_url( array( 'registered' => '1' ) );
        }

        wp_send_json_success(
            array(
                'message'  => 'حساب کاربری شما ساخته شد.',
                'redirect' => $redirect,
            )
        );
    }

    /**
     * درخواست بازیابی رمز.
     *
     * @return void
     */
    public function lost_password() {
        Griffin_Login_Security::verify_ajax();
        if ( ! Griffin_Login_Security::allow( 'lost_password', 5, HOUR_IN_SECONDS ) ) {
            Griffin_Login_Security::fail( 'درخواست‌های بازیابی بیش از حد مجاز است؛ بعداً تلاش کنید.', 429 );
        }
        $account = isset( $_POST['account'] ) ? sanitize_text_field( wp_unslash( $_POST['account'] ) ) : '';
        if ( '' === $account ) {
            Griffin_Login_Security::fail( 'ایمیل یا نام کاربری را وارد کنید.', 400 );
        }
        $user = get_user_by( 'email', $account );
        if ( ! $user ) {
            $user = get_user_by( 'login', $account );
        }
        if ( $user ) {
            retrieve_password( $user->user_login );
        }
        wp_send_json_success( array( 'message' => 'اگر حسابی با این اطلاعات وجود داشته باشد، لینک بازیابی ارسال می‌شود.' ) );
    }

    /**
     * افزودن/حذف علاقه‌مندی.
     *
     * @return void
     */
    public function wishlist_toggle() {
        if ( ! check_ajax_referer( 'griffin_login_nonce', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => 'نشست منقضی شده است.' ), 403 );
        }
        $product = isset( $_POST['product'] ) ? absint( $_POST['product'] ) : 0;
        if ( ! $product ) {
            wp_send_json_error( array( 'message' => 'محصول نامعتبر است.' ), 400 );
        }
        $state = Griffin_Login_Store::wishlist_toggle( get_current_user_id(), $product );
        wp_send_json_success(
            array(
                'added'   => $state,
                'message' => $state ? 'به علاقه‌مندی‌ها افزوده شد.' : 'از علاقه‌مندی‌ها حذف شد.',
            )
        );
    }

    /**
     * درخواست علاقه‌مندی برای مهمان.
     *
     * @return void
     */
    public function wishlist_guest() {
        /* صفحهٔ بازگشت: از جاوااسکریپت می‌آید؛ در غير اين صورت همان صفحهٔ جاری/خانه.
           بدون این، مهمان پس از ورود به admin-ajax.php می‌رسید نه صفحهٔ محصول. */
        $back = '';
        if ( isset( $_POST['page'] ) ) {
            $candidate = esc_url_raw( wp_unslash( $_POST['page'] ) );
            if ( $candidate && 0 === strpos( $candidate, home_url( '/' ) ) ) {
                $back = $candidate;
            }
        }
        if ( ! $back ) {
            $ref = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
            if ( $ref && 0 === strpos( $ref, home_url( '/' ) ) ) {
                $back = $ref;
            }
        }
        if ( ! $back ) {
            $back = home_url( '/' );
        }
        wp_send_json_error(
            array(
                'message'  => 'برای ذخیره علاقه‌مندی‌ها وارد شوید.',
                'redirect' => $this->core->login_url( array( 'redirect_to' => $back ) ),
            ),
            401
        );
    }

    /**
     * نشانی صفحه جاری.
     *
     * @return string
     */
    private function current_url() {
        $scheme = is_ssl() ? 'https' : 'http';
        $host   = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
        $uri    = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
        return $host ? $scheme . '://' . $host . $uri : home_url( '/' );
    }

    /**
     * دکمه علاقه‌مندی در صفحه محصول.
     *
     * @return void
     */
    public function wishlist_button() {
        global $product;
        if ( ! $product || ! is_object( $product ) ) {
            return;
        }
        $in_list = is_user_logged_in() && in_array( (int) $product->get_id(), Griffin_Login_Store::wishlist( get_current_user_id() ), true );
        echo '<button type="button" class="griffin-wish griffin-wish-single" data-gl-wish="' . esc_attr( (string) $product->get_id() ) . '" aria-pressed="' . ( $in_list ? 'true' : 'false' ) . '">';
        echo '<svg viewBox="0 0 24 24" fill="' . ( $in_list ? 'currentColor' : 'none' ) . '" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 20.3 4.7 13a4.8 4.8 0 0 1 0-6.8 4.8 4.8 0 0 1 6.8 0l.5.5.5-.5a4.8 4.8 0 0 1 6.8 0 4.8 4.8 0 0 1 0 6.8Z"/></svg>';
        echo '</button>';
    }

    /**
     * دکمهٔ قلب روی کارت محصول در فروشگاه/حلقه‌ها.
     *
     * @return void
     */
    public function wishlist_loop_button() {
        global $product;
        if ( ! $product || ! is_object( $product ) ) {
            return;
        }
        $in_list = is_user_logged_in() && in_array( (int) $product->get_id(), Griffin_Login_Store::wishlist( get_current_user_id() ), true );
        echo '<button type="button" class="griffin-wish griffin-wish-loop' . ( $in_list ? ' is-on' : '' ) . '" data-gl-wish="' . esc_attr( (string) $product->get_id() ) . '" aria-pressed="' . ( $in_list ? 'true' : 'false' ) . '" aria-label="افزودن به علاقه‌مندی‌ها">';
        echo '<svg viewBox="0 0 24 24" fill="' . ( $in_list ? 'currentColor' : 'none' ) . '" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 20.3 4.7 13a4.8 4.8 0 0 1 0-6.8 4.8 4.8 0 0 1 6.8 0l.5.5.5-.5a4.8 4.8 0 0 1 6.8 0 4.8 4.8 0 0 1 0 6.8Z"/></svg>';
        echo '</button>';
    }

    /**
     * مسیرهای REST علاقه‌مندی.
     *
     * @return void
     */
    public function rest_routes() {
        register_rest_route(
            'griffin/v1',
            '/wishlist',
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'rest_wishlist_get' ),
                'permission_callback' => '__return_true',
            )
        );
        register_rest_route(
            'griffin/v1',
            '/wishlist',
            array(
                'methods'             => 'POST',
                'callback'            => array( $this, 'rest_wishlist_toggle' ),
                'permission_callback' => '__return_true',
                'args'                => array(
                    'product' => array( 'type' => 'integer', 'required' => true ),
                ),
            )
        );
    }

    /**
     * GET /wp-json/griffin/v1/wishlist
     *
     * @return WP_REST_Response
     */
    public function rest_wishlist_get() {
        if ( ! is_user_logged_in() ) {
            return new WP_REST_Response( array( 'items' => array(), 'count' => 0, 'logged_in' => false, 'redirect' => $this->core->login_url() ), 200 );
        }
        $items = Griffin_Login_Store::wishlist( get_current_user_id() );
        return new WP_REST_Response( array( 'items' => $items, 'count' => count( $items ), 'logged_in' => true ), 200 );
    }

    /**
     * POST /wp-json/griffin/v1/wishlist
     *
     * @param WP_REST_Request $request درخواست.
     * @return WP_REST_Response
     */
    public function rest_wishlist_toggle( $request ) {
        if ( ! is_user_logged_in() ) {
            $back = $request->get_param( 'page' );
            $back = is_string( $back ) && 0 === strpos( esc_url_raw( $back ), home_url( '/' ) ) ? esc_url_raw( $back ) : '';
            return new WP_REST_Response(
                array( 'logged_in' => false, 'redirect' => $this->core->login_url( $back ? array( 'redirect_to' => $back ) : array() ) ),
                401
            );
        }
        $added = Griffin_Login_Store::wishlist_toggle( get_current_user_id(), (int) $request->get_param( 'product' ) );
        $items = Griffin_Login_Store::wishlist( get_current_user_id() );
        return new WP_REST_Response( array( 'logged_in' => true, 'added' => $added, 'count' => count( $items ), 'items' => $items ), 200 );
    }

    /**
     * تضمین وجود برگهٔ «علاقه‌مندی‌ها» با شورت‌کد.
     *
     * @return void
     */
    public function ensure_wishlist_page() {
        if ( get_option( 'griffin_wishlist_page' ) ) {
            $page = get_post( (int) get_option( 'griffin_wishlist_page' ) );
            if ( $page && 'publish' === $page->post_status ) {
                return;
            }
        }
        $found    = get_posts(
            array(
                'post_type'   => 'page',
                'post_status' => 'publish',
                'name'        => 'wishlist',
                'numberposts' => 1,
            )
        );
        if ( ! empty( $found ) ) {
            update_option( 'griffin_wishlist_page', (int) $found[0]->ID );
            return;
        }
        $id = wp_insert_post(
            array(
                'post_type'    => 'page',
                'post_title'   => 'علاقه‌مندی‌های من',
                'post_name'    => 'wishlist',
                'post_content' => '[griffin_wishlist]',
                'post_status'  => 'publish',
            )
        );
        if ( $id && ! is_wp_error( $id ) ) {
            update_option( 'griffin_wishlist_page', (int) $id );
        }
    }

    /**
     * شورت‌کد صفحهٔ علاقه‌مندی‌ها.
     *
     * @return string
     */
    public function shortcode_wishlist() {
        if ( ! is_user_logged_in() ) {
            return '<div class="griffin-wish-page"><p>' . esc_html( 'برای مشاهدهٔ علاقه‌مندی‌ها وارد حساب خود شوید.' ) . '</p>'
                . '<a class="griffin-wish-login" href="' . esc_url( $this->core->login_url( array( 'redirect_to' => $this->current_url() ) ) ) . '">' . esc_html( 'ورود / ثبت‌نام' ) . '</a></div>';
        }
        $items = Griffin_Login_Store::wishlist( get_current_user_id() );
        if ( empty( $items ) ) {
            return '<div class="griffin-wish-page"><p>' . esc_html( 'هنوز محصولی به علاقه‌مندی‌ها اضافه نکرده‌اید.' ) . '</p></div>';
        }
        $out = '<div class="griffin-wish-page"><ul class="griffin-wish-grid">';
        foreach ( $items as $pid ) {
            $post = get_post( $pid );
            if ( ! $post || 'publish' !== $post->post_status ) {
                continue;
            }
            $img = get_the_post_thumbnail_url( $pid, 'medium' );
            $out .= '<li class="griffin-wish-card">';
            $out .= '<a href="' . esc_url( get_permalink( $pid ) ) . '">';
            $out .= $img ? '<img src="' . esc_url( $img ) . '" alt="" loading="lazy" />' : '';
            $out .= '<span class="griffin-wish-name">' . esc_html( get_the_title( $pid ) ) . '</span></a>';
            $out .= '<button type="button" class="griffin-wish is-on" data-gl-wish="' . esc_attr( (string) $pid ) . '" aria-pressed="true">';
            $out .= '<svg viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 20.3 4.7 13a4.8 4.8 0 0 1 0-6.8 4.8 4.8 0 0 1 6.8 0l.5.5.5-.5a4.8 4.8 0 0 1 6.8 0 4.8 4.8 0 0 1 0 6.8Z"/></svg>';
            $out .= '<span>حذف</span></button></li>';
        }
        $out .= '</ul></div>';
        return $out;
    }

    /**
     * شورت‌کد شمارندهٔ علاقه‌مندی برای هدر سایت.
     *
     * @return string
     */
    public function shortcode_wishlist_count() {
        $count = is_user_logged_in() ? count( Griffin_Login_Store::wishlist( get_current_user_id() ) ) : 0;
        $url   = get_permalink( (int) get_option( 'griffin_wishlist_page' ) );
        if ( ! $url ) {
            $url = home_url( '/wishlist/' );
        }
        return '<a class="griffin-wish-counter" href="' . esc_url( $url ) . '" aria-label="علاقه‌مندی‌های من">'
            . '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" width="20" height="20"><path d="M12 20.3 4.7 13a4.8 4.8 0 0 1 0-6.8 4.8 4.8 0 0 1 6.8 0l.5.5.5-.5a4.8 4.8 0 0 1 6.8 0 4.8 4.8 0 0 1 0 6.8Z"/></svg>'
            . '<span class="griffin-wish-num">' . esc_html( number_format_i18n( $count ) ) . '</span></a>';
    }

    /* ---------------------------------------------------------------------
     * اشتراک و کاربر ویژه (Pro)
     * ------------------------------------------------------------------ */

    /**
     * محتوای فقط برای کاربران ویژه: [griffin_pro]...[/griffin_pro]
     *
     * @param array  $atts    ویژگی‌ها.
     * @param string $content محتوا.
     * @return string
     */
    public function shortcode_pro( $atts, $content = '' ) {
        $atts = shortcode_atts( array( 'plan' => '' ), $atts, 'griffin_pro' );
        if ( ! $this->core->get( 'pro_enable', 0 ) ) {
            return do_shortcode( (string) $content );
        }
        if ( '' !== $atts['plan'] ) {
            if ( Griffin_Login_Store::has_plan( $atts['plan'] ) ) {
                return do_shortcode( (string) $content );
            }
        } elseif ( Griffin_Login_Store::is_pro() ) {
            return do_shortcode( (string) $content );
        }
        $login = $this->core->login_url( array( 'redirect_to' => $this->current_url() ) );
        return '<div class="griffin-pro-lock"><p>' . esc_html( $this->core->get( 'pro_lock_message', 'این بخش فقط برای کاربران ویژه (Pro) فعال است.' ) ) . '</p>'
            . '<a class="griffin-pro-cta" href="' . esc_url( $login ) . '">' . esc_html( 'ورود / ارتقای اشتراک' ) . '</a></div>';
    }

    /**
     * شورت‌کد قفل محتوا با سطح اشتراک: [griffin_lock plan="premium"]…[/griffin_lock]
     *
     * @param array  $atts    ویژگی‌ها.
     * @param string $content محتوا.
     * @return string
     */
    public function shortcode_lock( $atts, $content = '' ) {
        return $this->shortcode_pro( $atts, $content );
    }

    /**
     * متاباکس «سطح اشتراک لازم» برای برگه‌ها/نوشته‌ها/محصولات.
     *
     * @return void
     */
    public function lock_metabox() {
        $screens = array( 'post', 'page' );
        if ( Griffin_Login::has_woocommerce() ) {
            $screens[] = 'product';
        }
        foreach ( $screens as $screen ) {
            add_meta_box(
                'griffin_lock_plan',
                'قفل اشتراکی گرافین',
                array( $this, 'lock_metabox_html' ),
                $screen,
                'side',
                'default'
            );
        }
    }

    /**
     * HTML متاباکس قفل اشتراکی.
     *
     * @param WP_Post $post نوشته جاری.
     * @return void
     */
    public function lock_metabox_html( $post ) {
        wp_nonce_field( 'griffin_lock_save', 'griffin_lock_nonce' );
        $value = (string) get_post_meta( $post->ID, '_griffin_lock_plan', true );
        echo '<p class="description">این محتوا فقط برای دارندگان طرح انتخابی نمایش داده می‌شود. برای غیرفعال‌کردن، «بدون قفل» را برگزینید.</p>';
        echo '<select name="griffin_lock_plan" style="width:100%">';
        echo '<option value=""' . selected( $value, '', false ) . '>بدون قفل</option>';
        foreach ( array( 'pro', 'premium', 'vip' ) as $plan ) {
            echo '<option value="' . esc_attr( $plan ) . '"' . selected( $value, $plan, false ) . '>' . esc_html( $plan ) . '</option>';
        }
        echo '</select>';
    }

    /**
     * ذخیرهٔ متای قفل اشتراکی.
     *
     * @param int $post_id شناسه نوشته.
     * @return void
     */
    public function lock_metabox_save( $post_id ) {
        if ( ! isset( $_POST['griffin_lock_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['griffin_lock_nonce'] ) ), 'griffin_lock_save' ) ) {
            return;
        }
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }
        $plan = isset( $_POST['griffin_lock_plan'] ) ? sanitize_key( wp_unslash( $_POST['griffin_lock_plan'] ) ) : '';
        if ( '' === $plan ) {
            delete_post_meta( $post_id, '_griffin_lock_plan' );
        } else {
            update_post_meta( $post_id, '_griffin_lock_plan', $plan );
        }
    }

    /**
     * قفل محتوای برگه/نوشته بر اساس سطح اشتراک.
     *
     * @param string $content محتوا.
     * @return string
     */
    public function lock_content( $content ) {
        if ( ! $this->core->get( 'pro_enable', 0 ) || is_admin() || is_feed() || is_embed() ) {
            return $content;
        }
        if ( ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
            return $content;
        }
        $plan = (string) get_post_meta( get_the_ID(), '_griffin_lock_plan', true );
        if ( '' === $plan ) {
            return $content;
        }
        if ( Griffin_Login_Store::has_plan( $plan ) ) {
            return $content;
        }
        $login = $this->core->login_url( array( 'redirect_to' => $this->current_url() ) );
        return '<div class="griffin-pro-lock"><p>' . esc_html( $this->core->get( 'pro_lock_message', 'این بخش فقط برای کاربران ویژه (Pro) فعال است.' ) ) . '</p>'
            . '<p class="griffin-pro-plan">سطح لازم: <strong>' . esc_html( $plan ) . '</strong></p>'
            . '<a class="griffin-pro-cta" href="' . esc_url( $login ) . '">' . esc_html( 'ورود / ارتقای اشتراک' ) . '</a></div>';
    }

    /**
     * فیلتر کردن فایل‌های قابل دانلود برای کاربران بدون اشتراک لازم.
     *
     * @param array $downloads فایل‌ها.
     * @return array
     */
    public function lock_downloads( $downloads ) {
        if ( ! $this->core->get( 'pro_enable', 0 ) || ! is_array( $downloads ) ) {
            return $downloads;
        }
        $out = array();
        foreach ( $downloads as $download ) {
            $product_id = isset( $download['product_id'] ) ? absint( $download['product_id'] ) : 0;
            $plan       = $product_id ? (string) get_post_meta( $product_id, '_griffin_lock_plan', true ) : '';
            if ( '' !== $plan && ! Griffin_Login_Store::has_plan( $plan ) ) {
                continue;
            }
            $out[] = $download;
        }
        return $out;
    }

    /**
     * ممنوع‌کردن خرید محصولات ویژه برای کاربران عادی.
     *
     * @param bool     $purchasable وضعیت فعلی.
     * @param WC_Product $product    محصول.
     * @return bool
     */
    public function pro_purchasable( $purchasable, $product ) {
        if ( ! $purchasable || ! $product || ! $this->core->get( 'pro_enable', 0 ) ) {
            return $purchasable;
        }
        $ids = array_filter( array_map( 'absint', explode( ',', (string) $this->core->get( 'pro_products', '' ) ) ) );
        if ( empty( $ids ) || ! in_array( $product->get_id(), $ids, true ) ) {
            return $purchasable;
        }
        return Griffin_Login_Store::is_pro();
    }

    /**
     * پیام قفل روی صفحهٔ محصول ویژه برای کاربران عادی.
     *
     * @return void
     */
    public function pro_product_notice() {
        global $product;
        if ( ! $product || ! $this->core->get( 'pro_enable', 0 ) ) {
            return;
        }
        $ids = array_filter( array_map( 'absint', explode( ',', (string) $this->core->get( 'pro_products', '' ) ) ) );
        if ( empty( $ids ) || ! in_array( $product->get_id(), $ids, true ) || Griffin_Login_Store::is_pro() ) {
            return;
        }
        echo '<div class="griffin-pro-lock woocommerce-info"><p>' . esc_html( $this->core->get( 'pro_lock_message', 'این بخش فقط برای کاربران ویژه (Pro) فعال است.' ) ) . '</p>'
            . '<a class="griffin-pro-cta" href="' . esc_url( $this->core->login_url() ) . '">' . esc_html( 'ورود / ارتقای اشتراک' ) . '</a></div>';
    }

    /* ---------------------------------------------------------------------
     * اتصال به وردپرس و ووکامرس
     * ------------------------------------------------------------------ */

    /**
     * جایگزینی نشانی ورود وردپرس.
     *
     * @param string $url      نشانی.
     * @param string $redirect بازگشت.
     * @return string
     */
    public function filter_login_url( $url, $redirect = '' ) {
        if ( ! $this->core->get( 'replace_wp_login' ) || is_admin() || is_user_logged_in() ) {
            return $url;
        }
        $args = array();
        if ( $redirect ) {
            $args['redirect_to'] = $redirect;
        }
        return $this->core->login_url( $args );
    }

    /**
     * جایگزینی نشانی ثبت‌نام.
     *
     * @param string $url نشانی.
     * @return string
     */
    public function filter_registration_url( $url ) {
        if ( ! $this->core->get( 'replace_wp_login' ) || is_admin() ) {
            return $url;
        }
        return $this->core->register_url();
    }

    /**
     * جایگزینی نشانی بازیابی رمز.
     *
     * @param string $url نشانی.
     * @return string
     */
    public function filter_lost_url( $url ) {
        if ( ! $this->core->get( 'replace_wp_login' ) || is_admin() ) {
            return $url;
        }
        return $this->core->login_url( array( 'view' => 'lost' ) );
    }

    /**
     * بازنویسی لینک ثبت‌نام در متن‌های وردپرس.
     *
     * @param string $link پیوند آماده.
     * @return string
     */
    public function filter_register_link( $link ) {
        if ( ! $this->core->get( 'replace_wp_login' ) || is_admin() ) {
            return $link;
        }
        return '<a href="' . esc_url( $this->core->register_url() ) . '">' . esc_html__( 'Register', 'griffin-login' ) . '</a>';
    }

    /**
     * هدایت wp-login.php به فرم افزونه.
     *
     * @return void
     */
    public function redirect_wp_login() {
        if ( ! $this->core->get( 'replace_wp_login' ) || is_user_logged_in() ) {
            return;
        }
        $action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
        if ( in_array( $action, array( 'logout', 'lostpassword', 'retrievepassword', 'resetpass', 'rp', 'postpass', 'confirmaction' ), true ) ) {
            return;
        }
        $redirect = ( isset( $_REQUEST['redirect_to'] ) && is_string( $_REQUEST['redirect_to'] ) ) ? wp_validate_redirect( wp_unslash( $_REQUEST['redirect_to'] ), '' ) : '';
        $args     = array();
        if ( $redirect ) {
            $args['redirect_to'] = $redirect;
        }
        if ( 'register' === $action ) {
            $args['mode'] = 'register';
        }
        wp_safe_redirect( $this->core->login_url( $args ) );
        exit;
    }

    /**
     * افزودن آیتم ورود/حساب به منوی سایت.
     *
     * @param string $items آیتم‌ها.
     * @param object $args  آرگومان‌های منو.
     * @return string
     */
    public function menu_item( $items, $args ) {
        if ( ! $this->core->get( 'link_menu', 0 ) || $this->menu_added ) {
            return $items;
        }
        if ( ! is_object( $args ) || empty( $args->theme_location ) ) {
            return $items;
        }
        $this->menu_added = true;
        if ( is_user_logged_in() ) {
            $label = 'حساب کاربری من';
            $href  = $this->core->dashboard_url();
            $class = 'griffin-menu-account';
        } else {
            $label = $this->core->get( 'popup_button_text', 'ورود / ثبت‌نام' );
            $href  = $this->core->login_url();
            $class = 'griffin-menu-login';
        }
        return $items . '<li class="menu-item ' . esc_attr( $class ) . '"><a href="' . esc_url( $href ) . '">' . esc_html( $label ) . '</a></li>';
    }
}
