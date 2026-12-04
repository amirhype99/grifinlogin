<?php
/**
 * داشبورد فارسی کاربر و مدیر (بدون وابستگی به قالب سایت).
 *
 * @package GriffinLogin
 */

defined( 'ABSPATH' ) || exit;

class Griffin_Login_Dashboard {

    /** @var Griffin_Login_Dashboard|null */
    private static $instance = null;

    /** @var Griffin_Login */
    public $core;

    /** @var bool دسترسی مدیریت */
    public $is_admin = false;

    /**
     * نمونه یگانه.
     *
     * @param Griffin_Login $core هسته.
     * @return Griffin_Login_Dashboard
     */
    public static function instance( $core = null ) {
        if ( null === self::$instance && $core ) {
            self::$instance = new self( $core );
        }
        return self::$instance;
    }

    /**
     * سازنده.
     *
     * @param Griffin_Login $core هسته.
     */
    private function __construct( $core ) {
        $this->core = $core;
        add_action( 'admin_post_griffin_dash', array( $this, 'handle_action' ) );
        add_action( 'admin_post_nopriv_griffin_dash', array( $this, 'handle_guest' ) );
    }

    /* ---------------------------------------------------------------------
     * مسیر و ساختار
     * ------------------------------------------------------------------ */

    /**
     * رندر مسیر داشبورد.
     *
     * @return void
     */
    public function render_route() {
        if ( ! $this->core->get( 'enable_dashboard', 1 ) ) {
            wp_safe_redirect( home_url( '/' ) );
            exit;
        }
        if ( ! is_user_logged_in() ) {
            wp_safe_redirect( $this->core->login_url( array( 'redirect_to' => $this->core->dashboard_url() ) ) );
            exit;
        }

        $this->is_admin = current_user_can( 'manage_options' ) || current_user_can( 'manage_woocommerce' );
        $view           = $this->current_view();
        if ( ! $this->allowed( $view ) ) {
            $view = 'overview';
        }

        ob_start();
        $this->render_section( $view );
        $content = ob_get_clean();

$user = wp_get_current_user();

        list( $primary, $style, $radius ) = $this->core->dash_palette();
        $layout    = 'theme' === $this->core->get( 'dash_layout', 'standalone' ) ? 'theme' : 'standalone';
        $custom_css = (string) $this->core->get( 'custom_css', '' );

        $griffin_dash = array(
            'title'      => $this->section_label( $view ),
            'subtitle'   => $this->section_subtitle( $view ),
            'nav'        => $this->nav(),
            'user'       => $user,
            'wallet'     => Griffin_Login_Store::wallet_balance( $user->ID ),
            'style'      => $style,
            'content'    => $content,
            'base'       => $this->core->dashboard_url(),
            'view'       => $view,
            'is_admin'   => $this->is_admin,
            'primary'    => $primary,
            'radius'     => $radius,
            'layout'     => $layout,
            'custom_css' => $custom_css,
            'site'       => get_bloginfo( 'name' ),
            'avatar'     => get_avatar_url( $user->ID, array( 'size' => 96 ) ),
            'dash'       => $this,
        );

        nocache_headers();
        status_header( 200 );
        include GRIFFIN_LOGIN_PATH . ( 'theme' === $layout ? 'templates/embed.php' : 'templates/dashboard.php' );
        exit;
    }

    /**
     * نمای جاری.
     *
     * @return string
     */
    public function current_view() {
        /* sanitize_key خط تیره را حذف می‌کند و a-orders را خراب می‌کند؛ الگوی امن با خط تیره. */
        $view = isset( $_GET['view'] ) ? preg_replace( '/[^a-z0-9_\\-]/', '', sanitize_text_field( wp_unslash( $_GET['view'] ) ) ) : 'overview';
        return $view ? $view : 'overview';
    }

    /**
     * فهرست بخش‌ها: کلید => برچسب، گروه، زیرعنوان، آیکون.
     *
     * @return array
     */
    public function sections() {
        return array(
            'overview'    => array( 'نمای کلی', 'user', 'داشبورد', 'grid' ),
            'profile'     => array( 'اطلاعات کاربری', 'user', 'اطلاعات حساب کاربری', 'user' ),
            'orders'      => array( 'سفارش‌ها', 'user', 'پیگیری سفارش‌های من', 'bag' ),
            'payments'    => array( 'پرداخت‌ها', 'user', 'تراکنش‌ها و روش‌های پرداخت', 'card' ),
            'downloads'   => array( 'دانلودها', 'user', 'فایل‌های خریداری‌شده', 'download' ),
            'wallet'      => array( 'کیف پول', 'user', 'موجودی و شارژ حساب', 'wallet' ),
            'coupons'     => array( 'تخفیف‌ها', 'user', 'کدهای تخفیف فعال', 'tag' ),
            'wishlist'    => array( 'علاقه‌مندی‌ها', 'user', 'محصولات ذخیره‌شده', 'heart' ),
            'tickets'     => array( 'تیکت پشتیبانی', 'user', 'گفت‌وگو با پشتیبانی', 'ticket' ),
            'plans'       => array( 'طرح‌ها', 'user', 'اشتراک و عضویت ویژه', 'crown' ),
            'partner'     => array( 'درخواست همکاری', 'user', 'همکاری و نمایندگی', 'handshake' ),
            'settings'    => array( 'تنظیمات حساب', 'user', 'رمز عبور و اعلان‌ها', 'settings' ),
            'a-users'     => array( 'مدیریت کاربران', 'admin', 'کاربران سایت', 'users' ),
            'a-roles'     => array( 'مدیریت نقش‌ها', 'admin', 'نقش‌ها و دسترسی‌ها', 'shield' ),
            'a-orders'    => array( 'مدیریت سفارش‌ها', 'admin', 'همه سفارش‌های فروشگاه', 'bag' ),
            'a-tickets'   => array( 'پیام‌ها و تیکت‌ها', 'admin', 'صندوق پشتیبانی', 'ticket' ),
            'a-wallet'    => array( 'درخواست‌های کیف پول', 'admin', 'تأیید شارژ کاربران', 'wallet' ),
            'a-coupons'   => array( 'تعریف کد تخفیف', 'admin', 'ساخت و مدیریت کوپن', 'tag' ),
            'a-plans'     => array( 'مدیریت طرح‌ها', 'admin', 'طرح‌های عضویت', 'crown' ),
            'a-subs'      => array( 'اشتراک‌های ویژه', 'admin', 'تخصیص و مدیریت کاربران Pro', 'crown' ),
            'a-marketing' => array( 'بازاریابی', 'admin', 'کمپین‌ها و پیام‌ها', 'megaphone' ),
            'a-channels'  => array( 'کانال‌ها', 'admin', 'اتصال پیام‌رسان‌ها', 'share' ),
            'a-partners'  => array( 'درخواست‌های همکاری', 'admin', 'بررسی درخواست نمایندگی', 'handshake' ),
            'a-reports'   => array( 'گزارش‌ها', 'admin', 'آمار و رخدادهای سیستم', 'chart' ),
        );
    }

    /**
     * برچسب بخش.
     *
     * @param string $view کلید.
     * @return string
     */
    public function section_label( $view ) {
        $sections = $this->sections();
        return isset( $sections[ $view ] ) ? $sections[ $view ][0] : 'داشبورد';
    }

    /**
     * زیرعنوان بخش.
     *
     * @param string $view کلید.
     * @return string
     */
    public function section_subtitle( $view ) {
        $sections = $this->sections();
        return isset( $sections[ $view ] ) ? $sections[ $view ][2] : '';
    }

    /**
     * دسترسی به بخش.
     *
     * @param string $view کلید.
     * @return bool
     */
    public function allowed( $view ) {
        $sections = $this->sections();
        if ( ! isset( $sections[ $view ] ) ) {
            return false;
        }
        if ( 'admin' === $sections[ $view ][1] && ! $this->is_admin ) {
            return false;
        }
        if ( 'wallet' === $view && ! $this->core->get( 'dash_wallet', 1 ) ) {
            return false;
        }
        if ( 'downloads' === $view && ! $this->core->get( 'dash_downloads', 1 ) ) {
            return false;
        }
        if ( 'tickets' === $view && ! $this->core->get( 'dash_tickets', 1 ) ) {
            return false;
        }
        if ( 'partner' === $view && ! $this->core->get( 'dash_partner', 1 ) ) {
            return false;
        }
        if ( 'wishlist' === $view && ! $this->core->get( 'dash_wishlist', 1 ) ) {
            return false;
        }
        if ( 'a-marketing' === $view && ! $this->core->get( 'dash_marketing', 1 ) ) {
            return false;
        }
        return true;
    }

    /**
     * ساختار منو.
     *
     * @return array
     */
    public function nav() {
        $sections = $this->sections();
        $groups   = array();
        foreach ( $sections as $key => $data ) {
            if ( ! $this->allowed( $key ) ) {
                continue;
            }
            $group = $data[1];
            if ( ! isset( $groups[ $group ] ) ) {
                $groups[ $group ] = array(
                    'label' => 'admin' === $group ? 'مدیریت سایت' : 'حساب من',
                    'items' => array(),
                );
            }
            $groups[ $group ]['items'][] = array(
                'key'   => $key,
                'label' => $data[0],
                'icon'  => $data[3],
            );
        }
        return $groups;
    }

    /**
     * رندر بخش.
     *
     * @param string $view کلید.
     * @return void
     */
    private function render_section( $view ) {
        echo $this->notice(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

        $user_sections = array( 'overview', 'profile', 'orders', 'payments', 'downloads', 'wallet', 'coupons', 'wishlist', 'plans', 'partner', 'settings' );

        if ( in_array( $view, $user_sections, true ) ) {
            $map = array(
                'overview'  => 's_overview',
                'profile'   => 's_profile',
                'orders'    => 's_orders',
                'payments'  => 's_payments',
                'downloads' => 's_downloads',
                'wallet'    => 's_wallet',
                'coupons'   => 's_coupons',
                'wishlist'  => 's_wishlist',
                'plans'     => 's_plans_user',
                'partner'   => 's_partner',
                'settings'  => 's_settings',
            );
            $this->{$map[ $view ]}();
            return;
        }

        if ( 'tickets' === $view ) {
            $this->s_tickets( get_current_user_id() );
            return;
        }

        require_once GRIFFIN_LOGIN_PATH . 'includes/class-griffin-login-dashboard-admin.php';
        $admin = new Griffin_Login_Dashboard_Admin( $this );
        $admin->render( $view );
    }

    /* ---------------------------------------------------------------------
     * بخش‌های کاربر
     * ------------------------------------------------------------------ */

    /** نمای کلی. */
    private function s_overview() {
        $user  = wp_get_current_user();
        $stats = Griffin_Login_Store::stats( $user->ID );
        $plan  = $this->user_plan_label( $user->ID );
        ?>
        <div class="grd-stats">
            <?php
            $this->stat( 'سفارش‌های من', number_format_i18n( $stats['orders'] ), 'مجموع سفارش‌ها', 'bag', $this->core->dashboard_url( array( 'view' => 'orders' ) ) );
            $this->stat( 'کیف پول', $this->money( $stats['wallet'] ), 'موجودی قابل استفاده', 'wallet', $this->core->dashboard_url( array( 'view' => 'wallet' ) ) );
            $this->stat( 'تیکت‌های من', number_format_i18n( $stats['tickets'] ), 'گفت‌وگو با پشتیبانی', 'ticket', $this->core->dashboard_url( array( 'view' => 'tickets' ) ) );
            $this->stat( 'طرح فعلی', $plan, 'وضعیت عضویت', 'crown', $this->core->dashboard_url( array( 'view' => 'plans' ) ) );
            ?>
        </div>

        <div class="grd-columns">
            <section class="grd-card">
                <header class="grd-card-head"><h2>آخرین سفارش‌ها</h2><a class="grd-link" href="<?php echo esc_url( $this->core->dashboard_url( array( 'view' => 'orders' ) ) ); ?>">همه سفارش‌ها</a></header>
                <?php
                $orders = array();
                if ( Griffin_Login::has_woocommerce() ) {
                    $orders = wc_get_orders( array( 'customer_id' => $user->ID, 'limit' => 5, 'orderby' => 'date', 'order' => 'DESC' ) );
                }
                if ( empty( $orders ) ) {
                    $this->empty_state( 'bag', 'هنوز سفارشی ثبت نشده', 'اولین خرید خود را انجام دهید تا سفارش‌ها اینجا نمایش داده شوند.', home_url( '/' ), 'مشاهده فروشگاه' );
                } else {
                    $rows = array();
                    foreach ( $orders as $order ) {
                        $rows[] = array(
                            '<a class="grd-strong" href="' . esc_url( $order->get_view_order_url() ) . '">#' . esc_html( $order->get_order_number() ) . '</a>',
                            esc_html( wc_format_datetime( $order->get_date_created() ) ),
                            $this->order_badge( $order->get_status() ),
                            esc_html( $this->money( $order->get_total() ) ),
                        );
                    }
                    $this->table( array( 'شماره', 'تاریخ', 'وضعیت', 'مبلغ' ), $rows );
                }
                ?>
            </section>

            <section class="grd-card">
                <header class="grd-card-head"><h2>دسترسی سریع</h2></header>
                <div class="grd-card-body">
                    <div class="grd-tiles">
                        <a class="grd-tile" href="<?php echo esc_url( $this->core->dashboard_url( array( 'view' => 'wallet' ) ) ); ?>"><?php $this->ico( 'wallet' ); ?><span>شارژ کیف پول</span></a>
                        <a class="grd-tile" href="<?php echo esc_url( $this->core->dashboard_url( array( 'view' => 'tickets' ) ) ); ?>"><?php $this->ico( 'ticket' ); ?><span>تیکت جدید</span></a>
                        <a class="grd-tile" href="<?php echo esc_url( $this->core->dashboard_url( array( 'view' => 'downloads' ) ) ); ?>"><?php $this->ico( 'download' ); ?><span>دانلودها</span></a>
                        <a class="grd-tile" href="<?php echo esc_url( $this->core->dashboard_url( array( 'view' => 'profile' ) ) ); ?>"><?php $this->ico( 'user' ); ?><span>اطلاعات من</span></a>
                        <a class="grd-tile" href="<?php echo esc_url( $this->core->dashboard_url( array( 'view' => 'coupons' ) ) ); ?>"><?php $this->ico( 'tag' ); ?><span>تخفیف‌ها</span></a>
                        <a class="grd-tile" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php $this->ico( 'logout' ); ?><span>خروج</span></a>
                    </div>
                </div>
            </section>
        </div>

        <section class="grd-banner">
            <div>
                <span class="grd-kicker">پشتیبانی اختصاصی</span>
                <h2>سؤالی دارید؟ تیم پشتیبانی پاسخ می‌دهد</h2>
                <p>تیکت خود را ثبت کنید؛ پاسخ‌ها در همین داشبورد و ایمیل شما ثبت می‌شود.</p>
            </div>
            <a class="grd-btn primary" href="<?php echo esc_url( $this->core->dashboard_url( array( 'view' => 'tickets' ) ) ); ?>">ثبت تیکت</a>
        </section>
        <?php
    }

    /** اطلاعات کاربری. */
    private function s_profile() {
        $user   = wp_get_current_user();
        $phone  = get_user_meta( $user->ID, 'griffin_phone', true );
        $stats  = Griffin_Login_Store::stats( $user->ID );
        $joined = mysql2date( 'Y/m/d', $user->user_registered );
        ?>
        <div class="grd-columns">
            <section class="grd-card">
                <header class="grd-card-head"><h2>ویرایش اطلاعات</h2></header>
                <div class="grd-card-body">
                    <form class="grd-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <?php $this->form_hidden( 'profile_save', 'profile' ); ?>
                        <div class="grd-grid-2">
                            <label class="grd-field"><span>نام نمایشی</span><input type="text" name="display_name" value="<?php echo esc_attr( $user->display_name ); ?>" required /></label>
                            <label class="grd-field"><span>ایمیل</span><input type="email" name="email" value="<?php echo esc_attr( $user->user_email ); ?>" dir="ltr" required /></label>
                            <label class="grd-field"><span>شماره موبایل</span><input type="tel" name="phone" value="<?php echo esc_attr( (string) $phone ); ?>" dir="ltr" placeholder="09121234567" /></label>
                            <label class="grd-field"><span>کد ملی</span><input type="text" name="national_id" value="<?php echo esc_attr( (string) get_user_meta( $user->ID, 'griffin_national_id', true ) ); ?>" dir="ltr" /></label>
                        </div>
                        <label class="grd-field"><span>آدرس</span><textarea name="address" rows="2" placeholder="نشانی تحویل سفارش"><?php echo esc_textarea( (string) get_user_meta( $user->ID, 'griffin_address', true ) ); ?></textarea></label>
                        <div class="grd-actions"><button class="grd-btn primary" type="submit">ذخیره تغییرات</button></div>
                    </form>
                </div>
            </section>

            <aside class="grd-card">
                <header class="grd-card-head"><h2>خلاصه حساب</h2></header>
                <div class="grd-card-body">
                    <div class="grd-profile">
                        <img src="<?php echo esc_url( get_avatar_url( $user->ID, array( 'size' => 128 ) ) ); ?>" alt="" />
                        <div>
                            <strong><?php echo esc_html( $user->display_name ); ?></strong>
                            <span><?php echo esc_html( $this->role_label( $user ) ); ?></span>
                        </div>
                    </div>
                    <ul class="grd-kv">
                        <li><span>عضویت از</span><strong><?php echo esc_html( $joined ); ?></strong></li>
                        <li><span>سفارش‌ها</span><strong><?php echo esc_html( number_format_i18n( $stats['orders'] ) ); ?></strong></li>
                        <li><span>مجموع خرید</span><strong><?php echo esc_html( $stats['spent'] < 0 ? '—' : $this->money( $stats['spent'] ) ); ?></strong></li>
                        <li><span>کیف پول</span><strong><?php echo esc_html( $this->money( $stats['wallet'] ) ); ?></strong></li>
                    </ul>
                </div>
            </aside>
        </div>
        <?php
    }

    /** سفارش‌ها. */
    private function s_orders() {
        $paged = $this->paged();
        echo '<section class="grd-card"><header class="grd-card-head"><h2>سفارش‌های من</h2></header>';
        if ( ! Griffin_Login::has_woocommerce() ) {
            echo '</section>';
            $this->empty_state( 'bag', 'فروشگاه فعال نیست', 'برای مشاهده سفارش‌ها باید ووکامرس نصب و فعال باشد.' );
            return;
        }
        $query  = wc_get_orders(
            array(
                'customer_id' => get_current_user_id(),
                'limit'       => 10,
                'page'        => $paged,
                'paginate'    => true,
                'orderby'     => 'date',
                'order'       => 'DESC',
            )
        );
        $orders = isset( $query->orders ) ? $query->orders : array();
        if ( empty( $orders ) ) {
            echo '</section>';
            $this->empty_state( 'bag', 'سفارشی پیدا نشد', 'پس از اولین خرید، سفارش‌ها در این بخش فهرست می‌شوند.', home_url( '/' ), 'رفتن به فروشگاه' );
            return;
        }
        $rows = array();
        foreach ( $orders as $order ) {
            $items = array();
            foreach ( $order->get_items() as $item ) {
                $items[] = $item->get_name() . ' × ' . $item->get_quantity();
            }
            $rows[] = array(
                '<a class="grd-strong" href="' . esc_url( $order->get_view_order_url() ) . '">#' . esc_html( $order->get_order_number() ) . '</a>',
                esc_html( wc_format_datetime( $order->get_date_created() ) ),
                esc_html( Griffin_Login::shorten( implode( '، ', $items ), 60 ) ),
                $this->order_badge( $order->get_status() ),
                esc_html( $this->money( $order->get_total() ) ),
                '<a class="grd-btn ghost sm" href="' . esc_url( $order->get_view_order_url() ) . '">جزئیات</a>',
            );
        }
        $this->table( array( 'شماره', 'تاریخ', 'اقلام', 'وضعیت', 'مبلغ', '' ), $rows );
        echo '</section>';
        $this->pager( (int) $query->max_num_pages, $paged );
    }

    /** پرداخت‌ها. */
    private function s_payments() {
        echo '<section class="grd-card"><header class="grd-card-head"><h2>تاریخچه پرداخت‌ها</h2></header>';
        if ( ! Griffin_Login::has_woocommerce() ) {
            echo '</section>';
            $this->empty_state( 'card', 'فروشگاه فعال نیست', 'اطلاعات پرداخت از ووکامرس خوانده می‌شود.' );
            return;
        }
        $orders = wc_get_orders( array( 'customer_id' => get_current_user_id(), 'limit' => 30, 'orderby' => 'date', 'order' => 'DESC' ) );
        if ( empty( $orders ) ) {
            echo '</section>';
            $this->empty_state( 'card', 'پرداختی ثبت نشده', 'پس از پرداخت اولین سفارش، تراکنش‌ها اینجا نمایش داده می‌شوند.' );
            return;
        }
        $rows = array();
        foreach ( $orders as $order ) {
            $paid   = $order->get_date_paid();
            $method = $order->get_payment_method_title();
            $txn    = $order->get_transaction_id();
            $rows[] = array(
                '<a class="grd-strong" href="' . esc_url( $order->get_view_order_url() ) . '">#' . esc_html( $order->get_order_number() ) . '</a>',
                esc_html( $method ? $method : '—' ),
                '<code dir="ltr">' . esc_html( $txn ? $txn : '—' ) . '</code>',
                esc_html( $this->money( $order->get_total() ) ),
                esc_html( $paid ? wc_format_datetime( $paid ) : '—' ),
                $this->order_badge( $order->get_status() ),
            );
        }
        $this->table( array( 'سفارش', 'روش پرداخت', 'کد تراکنش', 'مبلغ', 'زمان پرداخت', 'وضعیت' ), $rows );
        echo '</section>';
    }

    /** دانلودها. */
    private function s_downloads() {
        echo '<section class="grd-card"><header class="grd-card-head"><h2>فایل‌های من</h2></header>';
        if ( ! $this->core->get( 'dash_downloads', 1 ) || ! Griffin_Login::has_woocommerce() ) {
            echo '</section>';
            $this->empty_state( 'download', 'دانلودی موجود نیست', 'فایل‌های محصولات دانلودی خریداری‌شده در این بخش قرار می‌گیرند.' );
            return;
        }
        $downloads = wc_get_customer_available_downloads( get_current_user_id() );
        if ( empty( $downloads ) ) {
            echo '</section>';
            $this->empty_state( 'download', 'فایلی برای دانلود نیست', 'با خرید محصولات دانلودی، فایل‌ها همین‌جا فعال می‌شوند.', home_url( '/' ), 'مشاهده محصولات' );
            return;
        }
        $rows = array();
        foreach ( $downloads as $file ) {
            $rows[] = array(
                '<span class="grd-strong">' . esc_html( $file['product_name'] ) . '</span>',
                esc_html( $file['download_name'] ),
                esc_html( $file['downloads_remaining'] > 0 ? number_format_i18n( $file['downloads_remaining'] ) . ' بار' : 'نامحدود' ),
                esc_html( ! empty( $file['access_expires'] ) ? date_i18n( 'Y/m/d', $file['access_expires'] ) : 'بدون محدودیت' ),
                '<a class="grd-btn sm primary" href="' . esc_url( $file['download_url'] ) . '">دانلود</a>',
            );
        }
        $this->table( array( 'محصول', 'فایل', 'دفعات مجاز', 'اعتبار', '' ), $rows );
        echo '</section>';
    }

    /** کیف پول. */
    private function s_wallet() {
        $user_id = get_current_user_id();
        $balance = Griffin_Login_Store::wallet_balance( $user_id );
        $rows_db = Griffin_Login_Store::wallet_rows( $user_id, 40 );
        ?>
        <div class="grd-wallet-hero">
            <div>
                <span>موجودی کیف پول</span>
                <strong><?php echo esc_html( $this->money( $balance ) ); ?></strong>
                <small>برای پرداخت سریع سفارش‌ها قابل استفاده است</small>
            </div>
            <div class="grd-wallet-art"><?php $this->ico( 'wallet' ); ?></div>
        </div>

        <div class="grd-columns">
            <section class="grd-card">
                <header class="grd-card-head"><h2>تراکنش‌ها</h2></header>
                <?php
                if ( empty( $rows_db ) ) {
                    $this->empty_state( 'wallet', 'تراکنشی ثبت نشده', 'اولین شارژ خود را ثبت کنید تا تاریخچه اینجا نمایش داده شود.' );
                } else {
                    $rows = array();
                    foreach ( $rows_db as $row ) {
                        $credit = 'credit' === $row->type;
                        $rows[] = array(
                            esc_html( mysql2date( 'Y/m/d H:i', $row->created ) ),
                            esc_html( $row->reason ? $row->reason : ( $credit ? 'شارژ کیف پول' : 'پرداخت سفارش' ) ),
                            $credit ? '<span class="grd-amount plus">+' . esc_html( $this->money( $row->amount ) ) . '</span>' : '<span class="grd-amount minus">-' . esc_html( $this->money( $row->amount ) ) . '</span>',
                            $this->status_badge( $row->status ),
                        );
                    }
                    $this->table( array( 'تاریخ', 'شرح', 'مبلغ', 'وضعیت' ), $rows );
                }
                ?>
            </section>

            <aside class="grd-card">
                <header class="grd-card-head"><h2>شارژ کیف پول</h2></header>
                <div class="grd-card-body">
                    <form class="grd-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <?php $this->form_hidden( 'wallet_request', 'wallet' ); ?>
                        <label class="grd-field"><span>مبلغ شارژ (تومان)</span><input type="number" name="amount" min="10000" step="1000" value="100000" required /></label>
                        <label class="grd-field"><span>روش پرداخت</span>
                            <select name="method">
                                <option value="card">کارت به کارت</option>
                                <option value="gateway">درگاه بانکی</option>
                                <option value="crypto">ارز دیجیتال</option>
                            </select>
                        </label>
                        <p class="grd-hint">پس از ثبت، درخواست برای بررسی به مدیر ارسال می‌شود و پس از تأیید به موجودی اضافه می‌گردد.</p>
                        <div class="grd-actions"><button class="grd-btn primary" type="submit">ثبت درخواست شارژ</button></div>
                    </form>
                </div>
            </aside>
        </div>

        <?php if ( $this->core->get( 'wallet_withdraw', 1 ) ) : ?>
        <div class="grd-columns" style="margin-top:16px">
            <section class="grd-card">
                <header class="grd-card-head"><h2>برداشت از کیف پول</h2></header>
                <div class="grd-card-body">
                    <form class="grd-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <?php $this->form_hidden( 'withdraw_request', 'wallet' ); ?>
                        <label class="grd-field"><span>مبلغ برداشت (تومان)</span><input type="number" name="amount" min="<?php echo esc_attr( (string) $this->core->get( 'wallet_min_withdraw', 50000 ) ); ?>" step="1000" required /></label>
                        <label class="grd-field"><span>مقصد برداشت</span><input type="text" name="dest" placeholder="شماره کارت / شبا / حساب" required /></label>
                        <p class="grd-hint">حداقل برداشت <?php echo esc_html( $this->money( $this->core->get( 'wallet_min_withdraw', 50000 ) ) ); ?> است. پس از تأیید مدیر، مبلغ از موجودی کسر می‌شود.</p>
                        <div class="grd-actions"><button class="grd-btn ghost" type="submit">ثبت درخواست برداشت</button></div>
                    </form>
                </div>
            </section>
            <section class="grd-card">
                <header class="grd-card-head"><h2>درخواست‌های برداشت من</h2></header>
                <div class="grd-card-body">
                <?php
                $withdraws = array();
                foreach ( (array) $rows_db as $row ) {
                    if ( 'debit' === $row->type ) {
                        $withdraws[] = $row;
                    }
                }
                if ( empty( $withdraws ) ) {
                    echo '<p class="grd-hint">درخواست برداشتی ثبت نشده است.</p>';
                } else {
                    $wrows = array();
                    foreach ( $withdraws as $row ) {
                        $wrows[] = array(
                            esc_html( mysql2date( 'Y/m/d H:i', $row->created ) ),
                            esc_html( $this->money( $row->amount ) ),
                            esc_html( $row->reason ),
                            $this->status_badge( $row->status ),
                        );
                    }
                    $this->table( array( 'تاریخ', 'مبلغ', 'مقصد', 'وضعیت' ), $wrows );
                }
                ?>
                </div>
            </section>
        </div>
        <?php endif; ?>
        <?php
    }

    /** تخفیف‌ها. */
    private function s_coupons() {
        $user_id = get_current_user_id();
        echo '<section class="grd-card"><header class="grd-card-head"><h2>کدهای تخفیف شما</h2></header>';
        if ( ! Griffin_Login::has_woocommerce() ) {
            echo '</section>';
            $this->empty_state( 'tag', 'فروشگاه فعال نیست', 'کدهای تخفیف از ووکامرس خوانده می‌شوند.' );
            return;
        }
$coupons = Griffin_Login_Store::coupons( 40 );
        $mine    = array();
        $public  = array();
        foreach ( $coupons as $coupon ) {
            $owner = (int) $coupon->get_meta( '_griffin_owner' );
            if ( $owner === (int) $user_id ) {
                $mine[] = $coupon;
            } elseif ( ! $owner ) {
                $public[] = $coupon;
            }
        }
        if ( empty( $mine ) && empty( $public ) ) {
            echo '</section>';
            $this->empty_state( 'tag', 'کد تخفیفی فعال نیست', 'به‌محض انتشار کد تخفیف، در این بخش نمایش داده می‌شود.' );
            return;
        }
        $rows = array();
        foreach ( array_merge( $mine, $public ) as $coupon ) {
            $type   = $coupon->get_discount_type();
            $value  = 'percent' === $type ? $coupon->get_amount() . '٪' : $this->money( $coupon->get_amount() );
            $expiry = $coupon->get_date_expires();
            $rows[] = array(
                '<button type="button" class="grd-code" data-gl-copy="' . esc_attr( $coupon->get_code() ) . '"><code>' . esc_html( $coupon->get_code() ) . '</code><span>کپی</span></button>',
                esc_html( $value ),
                esc_html( $coupon->get_description() ? $coupon->get_description() : 'تخفیف خرید' ),
                esc_html( $expiry ? wc_format_datetime( $expiry ) : 'بدون انقضا' ),
                (int) $coupon->get_meta( '_griffin_owner' ) === (int) $user_id ? '<span class="grd-badge info">اختصاصی شما</span>' : '<span class="grd-badge muted">عمومی</span>',
            );
        }
        $this->table( array( 'کد', 'میزان', 'شرح', 'انقضا', 'نوع' ), $rows );
        echo '</section>';
        ?>
        <section class="grd-card">
            <header class="grd-card-head"><h2>دریافت کد اختصاصی</h2></header>
            <div class="grd-card-body">
                <p class="grd-hint">یک کد تخفیف ۱۰٪ اختصاصی برای حساب خود بسازید (تا سقف ۳ کد).</p>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                    <?php $this->form_hidden( 'coupon_request', 'coupons' ); ?>
                    <button class="grd-btn" type="submit">ساخت کد تخفیف من</button>
                </form>
            </div>
        </section>
        <?php
    }

    /** علاقه‌مندی‌ها. */
    private function s_wishlist() {
        $items = Griffin_Login_Store::wishlist( get_current_user_id() );
        echo '<section class="grd-card"><header class="grd-card-head"><h2>محصولات مورد علاقه</h2><span class="grd-chip">' . esc_html( number_format_i18n( count( $items ) ) . ' محصول' ) . '</span></header>';
        if ( empty( $items ) || ! Griffin_Login::has_woocommerce() ) {
            echo '</section>';
            $this->empty_state( 'heart', 'لیست علاقه‌مندی خالی است', 'در صفحه هر محصول روی «علاقه‌مندی» بزنید تا اینجا ذخیره شود.', home_url( '/' ), 'مشاهده محصولات' );
            return;
        }
        echo '<div class="grd-card-body"><div class="grd-products">';
        foreach ( $items as $product_id ) {
            $product = wc_get_product( $product_id );
            if ( ! $product ) {
                continue;
            }
            echo '<article class="grd-product">';
            echo '<a class="grd-product-img" href="' . esc_url( get_permalink( $product_id ) ) . '">' . $product->get_image( 'woocommerce_thumbnail' ) . '</a>';
            echo '<div class="grd-product-body"><a class="grd-strong" href="' . esc_url( get_permalink( $product_id ) ) . '">' . esc_html( $product->get_name() ) . '</a>';
            echo '<span class="grd-price">' . wp_kses_post( $product->get_price_html() ) . '</span></div>';
            echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
            $this->form_hidden( 'wishlist_remove', 'wishlist', array( 'product' => $product_id ) );
            echo '<button class="grd-icon-btn" type="submit" title="حذف">' . $this->ico_html( 'x' ) . '</button></form>';
            echo '</article>';
        }
        echo '</div></div></section>';
    }

    /** تیکت‌ها. */
    public function s_tickets( $user_id = 0 ) {
        $ticket_id = isset( $_GET['ticket'] ) ? absint( $_GET['ticket'] ) : 0;
        $is_admin  = 0 === (int) $user_id;

        if ( $ticket_id ) {
            $ticket = Griffin_Login_Store::ticket( $ticket_id );
            if ( ! $ticket || ( ! $is_admin && (int) $ticket->user_id !== get_current_user_id() ) ) {
                $this->empty_state( 'ticket', 'تیکت یافت نشد', 'ممکن است حذف شده باشد.' );
                return;
            }
            $owner = get_user_by( 'id', (int) $ticket->user_id );
            $back  = $this->core->dashboard_url( array( 'view' => $is_admin ? 'a-tickets' : 'tickets' ) );
            echo '<section class="grd-card grd-ticket">';
            echo '<header class="grd-card-head"><div><h2>' . esc_html( $ticket->subject ) . '</h2><span class="grd-meta">#' . esc_html( (string) $ticket->id ) . ' · ' . esc_html( $owner ? $owner->display_name : 'کاربر حذف‌شده' ) . ' · ' . esc_html( mysql2date( 'Y/m/d H:i', $ticket->created ) ) . '</span></div>';
            echo '<div class="grd-head-actions">' . $this->status_badge( $ticket->status ) . '<a class="grd-btn ghost sm" href="' . esc_url( $back ) . '">بازگشت</a></div></header>';
            echo '<div class="grd-thread">';
            foreach ( Griffin_Login_Store::ticket_messages( $ticket->id ) as $message ) {
                $author = get_user_by( 'id', (int) $message->user_id );
                $staff  = (int) $message->is_staff;
                echo '<div class="grd-bubble ' . ( $staff ? 'staff' : 'me' ) . '">';
                echo '<span class="grd-bubble-meta">' . esc_html( $author ? $author->display_name : 'کاربر' ) . ( $staff ? ' · پشتیبانی' : '' ) . ' · ' . esc_html( mysql2date( 'Y/m/d H:i', $message->created ) ) . '</span>';
                echo '<div class="grd-bubble-body">' . wp_kses_post( wpautop( $message->body ) ) . '</div></div>';
            }
            echo '</div>';
            if ( 'closed' !== $ticket->status ) {
                echo '<form class="grd-form grd-reply" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
                $this->form_hidden( 'ticket_reply', $is_admin ? 'a-tickets' : 'tickets', array( 'ticket' => $ticket->id ) );
                echo '<label class="grd-field"><span>پاسخ شما</span><textarea name="body" rows="4" required></textarea></label>';
                echo '<div class="grd-actions"><button class="grd-btn primary" type="submit">ارسال پاسخ</button>';
                if ( $is_admin ) {
                    echo '<button class="grd-btn ghost" type="submit" name="close" value="1">پاسخ و بستن تیکت</button>';
                }
                echo '</div></form>';
            } else {
                echo '<p class="grd-closed">این تیکت بسته شده است.</p>';
            }
            echo '</section>';
            return;
        }

        $status = isset( $_GET['status'] ) ? preg_replace( '/[^a-z0-9_\\-]/', '', sanitize_text_field( wp_unslash( $_GET['status'] ) ) ) : '';
        $list   = Griffin_Login_Store::tickets(
            array(
                'user_id' => $is_admin ? 0 : get_current_user_id(),
                'status'  => $status,
                'limit'   => 20,
            )
        );

        echo '<div class="grd-columns grd-columns-73">';
        echo '<section class="grd-card"><header class="grd-card-head"><h2>' . ( $is_admin ? 'صندوق تیکت‌ها' : 'تیکت‌های من' ) . '</h2>';
        if ( $is_admin ) {
            $filters = array( '' => 'همه', 'open' => 'باز', 'answered' => 'پاسخ‌داده', 'closed' => 'بسته' );
            echo '<div class="grd-filters">';
            foreach ( $filters as $key => $label ) {
                echo '<a class="grd-filter' . ( $status === $key ? ' is-active' : '' ) . '" href="' . esc_url( $this->core->dashboard_url( array( 'view' => 'a-tickets', 'status' => $key ) ) ) . '">' . esc_html( $label ) . '</a>';
            }
            echo '</div>';
        }
        echo '</header>';
        if ( empty( $list ) ) {
            $this->empty_state( 'ticket', 'تیکتی وجود ندارد', $is_admin ? 'هنوز کاربری تیکت ثبت نکرده است.' : 'برای شروع، اولین تیکت خود را ثبت کنید.' );
        } else {
            $rows = array();
            foreach ( $list as $ticket ) {
                $owner  = get_user_by( 'id', (int) $ticket->user_id );
                $rows[] = array(
                    '<a class="grd-strong" href="' . esc_url( $this->core->dashboard_url( array( 'view' => $is_admin ? 'a-tickets' : 'tickets', 'ticket' => $ticket->id ) ) ) . '">' . esc_html( $ticket->subject ) . '</a><span class="grd-meta">#' . esc_html( (string) $ticket->id ) . '</span>',
                    $is_admin ? esc_html( $owner ? $owner->display_name : '—' ) : esc_html( $this->department_label( $ticket->department ) ),
                    $this->status_badge( $ticket->status ),
                    esc_html( mysql2date( 'Y/m/d H:i', $ticket->updated ) ),
                    '<a class="grd-btn ghost sm" href="' . esc_url( $this->core->dashboard_url( array( 'view' => $is_admin ? 'a-tickets' : 'tickets', 'ticket' => $ticket->id ) ) ) . '">مشاهده</a>',
                );
            }
            $this->table( array( 'موضوع', $is_admin ? 'کاربر' : 'دپارتمان', 'وضعیت', 'آخرین به‌روزرسانی', '' ), $rows );
        }
        echo '</section>';

        echo '<aside class="grd-card"><header class="grd-card-head"><h2>' . ( $is_admin ? 'تیکت جدید برای کاربر' : 'تیکت جدید' ) . '</h2></header><div class="grd-card-body">';
        echo '<form class="grd-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        $this->form_hidden( 'ticket_create', $is_admin ? 'a-tickets' : 'tickets' );
        if ( $is_admin ) {
            echo '<label class="grd-field"><span>شناسه کاربر</span><input type="number" name="user_id" min="1" required /></label>';
        }
        echo '<label class="grd-field"><span>موضوع</span><input type="text" name="subject" required maxlength="190" /></label>';
        echo '<label class="grd-field"><span>دپارتمان</span><select name="department">';
        foreach ( array( 'general' => 'عمومی', 'orders' => 'سفارش‌ها', 'payments' => 'پرداخت‌ها', 'technical' => 'فنی', 'wallet' => 'کیف پول', 'plans' => 'طرح‌ها' ) as $key => $label ) {
            echo '<option value="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</option>';
        }
        echo '</select></label>';
        echo '<label class="grd-field"><span>اولویت</span><select name="priority"><option value="normal">معمولی</option><option value="high">مهم</option><option value="urgent">فوری</option></select></label>';
        echo '<label class="grd-field"><span>متن پیام</span><textarea name="body" rows="5" required></textarea></label>';
        echo '<div class="grd-actions"><button class="grd-btn primary" type="submit">ثبت تیکت</button></div>';
        echo '</form></div></aside></div>';
    }

    /** طرح‌ها. */
    private function s_plans_user() {
        $plans   = Griffin_Login_Store::plans();
        $current = get_user_meta( get_current_user_id(), 'griffin_plan', true );
        $subs    = Griffin_Login_Store::sub_active( get_current_user_id() );
        if ( ! empty( $subs ) ) {
            echo '<section class="grd-card"><header class="grd-card-head"><h2>اشتراک‌های فعال شما</h2></header><div class="grd-card-body"><ul class="grd-list">';
            foreach ( $subs as $sub ) {
                echo '<li><span class="grd-chip">' . esc_html( (string) $sub['plan'] ) . '</span> — انقضا: '
                    . esc_html( $sub['expires'] ? mysql2date( 'Y/m/d', $sub['expires'] ) : 'نامحدود' ) . '</li>';
            }
            echo '</ul></div></section>';
        }
        if ( empty( $plans ) ) {
            if ( empty( $subs ) ) {
                $this->empty_state( 'crown', 'طرحی تعریف نشده', 'مدیر سایت هنوز طرح عضویتی ایجاد نکرده است.' );
            }
            return;
        }
        echo '<div class="grd-plans">';
        foreach ( $plans as $plan ) {
            $active = $current === $plan['id'];
            echo '<article class="grd-plan' . ( $active ? ' is-active' : '' ) . '">';
            if ( ! empty( $plan['badge'] ) ) {
                echo '<span class="grd-plan-badge">' . esc_html( $plan['badge'] ) . '</span>';
            }
            echo '<h3>' . esc_html( $plan['name'] ) . '</h3>';
            echo '<div class="grd-plan-price">' . esc_html( $this->money( $plan['price'] ) ) . ( $plan['days'] ? '<small> / ' . esc_html( number_format_i18n( $plan['days'] ) ) . ' روز</small>' : '' ) . '</div>';
            echo '<ul>';
            foreach ( array_filter( array_map( 'trim', explode( "\n", (string) $plan['features'] ) ) ) as $feature ) {
                echo '<li>' . $this->ico_html( 'check' ) . esc_html( $feature ) . '</li>';
            }
            echo '</ul>';
            if ( $active ) {
                echo '<span class="grd-badge ok">طرح فعال شما</span>';
            } else {
                echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
                $this->form_hidden( 'plan_request', 'plans', array( 'plan' => $plan['id'] ) );
                echo '<button class="grd-btn primary wide" type="submit">درخواست فعال‌سازی</button></form>';
            }
            echo '</article>';
        }
        echo '</div>';
    }

    /** درخواست همکاری. */
    private function s_partner() {
        global $wpdb;
        $user_id = get_current_user_id();
        $rows    = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . Griffin_Login_Store::table( 'partners' ) . ' WHERE user_id = %d ORDER BY id DESC LIMIT 10', $user_id ) );
        ?>
        <div class="grd-columns">
            <section class="grd-card">
                <header class="grd-card-head"><h2>فرم درخواست همکاری</h2></header>
                <div class="grd-card-body">
                    <form class="grd-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <?php $this->form_hidden( 'partner_submit', 'partner' ); ?>
                        <div class="grd-grid-2">
                            <label class="grd-field"><span>نام برند / فروشگاه</span><input type="text" name="brand" required /></label>
                            <label class="grd-field"><span>حوزه فعالیت</span><input type="text" name="field" placeholder="پوشاک، آرایشی، دیجیتال…" required /></label>
                        </div>
                        <label class="grd-field"><span>شماره تماس</span><input type="tel" name="phone" dir="ltr" placeholder="09121234567" required /></label>
                        <label class="grd-field"><span>توضیحات</span><textarea name="message" rows="4" placeholder="درباره همکاری مورد نظر بنویسید…"></textarea></label>
                        <div class="grd-actions"><button class="grd-btn primary" type="submit">ارسال درخواست</button></div>
                    </form>
                </div>
            </section>
            <aside class="grd-card">
                <header class="grd-card-head"><h2>درخواست‌های من</h2></header>
                <?php
                if ( empty( $rows ) ) {
                    $this->empty_state( 'handshake', 'درخواستی ثبت نشده', 'پس از ارسال، وضعیت بررسی در همین بخش نمایش داده می‌شود.' );
                } else {
                    $table = array();
                    foreach ( $rows as $row ) {
                        $table[] = array(
                            esc_html( $row->brand ),
                            esc_html( $row->field ),
                            $this->status_badge( $row->status ),
                            esc_html( mysql2date( 'Y/m/d', $row->created ) ),
                        );
                    }
                    $this->table( array( 'برند', 'حوزه', 'وضعیت', 'تاریخ' ), $table );
                }
                ?>
            </aside>
        </div>
        <?php
    }

    /** تنظیمات حساب. */
    private function s_settings() {
        $user = wp_get_current_user();
        $pref = (array) get_user_meta( $user->ID, 'griffin_notify', true );
        ?>
        <div class="grd-columns">
            <section class="grd-card">
                <header class="grd-card-head"><h2>تغییر رمز عبور</h2></header>
                <div class="grd-card-body">
                    <form class="grd-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <?php $this->form_hidden( 'password_save', 'settings' ); ?>
                        <label class="grd-field"><span>رمز فعلی</span><input type="password" name="current" autocomplete="current-password" required /></label>
                        <div class="grd-grid-2">
                            <label class="grd-field"><span>رمز جدید</span><input type="password" name="password" autocomplete="new-password" minlength="8" required /></label>
                            <label class="grd-field"><span>تکرار رمز جدید</span><input type="password" name="password2" autocomplete="new-password" required /></label>
                        </div>
                        <p class="grd-hint">رمز باید حداقل ۸ کاراکتر و شامل حرف و عدد باشد.</p>
                        <div class="grd-actions"><button class="grd-btn primary" type="submit">به‌روزرسانی رمز</button></div>
                    </form>
                </div>
            </section>

            <aside class="grd-card">
                <header class="grd-card-head"><h2>اعلان‌ها</h2></header>
                <div class="grd-card-body">
                    <form class="grd-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <?php $this->form_hidden( 'prefs_save', 'settings' ); ?>
                        <label class="grd-switch"><input type="checkbox" name="notify_orders" value="1" <?php checked( ! isset( $pref['orders'] ) || $pref['orders'] ); ?> /><span></span>اطلاع‌رسانی سفارش‌ها</label>
                        <label class="grd-switch"><input type="checkbox" name="notify_tickets" value="1" <?php checked( ! isset( $pref['tickets'] ) || $pref['tickets'] ); ?> /><span></span>پاسخ تیکت‌ها</label>
                        <label class="grd-switch"><input type="checkbox" name="notify_news" value="1" <?php checked( ! empty( $pref['news'] ) ); ?> /><span></span>خبرنامه و تخفیف‌ها</label>
                        <div class="grd-actions"><button class="grd-btn" type="submit">ذخیره تنظیمات</button></div>
                    </form>
                    <hr class="grd-hr" />
                    <div class="grd-danger">
                        <strong>حذف حساب کاربری</strong>
                        <p>درخواست حذف حساب و داده‌های شخصی ثبت می‌شود و توسط مدیر بررسی می‌گردد.</p>
                        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('درخواست حذف حساب ثبت شود؟');">
                            <?php $this->form_hidden( 'delete_request', 'settings' ); ?>
                            <button class="grd-btn danger" type="submit">درخواست حذف حساب</button>
                        </form>
                    </div>
                    <hr class="grd-hr" />
                    <a class="grd-btn ghost wide" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">خروج از حساب</a>
                </div>
            </aside>
        </div>
        <?php
    }

    /* ---------------------------------------------------------------------
     * پردازش فرم‌ها
     * ------------------------------------------------------------------ */

    /** کاربر مهمان. */
    public function handle_guest() {
        wp_safe_redirect( $this->core->login_url( array( 'redirect_to' => $this->core->dashboard_url() ) ) );
        exit;
    }

    /**
     * پردازش اکشن‌ها.
     *
     * @return void
     */
    public function handle_action() {
        if ( ! is_user_logged_in() ) {
            $this->handle_guest();
        }
        if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( wp_unslash( $_POST['_wpnonce'] ), 'griffin_dash_action' ) ) {
            wp_die( 'درخواست معتبر نیست. صفحه را تازه کنید و دوباره تلاش کنید.', 'خطای امنیتی', array( 'response' => 403 ) );
        }

        $this->is_admin = current_user_can( 'manage_options' ) || current_user_can( 'manage_woocommerce' );
        $action         = isset( $_POST['gl_action'] ) ? sanitize_key( wp_unslash( $_POST['gl_action'] ) ) : '';
        $view           = isset( $_POST['view'] ) ? preg_replace( '/[^a-z0-9_\-]/', '', sanitize_text_field( wp_unslash( $_POST['view'] ) ) ) : 'overview';
        $user_id        = get_current_user_id();
        $message        = 'error';

        switch ( $action ) {
            case 'profile_save':
                $message = $this->do_profile_save( $user_id );
                break;
            case 'password_save':
                $message = $this->do_password_save( $user_id );
                break;
            case 'prefs_save':
                $message = $this->do_prefs_save( $user_id );
                break;
            case 'delete_request':
                Griffin_Login_Store::ticket_create( $user_id, 'درخواست حذف حساب کاربری', 'account', 'high', 'کاربر درخواست حذف حساب و داده‌های شخصی خود را ثبت کرده است.' );
                $message = 'ticket_created';
                break;
            case 'ticket_create':
                $message = $this->do_ticket_create( $user_id );
                break;
            case 'ticket_reply':
                $message = $this->do_ticket_reply( $user_id );
                break;
            case 'wallet_request':
                $message = $this->do_wallet_request( $user_id );
                break;
            case 'withdraw_request':
                $message = $this->do_withdraw_request( $user_id );
                break;
            case 'sub_assign':
                $message = $this->is_admin ? $this->do_sub_assign() : 'forbidden';
                break;
            case 'sub_remove':
                if ( $this->is_admin ) {
                    global $wpdb;
                    $wpdb->delete( Griffin_Login_Store::table( 'subscriptions' ), array( 'id' => absint( isset( $_POST['sub'] ) ? $_POST['sub'] : 0 ) ), array( '%d' ) );
                    $message = 'removed';
                }
                break;
            case 'coupon_request':
                $message = $this->do_coupon_request( $user_id );
                break;
            case 'wishlist_remove':
                Griffin_Login_Store::wishlist_toggle( $user_id, isset( $_POST['product'] ) ? absint( $_POST['product'] ) : 0 );
                $message = 'removed';
                break;
            case 'partner_submit':
                $message = $this->do_partner_submit( $user_id );
                break;
            case 'plan_request':
                $plan = isset( $_POST['plan'] ) ? sanitize_key( wp_unslash( $_POST['plan'] ) ) : '';
                $data = Griffin_Login_Store::plan( $plan );
                if ( $data ) {
                    $message = Griffin_Login_Store::ticket_create( $user_id, 'درخواست فعال‌سازی طرح ' . $data['name'], 'plans', 'normal', 'کاربر درخواست فعال‌سازی طرح «' . $data['name'] . '» را ثبت کرده است.' ) ? 'ticket_created' : 'error';
                }
                break;
            case 'user_role':
            case 'user_credit':
                $message = $this->is_admin ? $this->do_admin_user( $action ) : 'forbidden';
                break;
            case 'role_create':
                $message = $this->is_admin ? $this->do_role_create() : 'forbidden';
                break;
            case 'wallet_decide':
                $message = $this->is_admin ? $this->do_wallet_decide() : 'forbidden';
                break;
            case 'order_update':
                $message = $this->is_admin ? $this->do_order_update() : 'forbidden';
                break;
            case 'order_delete':
                $message = $this->is_admin ? $this->do_order_delete() : 'forbidden';
                break;
            case 'partner_decide':
                $message = $this->is_admin ? $this->do_partner_decide() : 'forbidden';
                break;
            case 'coupon_create':
                $message = $this->is_admin ? $this->do_coupon_create() : 'forbidden';
                break;
            case 'plan_save':
                $message = $this->is_admin ? $this->do_plan_save() : 'forbidden';
                break;
            case 'plan_delete':
                if ( $this->is_admin ) {
                    Griffin_Login_Store::plan_delete( isset( $_POST['plan'] ) ? sanitize_key( wp_unslash( $_POST['plan'] ) ) : '' );
                    $message = 'removed';
                }
                break;
            case 'campaign_save':
                if ( $this->is_admin ) {
                    Griffin_Login_Store::campaign_save( $_POST );
                    $message = 'saved';
                }
                break;
            case 'campaign_delete':
                if ( $this->is_admin ) {
                    Griffin_Login_Store::campaign_delete( isset( $_POST['campaign'] ) ? sanitize_key( wp_unslash( $_POST['campaign'] ) ) : '' );
                    $message = 'removed';
                }
                break;
            case 'channels_save':
                if ( $this->is_admin ) {
                    Griffin_Login_Store::channels_save( $_POST );
                    $message = 'saved';
                }
                break;
            case 'channel_test':
                $message = $this->is_admin ? $this->do_channel_test() : 'forbidden';
                $view    = 'a-channels';
                break;
        }

        wp_safe_redirect(
            $this->core->dashboard_url(
                array(
                    'view'   => $view,
                    'gl_msg' => $message,
                )
            )
        );
        exit;
    }

    /**
     * ذخیره پروفایل.
     *
     * @param int $user_id کاربر.
     * @return string
     */
    private function do_profile_save( $user_id ) {
        $email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
        $name  = isset( $_POST['display_name'] ) ? sanitize_text_field( wp_unslash( $_POST['display_name'] ) ) : '';
        if ( ! is_email( $email ) || '' === $name ) {
            return 'invalid';
        }
        $existing = email_exists( $email );
        if ( $existing && (int) $existing !== (int) $user_id ) {
            return 'email_taken';
        }
        $result = wp_update_user(
            array(
                'ID'           => $user_id,
                'user_email'   => $email,
                'display_name' => $name,
                'first_name'   => $name,
            )
        );
        if ( is_wp_error( $result ) ) {
            return 'error';
        }
        if ( isset( $_POST['phone'] ) ) {
            $phone = Griffin_Login_Security::phone( wp_unslash( $_POST['phone'] ) );
            if ( $phone && Griffin_Login_Security::valid_phone( $phone ) ) {
                update_user_meta( $user_id, 'griffin_phone', $phone );
            } elseif ( '' === $phone ) {
                delete_user_meta( $user_id, 'griffin_phone' );
            }
        }
        if ( isset( $_POST['national_id'] ) ) {
            update_user_meta( $user_id, 'griffin_national_id', sanitize_text_field( wp_unslash( $_POST['national_id'] ) ) );
        }
        if ( isset( $_POST['address'] ) ) {
            update_user_meta( $user_id, 'griffin_address', sanitize_textarea_field( wp_unslash( $_POST['address'] ) ) );
        }
        return 'saved';
    }

    /**
     * تغییر رمز.
     *
     * @param int $user_id کاربر.
     * @return string
     */
    private function do_password_save( $user_id ) {
        $current = isset( $_POST['current'] ) ? (string) wp_unslash( $_POST['current'] ) : '';
        $pass    = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';
        $pass2   = isset( $_POST['password2'] ) ? (string) wp_unslash( $_POST['password2'] ) : '';
        $user    = get_user_by( 'id', $user_id );
        if ( ! $user || ! wp_check_password( $current, $user->user_pass, $user_id ) ) {
            return 'wrong_password';
        }
        if ( strlen( $pass ) < 8 || ! preg_match( '/[A-Za-z]/', $pass ) || ! preg_match( '/[0-9]/', $pass ) ) {
            return 'weak_password';
        }
        if ( $pass !== $pass2 ) {
            return 'mismatch';
        }
        wp_set_password( $pass, $user_id );
        wp_set_current_user( $user_id );
        wp_set_auth_cookie( $user_id, true, is_ssl() );
        Griffin_Login_Security::log( 'password_changed', 'user_id=' . $user_id );
        return 'password_saved';
    }

    /**
     * ذخیره اعلان‌ها.
     *
     * @param int $user_id کاربر.
     * @return string
     */
    private function do_prefs_save( $user_id ) {
        update_user_meta(
            $user_id,
            'griffin_notify',
            array(
                'orders'  => ! empty( $_POST['notify_orders'] ),
                'tickets' => ! empty( $_POST['notify_tickets'] ),
                'news'    => ! empty( $_POST['notify_news'] ),
            )
        );
        return 'saved';
    }

    /**
     * ساخت تیکت.
     *
     * @param int $user_id کاربر.
     * @return string
     */
    private function do_ticket_create( $user_id ) {
        $subject = isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '';
        $body    = isset( $_POST['body'] ) ? wp_kses_post( wp_unslash( $_POST['body'] ) ) : '';
        $dept    = isset( $_POST['department'] ) ? sanitize_key( wp_unslash( $_POST['department'] ) ) : 'general';
        $prio    = isset( $_POST['priority'] ) ? sanitize_key( wp_unslash( $_POST['priority'] ) ) : 'normal';
        if ( $this->is_admin && ! empty( $_POST['user_id'] ) ) {
            $target = absint( $_POST['user_id'] );
            if ( $target && get_user_by( 'id', $target ) ) {
                $user_id = $target;
            }
        }
        if ( '' === $subject || '' === trim( wp_strip_all_tags( $body ) ) ) {
            return 'invalid';
        }
        $id = Griffin_Login_Store::ticket_create( $user_id, $subject, $dept, $prio, $body );
        if ( ! $id ) {
            return 'error';
        }
        if ( $this->core->get( 'ticket_email', 1 ) ) {
            $owner = get_user_by( 'id', $user_id );
            wp_mail(
                $this->core->get( 'notify_email', get_option( 'admin_email' ) ),
                'تیکت جدید: ' . $subject,
                "تیکت جدیدی ثبت شد.\n\nکاربر: " . ( $owner ? $owner->display_name : $user_id ) . "\nموضوع: " . $subject . "\nمشاهده: " . $this->core->dashboard_url( array( 'view' => 'a-tickets', 'ticket' => $id ) )
            );
        }
        return 'ticket_created';
    }

    /**
     * پاسخ تیکت.
     *
     * @param int $user_id کاربر.
     * @return string
     */
    private function do_ticket_reply( $user_id ) {
        $ticket_id = isset( $_POST['ticket'] ) ? absint( $_POST['ticket'] ) : 0;
        $body      = isset( $_POST['body'] ) ? wp_kses_post( wp_unslash( $_POST['body'] ) ) : '';
        $ticket    = Griffin_Login_Store::ticket( $ticket_id );
        if ( ! $ticket ) {
            return 'error';
        }
        if ( ! $this->is_admin && (int) $ticket->user_id !== (int) $user_id ) {
            return 'forbidden';
        }
        if ( ! Griffin_Login_Store::ticket_reply( $ticket_id, $user_id, $body, $this->is_admin ) ) {
            return 'invalid';
        }
        if ( ! empty( $_POST['close'] ) && $this->is_admin ) {
            Griffin_Login_Store::ticket_set_status( $ticket_id, 'closed' );
        }
        return 'saved';
    }

    /**
     * درخواست شارژ.
     *
     * @param int $user_id کاربر.
     * @return string
     */
    private function do_wallet_request( $user_id ) {
        $amount = isset( $_POST['amount'] ) ? absint( $_POST['amount'] ) : 0;
        $method = isset( $_POST['method'] ) ? sanitize_key( wp_unslash( $_POST['method'] ) ) : 'card';
        if ( $amount < 10000 ) {
            return 'invalid';
        }
        Griffin_Login_Store::wallet_add( $user_id, $amount, 'credit', 'درخواست شارژ کیف پول', 'pending', $method );
        return 'wallet_requested';
    }

    /**
     * درخواست برداشت از کیف پول.
     *
     * @param int $user_id کاربر.
     * @return string
     */
    private function do_withdraw_request( $user_id ) {
        if ( ! $this->core->get( 'wallet_withdraw', 1 ) ) {
            return 'forbidden';
        }
        $amount  = isset( $_POST['amount'] ) ? absint( $_POST['amount'] ) : 0;
        $dest    = isset( $_POST['dest'] ) ? sanitize_text_field( wp_unslash( $_POST['dest'] ) ) : '';
        $minimum = (int) $this->core->get( 'wallet_min_withdraw', 50000 );
        if ( $amount < $minimum || '' === $dest ) {
            return 'invalid';
        }
        $pending = Griffin_Login_Store::wallet_rows( $user_id, 200 );
        $sum     = 0;
        foreach ( (array) $pending as $row ) {
            if ( 'debit' === $row->type && 'pending' === $row->status ) {
                $sum += (int) $row->amount;
            }
        }
        if ( $amount + $sum > (int) Griffin_Login_Store::wallet_balance( $user_id ) ) {
            return 'withdraw_insufficient';
        }
        Griffin_Login_Store::wallet_add( $user_id, $amount, 'debit', 'درخواست برداشت به ' . $dest, 'pending', 'withdraw' );
        return 'withdraw_requested';
    }

    /**
     * کد تخفیف اختصاصی.
     *
     * @param int $user_id کاربر.
     * @return string
     */
    private function do_coupon_request( $user_id ) {
        if ( ! Griffin_Login::has_woocommerce() ) {
            return 'error';
        }
$owned = Griffin_Login_Store::coupons_owned( $user_id );
        if ( $owned >= 3 ) {
            return 'coupon_limit';
        }
        $code   = 'GL' . $user_id . wp_rand( 1000, 9999 );
        $coupon = new WC_Coupon();
        $coupon->set_code( $code );
        $coupon->set_discount_type( 'percent' );
        $coupon->set_amount( 10 );
        $coupon->set_usage_limit( 1 );
        $coupon->set_usage_limit_per_user( 1 );
        $coupon->set_date_expires( time() + ( 30 * DAY_IN_SECONDS ) );
        $coupon->set_description( 'کد اختصاصی کاربر #' . $user_id );
        $coupon->update_meta_data( '_griffin_owner', $user_id );
        $coupon->save();
        return 'coupon_created';
    }

    /**
     * درخواست همکاری.
     *
     * @param int $user_id کاربر.
     * @return string
     */
    private function do_partner_submit( $user_id ) {
        $brand = isset( $_POST['brand'] ) ? sanitize_text_field( wp_unslash( $_POST['brand'] ) ) : '';
        $phone = isset( $_POST['phone'] ) ? Griffin_Login_Security::phone( wp_unslash( $_POST['phone'] ) ) : '';
        if ( '' === $brand || ! Griffin_Login_Security::valid_phone( $phone ) ) {
            return 'invalid';
        }
        Griffin_Login_Store::partner_create( $user_id, $_POST );
        Griffin_Login_Store::ticket_create( $user_id, 'درخواست همکاری: ' . $brand, 'partner', 'normal', 'درخواست همکاری برای برند ' . $brand . ' ثبت شد.' );
        return 'partner_sent';
    }

    /**
     * اکشن‌های مدیر روی کاربر.
     *
     * @param string $action اکشن.
     * @return string
     */
    private function do_admin_user( $action ) {
        $target = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
        if ( ! $target || ! get_user_by( 'id', $target ) ) {
            return 'invalid';
        }
        if ( 'user_role' === $action ) {
            $role = isset( $_POST['role'] ) ? sanitize_key( wp_unslash( $_POST['role'] ) ) : '';
            if ( ! get_role( $role ) ) {
                return 'invalid';
            }
            $user = new WP_User( $target );
            $user->set_role( $role );
            return 'saved';
        }
        $amount = isset( $_POST['amount'] ) ? absint( $_POST['amount'] ) : 0;
        if ( $amount < 1 ) {
            return 'invalid';
        }
        $reason = isset( $_POST['reason'] ) ? sanitize_text_field( wp_unslash( $_POST['reason'] ) ) : 'افزایش اعتبار توسط مدیر';
        Griffin_Login_Store::wallet_add( $target, $amount, 'credit', $reason, 'approved', 'admin' );
        return 'saved';
    }

    /**
     * ساخت نقش.
     *
     * @return string
     */
    private function do_role_create() {
        $name = isset( $_POST['role_name'] ) ? sanitize_text_field( wp_unslash( $_POST['role_name'] ) ) : '';
        $base = isset( $_POST['base'] ) ? sanitize_key( wp_unslash( $_POST['base'] ) ) : 'customer';
        $from = get_role( $base );
        if ( '' === $name || ! $from ) {
            return 'invalid';
        }
        $slug = 'gl_' . sanitize_key( str_replace( ' ', '_', $name ) );
        if ( ! get_role( $slug ) ) {
            add_role( $slug, $name, (array) $from->capabilities );
        }
        return 'saved';
    }

    /**
     * تخصیص اشتراک به کاربر توسط مدیر.
     *
     * @return string
     */
    private function do_sub_assign() {
        $user_login = isset( $_POST['user_login'] ) ? sanitize_text_field( wp_unslash( $_POST['user_login'] ) ) : '';
        $plan       = isset( $_POST['plan'] ) ? sanitize_key( wp_unslash( $_POST['plan'] ) ) : '';
        $expires    = isset( $_POST['expires'] ) ? sanitize_text_field( wp_unslash( $_POST['expires'] ) ) : '';
        $user       = get_user_by( 'login', $user_login );
        if ( ! $user && is_email( $user_login ) ) {
            $user = get_user_by( 'email', $user_login );
        }
        if ( ! $user || '' === $plan ) {
            return 'invalid';
        }
        $ts = $expires ? strtotime( $expires ) : 0;
        Griffin_Login_Store::sub_set( $user->ID, $plan, 'active', $ts ? date_i18n( 'Y-m-d H:i:s', $ts ) : '', 'admin' );
        return 'sub_assigned';
    }

    /**
     * به‌روزرسانی وضعیت یک سفارش ووکامرس (تأیید/رد/تکمیل…).
     *
     * @return string
     */
    private function do_order_update() {
        if ( ! Griffin_Login::has_woocommerce() || ! function_exists( 'wc_get_order' ) ) {
            return 'error';
        }
        $order_id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
        $status   = isset( $_POST['order_status'] ) ? preg_replace( '/[^a-z0-9_\-]/', '', sanitize_text_field( wp_unslash( $_POST['order_status'] ) ) ) : '';
        $allowed  = array( 'pending', 'processing', 'on-hold', 'completed', 'cancelled', 'refunded', 'failed' );
        $order    = $order_id ? wc_get_order( $order_id ) : false;
        if ( ! $order || ! is_object( $order ) || ! method_exists( $order, 'update_status' ) || ! in_array( $status, $allowed, true ) ) {
            return 'invalid';
        }
        $note = isset( $_POST['note'] ) ? sanitize_text_field( wp_unslash( $_POST['note'] ) ) : '';
        $order->update_status( $status, '' !== $note ? $note . ' — ' : '' );
        $order->save();
        return 'saved';
    }

    /**
     * حذف یک سفارش ووکامرس (انتقال به زباله‌دان).
     *
     * @return string
     */
    private function do_order_delete() {
        if ( ! Griffin_Login::has_woocommerce() || ! function_exists( 'wc_get_order' ) ) {
            return 'error';
        }
        $order_id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
        $order    = $order_id ? wc_get_order( $order_id ) : false;
        if ( ! $order || ! is_object( $order ) || ! method_exists( $order, 'delete' ) ) {
            return 'invalid';
        }
        $order->delete( true );
        return 'removed';
    }

    /**
     * تأیید/رد درخواست شارژ کیف پول.
     *
     * @return string
     */
    private function do_wallet_decide() {
        $row    = isset( $_POST['row'] ) ? absint( $_POST['row'] ) : 0;
        $decide = isset( $_POST['decide'] ) ? sanitize_key( wp_unslash( $_POST['decide'] ) ) : '';
        if ( ! $row || ! in_array( $decide, array( 'approved', 'rejected' ), true ) ) {
            return 'invalid';
        }
        Griffin_Login_Store::wallet_set_status( $row, $decide );
        return 'saved';
    }

    /**
     * تأیید همکاری.
     *
     * @return string
     */
    private function do_partner_decide() {
        $row    = isset( $_POST['row'] ) ? absint( $_POST['row'] ) : 0;
        $decide = isset( $_POST['decide'] ) ? sanitize_key( wp_unslash( $_POST['decide'] ) ) : '';
        if ( ! $row ) {
            return 'invalid';
        }
        Griffin_Login_Store::partner_set_status( $row, $decide );
        return 'saved';
    }

    /**
     * ساخت کوپن.
     *
     * @return string
     */
    private function do_coupon_create() {
        if ( ! Griffin_Login::has_woocommerce() ) {
            return 'error';
        }
        $code = isset( $_POST['code'] ) ? wc_format_coupon_code( sanitize_text_field( wp_unslash( $_POST['code'] ) ) ) : '';
        $type = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : 'percent';
        $amt  = isset( $_POST['amount'] ) ? (float) wp_unslash( $_POST['amount'] ) : 0;
        if ( '' === $code || $amt <= 0 ) {
            return 'invalid';
        }
        if ( wc_get_coupon_id_by_code( $code ) ) {
            return 'coupon_exists';
        }
        $coupon = new WC_Coupon();
        $coupon->set_code( $code );
        $coupon->set_discount_type( 'fixed_cart' === $type ? 'fixed_cart' : 'percent' );
        $coupon->set_amount( $amt );
        $days = isset( $_POST['days'] ) ? absint( $_POST['days'] ) : 0;
        if ( $days ) {
            $coupon->set_date_expires( time() + ( $days * DAY_IN_SECONDS ) );
        }
        if ( ! empty( $_POST['limit'] ) ) {
            $coupon->set_usage_limit( absint( $_POST['limit'] ) );
        }
        if ( ! empty( $_POST['min'] ) ) {
            $coupon->set_minimum_amount( (float) wp_unslash( $_POST['min'] ) );
        }
        if ( ! empty( $_POST['description'] ) ) {
            $coupon->set_description( sanitize_text_field( wp_unslash( $_POST['description'] ) ) );
        }
        if ( ! empty( $_POST['owner'] ) ) {
            $coupon->update_meta_data( '_griffin_owner', absint( $_POST['owner'] ) );
        }
        $coupon->save();
        return 'coupon_created';
    }

    /**
     * ذخیره طرح.
     *
     * @return string
     */
    private function do_plan_save() {
        $name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
        if ( '' === $name ) {
            return 'invalid';
        }
        Griffin_Login_Store::plan_save( $_POST );
        return 'saved';
    }

    /**
     * آزمایش تلگرام.
     *
     * @return string
     */
    private function do_channel_test() {
        $channels = Griffin_Login_Store::channels();
        if ( empty( $channels['telegram_token'] ) ) {
            return 'channel_fail';
        }
        $response = wp_remote_get( 'https://api.telegram.org/bot' . $channels['telegram_token'] . '/getMe', array( 'timeout' => 15 ) );
        if ( is_wp_error( $response ) ) {
            return 'channel_fail';
        }
        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        return ( is_array( $body ) && ! empty( $body['ok'] ) ) ? 'channel_ok' : 'channel_fail';
    }

    /* ---------------------------------------------------------------------
     * اجزای رابط
     * ------------------------------------------------------------------ */

    /**
     * پیام وضعیت.
     *
     * @return string
     */
    public function notice() {
        if ( empty( $_GET['gl_msg'] ) ) {
            return '';
        }
        $code = sanitize_key( wp_unslash( $_GET['gl_msg'] ) );
        $map  = array(
            'saved'            => array( 'تغییرات با موفقیت ذخیره شد.', 'ok' ),
            'removed'          => array( 'با موفقیت حذف شد.', 'ok' ),
            'invalid'          => array( 'اطلاعات واردشده کامل یا معتبر نیست.', 'error' ),
            'error'            => array( 'انجام عملیات ممکن نشد؛ دوباره تلاش کنید.', 'error' ),
            'forbidden'        => array( 'دسترسی به این عملیات مجاز نیست.', 'error' ),
            'email_taken'      => array( 'این ایمیل قبلاً برای حساب دیگری ثبت شده است.', 'error' ),
            'wrong_password'   => array( 'رمز عبور فعلی درست نیست.', 'error' ),
            'weak_password'    => array( 'رمز جدید باید حداقل ۸ کاراکتر و شامل حرف و عدد باشد.', 'error' ),
            'mismatch'         => array( 'رمز جدید و تکرار آن یکسان نیست.', 'error' ),
            'password_saved'   => array( 'رمز عبور به‌روزرسانی شد.', 'ok' ),
            'ticket_created'   => array( 'تیکت شما ثبت شد؛ پاسخ در همین بخش نمایش داده می‌شود.', 'ok' ),
            'wallet_requested' => array( 'درخواست شارژ ثبت شد و در انتظار تأیید مدیر است.', 'ok' ),
            'withdraw_requested' => array( 'درخواست برداشت ثبت شد و در انتظار بررسی مدیر است.', 'ok' ),
            'withdraw_insufficient' => array( 'موجودی یا درخواست‌های در انتظار کافی نیست.', 'bad' ),
            'sub_assigned' => array( 'اشتراک کاربر ذخیره شد.', 'ok' ),
            'coupon_created'   => array( 'کد تخفیف ساخته شد.', 'ok' ),
            'coupon_exists'    => array( 'این کد تخفیف قبلاً وجود دارد.', 'error' ),
            'coupon_limit'     => array( 'حداکثر ۳ کد اختصاصی برای هر کاربر مجاز است.', 'error' ),
            'partner_sent'     => array( 'درخواست همکاری شما ثبت شد.', 'ok' ),
            'channel_ok'       => array( 'اتصال تلگرام برقرار است.', 'ok' ),
            'channel_fail'     => array( 'اتصال تلگرام برقرار نشد؛ توکن را بررسی کنید.', 'error' ),
        );
        if ( ! isset( $map[ $code ] ) ) {
            return '';
        }
        return '<div class="grd-notice is-' . esc_attr( $map[ $code ][1] ) . '">' . esc_html( $map[ $code ][0] ) . '</div>';
    }

    /**
     * کارت آمار.
     *
     * @param string $label برچسب.
     * @param string $value مقدار.
     * @param string $hint  توضیح.
     * @param string $icon  آیکون.
     * @param string $link  پیوند.
     * @return void
     */
    public function stat( $label, $value, $hint = '', $icon = 'grid', $link = '' ) {
        $tag = $link ? 'a' : 'div';
        echo '<' . $tag . ' class="grd-stat"' . ( $link ? ' href="' . esc_url( $link ) . '"' : '' ) . '>';
        echo '<span class="grd-stat-ico">';
        $this->ico( $icon );
        echo '</span><div class="grd-stat-body"><span>' . esc_html( $label ) . '</span><strong>' . esc_html( $value ) . '</strong>';
        if ( $hint ) {
            echo '<small>' . esc_html( $hint ) . '</small>';
        }
        echo '</div></' . $tag . '>';
    }

    /**
     * جدول.
     *
     * @param array $head سرستون.
     * @param array $rows سطرها.
     * @return void
     */
    public function table( $head, $rows ) {
        echo '<div class="grd-table-wrap"><table class="grd-table"><thead><tr>';
        foreach ( $head as $cell ) {
            echo '<th>' . esc_html( $cell ) . '</th>';
        }
        echo '</tr></thead><tbody>';
        foreach ( $rows as $row ) {
            echo '<tr>';
            foreach ( $row as $cell ) {
                echo '<td>' . $cell . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            }
            echo '</tr>';
        }
        echo '</tbody></table></div>';
    }

    /**
     * حالت خالی.
     *
     * @param string $icon  آیکون.
     * @param string $title عنوان.
     * @param string $text  متن.
     * @param string $link  پیوند.
     * @param string $label برچسب.
     * @return void
     */
    public function empty_state( $icon, $title, $text = '', $link = '', $label = '' ) {
        echo '<div class="grd-empty"><span class="grd-empty-ico">';
        $this->ico( $icon );
        echo '</span><h3>' . esc_html( $title ) . '</h3>';
        if ( $text ) {
            echo '<p>' . esc_html( $text ) . '</p>';
        }
        if ( $link && $label ) {
            echo '<a class="grd-btn" href="' . esc_url( $link ) . '">' . esc_html( $label ) . '</a>';
        }
        echo '</div>';
    }

    /**
     * نشان سفارش.
     *
     * @param string $status وضعیت.
     * @return string
     */
    public function order_badge( $status ) {
        $map = array(
            'pending'    => array( 'در انتظار پرداخت', 'warn' ),
            'processing' => array( 'در حال انجام', 'info' ),
            'on-hold'    => array( 'در انتظار بررسی', 'warn' ),
            'completed'  => array( 'تکمیل‌شده', 'ok' ),
            'cancelled'  => array( 'لغو‌شده', 'danger' ),
            'refunded'   => array( 'بازپرداخت', 'muted' ),
            'failed'     => array( 'ناموفق', 'danger' ),
            'trash'      => array( 'حذف‌شده', 'muted' ),
        );
        $data = isset( $map[ $status ] ) ? $map[ $status ] : array( $status, 'muted' );
        return '<span class="grd-badge ' . esc_attr( $data[1] ) . '">' . esc_html( $data[0] ) . '</span>';
    }

    /**
     * نشان وضعیت عمومی.
     *
     * @param string $status وضعیت.
     * @return string
     */
    public function status_badge( $status ) {
        $map = array(
            'open'     => array( 'باز', 'info' ),
            'answered' => array( 'پاسخ‌داده', 'ok' ),
            'pending'  => array( 'در انتظار', 'warn' ),
            'closed'   => array( 'بسته', 'muted' ),
            'approved' => array( 'تأییدشده', 'ok' ),
            'rejected' => array( 'ردشده', 'danger' ),
        );
        $data = isset( $map[ $status ] ) ? $map[ $status ] : array( $status, 'muted' );
        return '<span class="grd-badge ' . esc_attr( $data[1] ) . '">' . esc_html( $data[0] ) . '</span>';
    }

    /**
     * برچسب نقش کاربر.
     *
     * @param WP_User $user کاربر.
     * @return string
     */
    public function role_label( $user ) {
        $roles = (array) $user->roles;
        $name  = ! empty( $roles ) ? $roles[0] : 'subscriber';
        $all   = wp_roles()->roles;
        return isset( $all[ $name ] ) ? $all[ $name ]['name'] : $name;
    }

    /**
     * برچسب دپارتمان.
     *
     * @param string $key کلید.
     * @return string
     */
    public function department_label( $key ) {
        $map = array(
            'general'  => 'عمومی',
            'orders'   => 'سفارش‌ها',
            'payments' => 'پرداخت‌ها',
            'technical'=> 'فنی',
            'wallet'   => 'کیف پول',
            'plans'    => 'طرح‌ها',
            'partner'  => 'همکاری',
            'account'  => 'حساب کاربری',
        );
        return isset( $map[ $key ] ) ? $map[ $key ] : 'عمومی';
    }

    /**
     * طرح فعلی کاربر.
     *
     * @param int $user_id کاربر.
     * @return string
     */
    public function user_plan_label( $user_id ) {
        $plan = get_user_meta( $user_id, 'griffin_plan', true );
        if ( ! $plan ) {
            return 'رایگان';
        }
        $data = Griffin_Login_Store::plan( $plan );
        return $data ? $data['name'] : 'رایگان';
    }

    /**
     * شماره صفحه.
     *
     * @return int
     */
    public function paged() {
        $paged = isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1;
        return max( 1, $paged );
    }

    /**
     * صفحه‌بندی.
     *
     * @param int $pages   تعداد صفحات.
     * @param int $current صفحه جاری.
     * @return void
     */
    public function pager( $pages, $current ) {
        if ( $pages < 2 ) {
            return;
        }
        $args = array();
        foreach ( $_GET as $key => $value ) {
            if ( is_scalar( $value ) && 'paged' !== $key ) {
                $args[ sanitize_key( $key ) ] = sanitize_text_field( wp_unslash( $value ) );
            }
        }
        echo '<nav class="grd-pager">';
        if ( $current > 1 ) {
            $args['paged'] = $current - 1;
            echo '<a class="grd-btn ghost sm" href="' . esc_url( $this->core->dashboard_url( $args ) ) . '">قبلی</a>';
        }
        echo '<span>صفحه ' . esc_html( number_format_i18n( $current ) ) . ' از ' . esc_html( number_format_i18n( $pages ) ) . '</span>';
        if ( $current < $pages ) {
            $args['paged'] = $current + 1;
            echo '<a class="grd-btn ghost sm" href="' . esc_url( $this->core->dashboard_url( $args ) ) . '">بعدی</a>';
        }
        echo '</nav>';
    }

    /**
     * فیلدهای مخفی فرم.
     *
     * @param string $action اکشن.
     * @param string $view   بازگشت.
     * @param array  $extra  فیلدهای اضافه.
     * @return void
     */
    public function form_hidden( $action, $view, $extra = array() ) {
        echo $this->hidden_html( $action, $view, $extra ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    /**
     * فیلدهای مخفی به صورت رشته.
     *
     * @param string $action اکشن.
     * @param string $view   بازگشت.
     * @param array  $extra  فیلدها.
     * @return string
     */
    public function hidden_html( $action, $view, $extra = array() ) {
        $out = wp_nonce_field( 'griffin_dash_action', '_wpnonce', true, false );
        $out .= '<input type="hidden" name="action" value="griffin_dash" />';
        $out .= '<input type="hidden" name="gl_action" value="' . esc_attr( $action ) . '" />';
        $out .= '<input type="hidden" name="view" value="' . esc_attr( $view ) . '" />';
        foreach ( $extra as $key => $value ) {
            $out .= '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" />';
        }
        return $out;
    }

    /**
     * قالب‌بندی مبلغ.
     *
     * @param mixed $amount مبلغ.
     * @return string
     */
    public function money( $amount ) {
        return number_format_i18n( (int) $amount ) . ' تومان';
    }

    /**
     * چاپ آیکون.
     *
     * @param string $name نام.
     * @return void
     */
    public function ico( $name ) {
        echo $this->ico_html( $name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    /**
     * آیکون به صورت رشته.
     *
     * @param string $name نام.
     * @return string
     */
    public function ico_html( $name ) {
        $icons = array(
            'grid'      => '<rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>',
            'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5c1.3-3.6 4-5.5 7.5-5.5s6.2 1.9 7.5 5.5"/>',
            'bag'       => '<path d="M6 8h12l-1 12H7L6 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
            'card'      => '<rect x="2.5" y="5" width="19" height="14" rx="3"/><path d="M2.5 10h19"/>',
            'download'  => '<path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M4 20h16"/>',
            'wallet'    => '<path d="M3 8.5A2.5 2.5 0 0 1 5.5 6H18a3 3 0 0 1 3 3v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8.5Z"/><path d="M16.5 12h2.5"/>',
            'tag'       => '<path d="M20.5 13.3 13 20.8a2 2 0 0 1-2.8 0L3 13.6V3h10.6l6.9 6.9a2 2 0 0 1 0 3.4Z"/><circle cx="8" cy="8" r="1.4"/>',
            'heart'     => '<path d="M12 20.3 4.7 13a4.8 4.8 0 0 1 0-6.8 4.8 4.8 0 0 1 6.8 0l.5.5.5-.5a4.8 4.8 0 0 1 6.8 0 4.8 4.8 0 0 1 0 6.8Z"/>',
            'ticket'    => '<path d="M3 8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4Z"/><path d="M12 7v10" stroke-dasharray="2 3"/>',
            'crown'     => '<path d="M3 18h18l-1.5-9-4.5 3.5L12 6 9 12.5 4.5 9 3 18Z"/>',
            'handshake' => '<path d="M8 12 5 9l4-4 3 3 3-3 4 4-3 3"/><path d="m8 12 4 4 4-4"/><path d="M4 20h16"/>',
            'settings'  => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2 2 2 0 1 1-4 0 1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 3 15a2 2 0 1 1 0-4 1.7 1.7 0 0 0 1.4-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1A1.7 1.7 0 0 0 10 4a2 2 0 1 1 4 0 1.7 1.7 0 0 0 2.9 1.4l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1A1.7 1.7 0 0 0 21 11a2 2 0 1 1 0 4Z"/>',
            'users'     => '<circle cx="9" cy="8" r="3.4"/><path d="M2.8 20c1-3.1 3.2-4.7 6.2-4.7s5.2 1.6 6.2 4.7"/><path d="M17 5.5a3 3 0 0 1 0 5.9"/><path d="M18.5 15.4c1.6.6 2.7 2 3.2 4.1"/>',
            'shield'    => '<path d="M12 2.8 4.5 6v6c0 4.4 3 7.7 7.5 9.2 4.5-1.5 7.5-4.8 7.5-9.2V6L12 2.8Z"/><path d="m9 12 2.2 2.2L15.5 10"/>',
            'chart'     => '<path d="M4 20V10"/><path d="M10 20V4"/><path d="M16 20v-7"/><path d="M22 20H2"/>',
            'megaphone' => '<path d="m3 11 14-6v14L3 13v-2Z"/><path d="M6 12.5V18a2 2 0 0 0 4 0v-4"/>',
            'share'     => '<circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="m8.2 10.8 7.6-3.6"/><path d="m8.2 13.2 7.6 3.6"/>',
            'logout'    => '<path d="M15 5H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h9"/><path d="m17 8 4 4-4 4"/><path d="M21 12H10"/>',
            'check'     => '<path d="m5 12.5 4.5 4.5L19 7"/>',
            'x'         => '<path d="M6 6l12 12M18 6 6 18"/>',
            'plus'      => '<path d="M12 5v14M5 12h14"/>',
            'arrow'     => '<path d="M19 12H5"/><path d="m11 6-6 6 6 6"/>',
            'menu'      => '<path d="M4 7h16M4 12h16M4 17h16"/>',
            'bell'      => '<path d="M18 9a6 6 0 1 0-12 0c0 5-2 6-2 6h16s-2-1-2-6"/><path d="M10.5 19a2 2 0 0 0 3 0"/>',
        );
        $path = isset( $icons[ $name ] ) ? $icons[ $name ] : $icons['grid'];
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
    }
}