<?php
/**
 * بخش‌های مدیریتی داشبورد گریفین.
 *
 * @package GriffinLogin
 */

defined( 'ABSPATH' ) || exit;

class Griffin_Login_Dashboard_Admin {

    /** @var Griffin_Login_Dashboard */
    private $dash;

    /** @var Griffin_Login */
    private $core;

    /**
     * سازنده.
     *
     * @param Griffin_Login_Dashboard $dash داشبورد.
     */
    public function __construct( $dash ) {
        $this->dash = $dash;
        $this->core = $dash->core;
    }

    /**
     * رندر بخش.
     *
     * @param string $view کلید.
     * @return void
     */
    public function render( $view ) {
        switch ( $view ) {
            case 'a-users':
                $this->users();
                break;
            case 'a-roles':
                $this->roles();
                break;
            case 'a-orders':
                $this->orders();
                break;
            case 'a-order':
                $this->order_detail();
                break;
            case 'a-tickets':
                $this->dash->s_tickets( 0 );
                break;
            case 'a-wallet':
                $this->wallet();
                break;
            case 'a-coupons':
                $this->coupons();
                break;
            case 'a-plans':
                $this->plans();
                break;
            case 'a-subs':
                $this->subs();
                break;
            case 'a-marketing':
                $this->marketing();
                break;
            case 'a-channels':
                $this->channels();
                break;
            case 'a-partners':
                $this->partners();
                break;
            case 'a-reports':
                $this->reports();
                break;
            default:
                $this->reports();
        }
    }

    /**
     * نشانی فرم.
     *
     * @return string
     */
    private function post_url() {
        return admin_url( 'admin-post.php' );
    }

    /* ---------------------------------------------------------------------
     * کاربران و نقش‌ها
     * ------------------------------------------------------------------ */

    /** مدیریت کاربران. */
    private function users() {
        $search = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
        $paged  = $this->dash->paged();
        $args   = array(
            'number'  => 15,
            'offset'  => ( $paged - 1 ) * 15,
            'orderby' => 'registered',
            'order'   => 'DESC',
        );
        if ( $search ) {
            $args['search']         = '*' . $search . '*';
            $args['search_columns'] = array( 'user_login', 'user_email', 'display_name' );
        }
        $query = new WP_User_Query( $args );
        $users = $query->get_results();
        $total = (int) $query->get_total();

        echo '<section class="grd-card"><header class="grd-card-head"><h2>کاربران سایت</h2><span class="grd-chip">' . esc_html( number_format_i18n( $total ) . ' کاربر' ) . '</span></header>';
        echo '<div class="grd-card-body"><form class="grd-search" method="get" action="' . esc_url( $this->core->dashboard_url() ) . '">';
        echo '<input type="hidden" name="view" value="a-users" /><input type="search" name="q" value="' . esc_attr( $search ) . '" placeholder="نام، ایمیل یا نام کاربری" /><button class="grd-btn sm" type="submit">جستجو</button></form></div>';

        if ( empty( $users ) ) {
            $this->dash->empty_state( 'users', 'کاربری یافت نشد', 'عبارت جستجو را تغییر دهید.' );
            echo '</section>';
            return;
        }

        $rows = array();
        foreach ( $users as $user ) {
            $wallet = Griffin_Login_Store::wallet_balance( $user->ID );
            $rows[] = array(
                '<div class="grd-user-cell"><img src="' . esc_url( get_avatar_url( $user->ID, array( 'size' => 48 ) ) ) . '" alt="" /><div><span class="grd-strong">' . esc_html( $user->display_name ) . '</span><span class="grd-meta" dir="ltr">' . esc_html( $user->user_email ) . '</span></div></div>',
                esc_html( $this->dash->role_label( $user ) ),
                esc_html( $this->dash->money( $wallet ) ),
                esc_html( mysql2date( 'Y/m/d', $user->user_registered ) ),
                '<a class="grd-btn ghost sm" href="' . esc_url( admin_url( 'user-edit.php?user_id=' . $user->ID ) ) . '">ویرایش</a>',
            );
        }
        $this->dash->table( array( 'کاربر', 'نقش', 'کیف پول', 'عضویت', '' ), $rows );
        echo '</section>';

        $this->dash->pager( (int) ceil( $total / 15 ), $paged );

        echo '<div class="grd-columns">';
        echo '<section class="grd-card"><header class="grd-card-head"><h2>تغییر نقش کاربر</h2></header><div class="grd-card-body">';
        echo '<form class="grd-form" method="post" action="' . esc_url( $this->post_url() ) . '">';
        $this->dash->form_hidden( 'user_role', 'a-users' );
        echo '<div class="grd-grid-2"><label class="grd-field"><span>شناسه کاربر</span><input type="number" name="user_id" min="1" required /></label>';
        echo '<label class="grd-field"><span>نقش جدید</span><select name="role">';
        foreach ( wp_roles()->roles as $key => $role ) {
            echo '<option value="' . esc_attr( $key ) . '">' . esc_html( $role['name'] ) . '</option>';
        }
        echo '</select></label></div><div class="grd-actions"><button class="grd-btn primary" type="submit">اعمال نقش</button></div></form>';
        echo '</div></section>';

        echo '<section class="grd-card"><header class="grd-card-head"><h2>افزایش اعتبار کیف پول</h2></header><div class="grd-card-body">';
        echo '<form class="grd-form" method="post" action="' . esc_url( $this->post_url() ) . '">';
        $this->dash->form_hidden( 'user_credit', 'a-users' );
        echo '<div class="grd-grid-2"><label class="grd-field"><span>شناسه کاربر</span><input type="number" name="user_id" min="1" required /></label>';
        echo '<label class="grd-field"><span>مبلغ (تومان)</span><input type="number" name="amount" step="1000" min="1000" required /></label></div>';
        echo '<label class="grd-field"><span>شرح</span><input type="text" name="reason" value="افزایش اعتبار توسط مدیر" /></label>';
        echo '<div class="grd-actions"><button class="grd-btn primary" type="submit">افزودن اعتبار</button></div></form>';
        echo '</div></section></div>';
    }

    /** مدیریت نقش‌ها. */
    private function roles() {
        global $wpdb;
        $roles   = wp_roles()->roles;
        $counts  = array();
        $query   = "SELECT meta_value AS role, COUNT(*) AS total FROM {$wpdb->usermeta} WHERE meta_key = %s GROUP BY meta_value";
        $results = $wpdb->get_results( $wpdb->prepare( $query, $wpdb->prefix . 'capabilities' ) );
        foreach ( (array) $results as $row ) {
            $caps = maybe_unserialize( $row->role );
            if ( is_array( $caps ) ) {
                $counts[ key( $caps ) ] = (int) $row->total;
            }
        }

        echo '<section class="grd-card"><header class="grd-card-head"><h2>نقش‌های سایت</h2></header><div class="grd-card-body"><div class="grd-roles">';
        foreach ( $roles as $key => $role ) {
            echo '<article class="grd-role"><div><strong>' . esc_html( $role['name'] ) . '</strong><code dir="ltr">' . esc_html( $key ) . '</code></div>';
            echo '<span class="grd-chip">' . esc_html( number_format_i18n( isset( $counts[ $key ] ) ? $counts[ $key ] : 0 ) . ' کاربر' ) . '</span>';
            $caps_count = isset( $role['capabilities'] ) && is_array( $role['capabilities'] ) ? count( array_filter( $role['capabilities'] ) ) : 0;
            echo '<span class="grd-meta">' . esc_html( number_format_i18n( $caps_count ) . ' دسترسی' ) . '</span></article>';
        }
        echo '</div></div></section>';

        echo '<section class="grd-card"><header class="grd-card-head"><h2>ساخت نقش سفارشی</h2></header><div class="grd-card-body">';
        echo '<form class="grd-form" method="post" action="' . esc_url( $this->post_url() ) . '">';
        $this->dash->form_hidden( 'role_create', 'a-roles' );
        echo '<div class="grd-grid-2"><label class="grd-field"><span>نام نمایشی نقش</span><input type="text" name="role_name" required /></label>';
        echo '<label class="grd-field"><span>کپی دسترسی از</span><select name="base">';
        foreach ( $roles as $key => $role ) {
            echo '<option value="' . esc_attr( $key ) . '" ' . selected( $key, 'customer', false ) . '>' . esc_html( $role['name'] ) . '</option>';
        }
        echo '</select></label></div><div class="grd-actions"><button class="grd-btn primary" type="submit">ساخت نقش</button></div></form>';
        echo '<p class="grd-hint">نقش جدید با همان دسترسی‌های نقش انتخابی ساخته می‌شود و بعداً از افزونه‌های مدیریت نقش قابل ویرایش است.</p>';
        echo '</div></section>';
    }

    /* ---------------------------------------------------------------------
     * سفارش‌ها و کیف پول
     * ------------------------------------------------------------------ */

    /** وضعیت‌های مجاز ووکامرس. */
    private function order_statuses() {
        return array(
            ''           => 'همه',
            'wc-pending' => 'در انتظار پرداخت',
            'wc-processing' => 'در حال انجام',
            'wc-on-hold' => 'در انتظار بررسی',
            'wc-completed' => 'تکمیل شده',
            'wc-cancelled' => 'لغو شده',
            'wc-refunded' => 'مسترد شده',
            'wc-failed' => 'ناموفق',
        );
    }

    /** برچسب فارسی وضعیت سفارش. */
    private function order_status_label( $status ) {
        $map = array(
            'pending'    => 'در انتظار پرداخت',
            'processing' => 'در حال انجام',
            'on-hold'    => 'در انتظار بررسی',
            'completed'  => 'تکمیل شده',
            'cancelled'  => 'لغو شده',
            'refunded'   => 'مسترد شده',
            'failed'     => 'ناموفق',
            'trash'      => 'زباله‌دان',
        );
        $key = strtolower( (string) $status );
        if ( 0 === strpos( $key, 'wc-' ) ) {
            $key = substr( $key, 3 );
        }
        return isset( $map[ $key ] ) ? $map[ $key ] : $key;
    }

    /** مدیریت سفارش‌ها: فهرست + جست‌وجو + فیلتر وضعیت. */
    private function orders() {
        $paged  = $this->dash->paged();
        $status = isset( $_GET['status'] ) ? preg_replace( '/[^a-z0-9_\-]/', '', sanitize_text_field( wp_unslash( $_GET['status'] ) ) ) : '';
        $search = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';

        echo '<section class="grd-card"><header class="grd-card-head"><h2>مدیریت سفارش‌ها</h2>';
        echo '<form method="get" action="' . esc_url( home_url( '/' ) ) . '" class="grd-search"><input type="hidden" name="view" value="a-orders" />';
        if ( '' !== $status ) {
            echo '<input type="hidden" name="status" value="' . esc_attr( $status ) . '" />';
        }
        echo '<input type="search" name="q" value="' . esc_attr( $search ) . '" placeholder="شماره سفارش یا ایمیل…" /></form>';
        echo '</header>';

        if ( ! Griffin_Login::has_woocommerce() || ! function_exists( 'wc_get_orders' ) ) {
            echo '</section>';
            $this->dash->empty_state( 'bag', 'ووکامرس فعال نیست', 'برای مدیریت سفارش‌ها ووکامرس را نصب و فعال کنید.' );
            return;
        }

        echo '<div class="grd-filters">';
        foreach ( $this->order_statuses() as $key => $label ) {
            echo '<a class="grd-filter' . ( $status === $key ? ' is-active' : '' ) . '" href="' . esc_url( $this->core->dashboard_url( array( 'view' => 'a-orders', 'status' => $key, 'q' => $search ? $search : null ) ) ) . '">' . esc_html( $label ) . '</a>';
        }
        echo '</div>';

        $args = array(
            'limit'    => 15,
            'page'     => max( 1, $paged ),
            'paginate' => true,
            'orderby'  => 'date',
            'order'    => 'DESC',
        );
        if ( $status ) {
            $args['status'] = $status;
        }
        if ( $search ) {
            if ( ctype_digit( $search ) ) {
                /* جست‌وجوی مستقیم شماره سفارش — با همه فروشگاه‌های سفارش (CPT/HPOS) سازگار است. */
                $direct = wc_get_order( absint( $search ) );
                $orders = ( $direct && is_object( $direct ) && method_exists( $direct, 'get_id' ) ) ? array( $direct ) : array();
                $query  = null;
            } else {
                $args['billing_email'] = $search;
            }
        }

        if ( ! isset( $orders ) ) {
            try {
                $query  = wc_get_orders( $args );
                $orders = ( is_object( $query ) && isset( $query->orders ) ) ? $query->orders : (array) $query;
            } catch ( Exception $e ) {
                /* برخی نسخه‌های ووکامرس/HPOS برای آرگومان‌های ناشناخته استثنا می‌اندازند؛ با پرس‌وجوی ساده تلاش مجدد. */
                $args   = array(
                    'limit'   => 15,
                    'page'    => max( 1, $paged ),
                    'orderby' => 'date',
                    'order'   => 'DESC',
                );
                if ( $status ) {
                    $args['status'] = ltrim( $status, 'wc-' );
                }
                $query  = null;
                try {
                    $query  = wc_get_orders( $args );
                    $orders = ( is_object( $query ) && isset( $query->orders ) ) ? $query->orders : (array) $query;
                } catch ( Exception $e2 ) {
                    $orders = array();
                }
            }
        }
        if ( empty( $orders ) ) {
            $this->dash->empty_state( 'bag', 'سفارشی نیست', 'با این فیلتر سفارشی یافت نشد.' );
            echo '</section>';
            return;
        }

        $rows = array();
        foreach ( $orders as $order ) {
            if ( ! is_object( $order ) || ! method_exists( $order, 'get_id' ) ) {
                continue;
            }
            $customer = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
            $date     = $order->get_date_created();
            $rows[]   = array(
                '<a class="grd-strong" href="' . esc_url( $this->core->dashboard_url( array( 'view' => 'a-order', 'id' => $order->get_id() ) ) ) . '">#' . esc_html( $order->get_order_number() ) . '</a>',
                esc_html( $customer ? $customer : 'مهمان' ),
                esc_html( $date ? $date->date_i18n( 'Y/m/d H:i' ) : '—' ),
                $this->order_status_pill( $order->get_status() ),
                esc_html( $this->dash->money( $order->get_total() ) ),
                '<div class="grd-row-actions">'
                    . '<a class="grd-btn sm ghost" href="' . esc_url( $this->core->dashboard_url( array( 'view' => 'a-order', 'id' => $order->get_id() ) ) ) . '">مشاهده</a>'
                    . ( method_exists( $order, 'get_edit_order_url' ) && $order->get_edit_order_url() ? '<a class="grd-btn sm ghost" href="' . esc_url( $order->get_edit_order_url() ) . '">ووکامرس</a>' : '' )
                . '</div>',
            );
        }
        $this->dash->table( array( 'شماره', 'مشتری', 'تاریخ', 'وضعیت', 'مبلغ', 'عملیات' ), $rows );
        echo '</section>';
        if ( is_object( $query ) && isset( $query->max_num_pages ) ) {
            $this->dash->pager( (int) $query->max_num_pages, $paged );
        }
    }

    /** نشان وضعیت سفارش با رنگ اختصاصی. */
    private function order_status_pill( $status ) {
        $key   = strtolower( (string) $status );
        $tones = array(
            'completed'  => 'ok',
            'processing' => 'info',
            'pending'    => 'warn',
            'on-hold'    => 'warn',
            'cancelled'  => 'bad',
            'failed'     => 'bad',
            'refunded'   => 'info',
        );
        $tone = isset( $tones[ $key ] ) ? $tones[ $key ] : 'info';
        return '<span class="grd-badge ' . esc_attr( $tone ) . '">' . esc_html( $this->order_status_label( $status ) ) . '</span>';
    }

    /** نمایش و ویرایش یک سفارش. */
    private function order_detail() {
        if ( ! Griffin_Login::has_woocommerce() || ! function_exists( 'wc_get_order' ) ) {
            $this->dash->empty_state( 'bag', 'ووکامرس فعال نیست', 'برای مدیریت سفارش‌ها ووکامرس را نصب و فعال کنید.' );
            return;
        }
        $order_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
        $order    = $order_id ? wc_get_order( $order_id ) : false;
        if ( ! $order || ! is_object( $order ) || ! method_exists( $order, 'get_id' ) ) {
            $this->dash->empty_state( 'bag', 'سفارش یافت نشد', 'این سفارش وجود ندارد یا حذف شده است.' );
            return;
        }

        $back   = $this->core->dashboard_url( array( 'view' => 'a-orders' ) );
        $status = $order->get_status();

        echo '<section class="grd-card"><header class="grd-card-head"><h2>سفارش #' . esc_html( $order->get_order_number() ) . '</h2>';
        echo '<a class="grd-btn ghost sm" href="' . esc_url( $back ) . '">بازگشت به فهرست</a></header><div class="grd-card-body">';

        echo '<div class="grd-order-meta">';
        $date = $order->get_date_created();
        echo '<div><span>مشتری:</span> <strong>' . esc_html( trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ) ? trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ) : 'مهمان' ) . '</strong></div>';
        echo '<div><span>ایمیل:</span> <strong dir="ltr">' . esc_html( $order->get_billing_email() ? $order->get_billing_email() : '—' ) . '</strong></div>';
        echo '<div><span>تاریخ:</span> <strong>' . esc_html( $date ? $date->date_i18n( 'Y/m/d H:i' ) : '—' ) . '</strong></div>';
        echo '<div><span>مبلغ کل:</span> <strong>' . esc_html( $this->dash->money( $order->get_total() ) ) . '</strong></div>';
        echo '<div><span>روش پرداخت:</span> <strong>' . esc_html( $order->get_payment_method_title() ? $order->get_payment_method_title() : '—' ) . '</strong></div>';
        echo '</div>';

        /* اقلام سفارش */
        echo '<h3 class="grd-subtitle">اقلام سفارش</h3>';
        $rows = array();
        foreach ( $order->get_items() as $item ) {
            $rows[] = array(
                esc_html( $item->get_name() ),
                esc_html( number_format_i18n( $item->get_quantity() ) ),
                esc_html( $this->dash->money( $item->get_total() ) ),
            );
        }
        if ( empty( $rows ) ) {
            $this->dash->empty_state( 'bag', 'قلمی ثبت نشده', 'این سفارش قلم قابل‌نمایی ندارد.' );
        } else {
            $this->dash->table( array( 'محصول', 'تعداد', 'جمع' ), $rows );
        }

        /* تغییر وضعیت (تأیید سفارش) */
        echo '<h3 class="grd-subtitle">تغییر وضعیت / تأیید</h3>';
        echo '<form class="grd-form" method="post" action="' . esc_url( $this->post_url() ) . '">';
        echo $this->dash->hidden_html( 'order_update', 'a-order', array( 'id' => $order->get_id() ) );
        echo '<label class="grd-field"><span>وضعیت سفارش</span><select name="order_status">';
        foreach ( $this->order_statuses() as $key => $label ) {
            if ( '' === $key ) {
                continue;
            }
            $raw = 0 === strpos( $key, 'wc-' ) ? substr( $key, 3 ) : $key;
            echo '<option value="' . esc_attr( $raw ) . '"' . selected( $status, $raw, false ) . '>' . esc_html( $label ) . '</option>';
        }
        echo '</select></label>';
        echo '<label class="grd-field"><span>یادداشت (اختیاری)</span><input type="text" name="note" /></label>';
        echo '<div class="grd-actions"><button class="grd-btn primary" type="submit">ذخیره وضعیت</button></div>';
        echo '</form>';

        /* حذف سفارش */
        echo '<form method="post" action="' . esc_url( $this->post_url() ) . '" class="grd-danger-zone">';
        echo $this->dash->hidden_html( 'order_delete', 'a-orders', array( 'id' => $order->get_id() ) );
        echo '<button class="grd-btn danger" type="submit">حذف سفارش</button>';
        echo '<span class="grd-hint">سفارش به زباله‌دان منتقل می‌شود و بازیابی آن از بخش سفارش‌های ووکامرس ممکن است.</span>';
        echo '</form>';

        echo '</div></section>';
    }

    /** اشتراک‌های ویژه (Pro). */
    private function subs() {
        $rows = Griffin_Login_Store::sub_rows( 60 );
        echo '<section class="grd-card"><header class="grd-card-head"><h2>تخصیص اشتراک به کاربر</h2></header><div class="grd-card-body">';
        echo '<form class="grd-form" method="post" action="' . esc_url( $this->post_url() ) . '">';
        echo $this->dash->hidden_html( 'sub_assign', 'a-subs' );
        echo '<label class="grd-field"><span>نام کاربری یا ایمیل کاربر</span><input type="text" name="user_login" required /></label>';
        echo '<label class="grd-field"><span>نام طرح (pro / premium / vip یا طرح دلخواه)</span><input type="text" name="plan" value="pro" required /></label>';
        echo '<label class="grd-field"><span>تاریخ انقضا (اختیاری)</span><input type="date" name="expires" dir="ltr" /></label>';
        echo '<div class="grd-actions"><button class="grd-btn primary" type="submit">ذخیره اشتراک</button></div>';
        echo '</form></div></section>';

        echo '<section class="grd-card"><header class="grd-card-head"><h2>اشتراک‌های ثبت‌شده</h2><span class="grd-chip">' . esc_html( number_format_i18n( count( $rows ) ) ) . '</span></header>';
        if ( empty( $rows ) ) {
            $this->dash->empty_state( 'crown', 'اشتراکی ثبت نشده', 'با فرم بالا اشتراک ویژه به کاربران اختصاص دهید.' );
            echo '</section>';
            return;
        }
        $list = array();
        foreach ( $rows as $row ) {
            $user = get_user_by( 'id', (int) $row->user_id );
            $list[] = array(
                esc_html( $user ? $user->display_name : '#' . $row->user_id ),
                '<strong>' . esc_html( $row->plan ) . '</strong>',
                $this->dash->status_badge( $row->status ),
                esc_html( ! empty( $row->expires ) ? mysql2date( 'Y/m/d', $row->expires ) : 'نامحدود' ),
                '<form method="post" action="' . esc_url( $this->post_url() ) . '">' . $this->dash->hidden_html( 'sub_remove', 'a-subs', array( 'sub' => $row->id ) ) . '<button class="grd-btn sm danger" type="submit">حذف</button></form>',
            );
        }
        $this->dash->table( array( 'کاربر', 'طرح', 'وضعیت', 'انقضا', '' ), $list );
        echo '</section>';
        echo '<div class="grd-card"><header class="grd-card-head"><h2>قفل کردن محتوا با شورت‌کد</h2></header><div class="grd-card-body"><p class="grd-hint">در هر برگه یا محصول بنویسید:</p><code dir="ltr" class="grd-copy">[griffin_pro] محتوای ویژه [/griffin_pro]</code><p class="grd-hint">محصولات «فقط ویژه» را در تنظیمات → داشبورد کاربران با شناسه محصول مشخص کنید.</p></div></section>';
    }

    /** درخواست‌های کیف پول. */
    private function wallet() {
        $pending = Griffin_Login_Store::wallet_pending();
        echo '<section class="grd-card"><header class="grd-card-head"><h2>درخواست‌های شارژ در انتظار</h2><span class="grd-chip">' . esc_html( number_format_i18n( count( $pending ) ) ) . '</span></header>';
        if ( empty( $pending ) ) {
            $this->dash->empty_state( 'wallet', 'درخواستی در انتظار نیست', 'درخواست‌های شارژ کاربران پس از ثبت اینجا نمایش داده می‌شوند.' );
            echo '</section>';
            return;
        }
        $rows = array();
        foreach ( $pending as $row ) {
            $user   = get_user_by( 'id', (int) $row->user_id );
            $rows[] = array(
                esc_html( $user ? $user->display_name : '—' ),
                esc_html( $this->dash->money( $row->amount ) ),
                esc_html( $row->ref ? $row->ref : '—' ),
                esc_html( mysql2date( 'Y/m/d H:i', $row->created ) ),
                '<div class="grd-row-actions">'
                . '<form method="post" action="' . esc_url( $this->post_url() ) . '">' . $this->dash->hidden_html( 'wallet_decide', 'a-wallet', array( 'row' => $row->id, 'decide' => 'approved' ) ) . '<button class="grd-btn sm primary" type="submit">تأیید</button></form>'
                . '<form method="post" action="' . esc_url( $this->post_url() ) . '">' . $this->dash->hidden_html( 'wallet_decide', 'a-wallet', array( 'row' => $row->id, 'decide' => 'rejected' ) ) . '<button class="grd-btn sm danger" type="submit">رد</button></form>'
                . '</div>',
            );
        }
        $this->dash->table( array( 'کاربر', 'مبلغ', 'روش/مرجع', 'تاریخ', '' ), $rows );
        echo '</section>';
    }

    /* ---------------------------------------------------------------------
     * کوپن، طرح و بازاریابی
     * ------------------------------------------------------------------ */

    /** کد تخفیف. */
    private function coupons() {
        echo '<div class="grd-columns">';
        echo '<section class="grd-card"><header class="grd-card-head"><h2>ساخت کد تخفیف</h2></header><div class="grd-card-body">';
        if ( ! Griffin_Login::has_woocommerce() ) {
            echo '<p class="grd-hint">برای ساخت کد تخفیف، ووکامرس باید فعال باشد.</p>';
        } else {
            echo '<form class="grd-form" method="post" action="' . esc_url( $this->post_url() ) . '">';
            $this->dash->form_hidden( 'coupon_create', 'a-coupons' );
            echo '<div class="grd-grid-2"><label class="grd-field"><span>کد تخفیف</span><input type="text" name="code" dir="ltr" placeholder="NOWRUZ40" required /></label>';
            echo '<label class="grd-field"><span>نوع</span><select name="type"><option value="percent">درصدی</option><option value="fixed_cart">مبلغ ثابت سبد</option></select></label>';
            echo '<label class="grd-field"><span>مقدار</span><input type="number" name="amount" min="1" step="1" required /></label>';
            echo '<label class="grd-field"><span>اعتبار (روز)</span><input type="number" name="days" min="1" value="30" /></label>';
            echo '<label class="grd-field"><span>حداکثر استفاده</span><input type="number" name="limit" min="0" value="0" /></label>';
            echo '<label class="grd-field"><span>حداقل مبلغ سبد</span><input type="number" name="min" min="0" value="0" step="1000" /></label></div>';
            echo '<label class="grd-field"><span>توضیح</span><input type="text" name="description" placeholder="تخفیف ویژه مشتریان" /></label>';
            echo '<label class="grd-field"><span>اختصاص به کاربر (شناسه، اختیاری)</span><input type="number" name="owner" min="0" /></label>';
            echo '<div class="grd-actions"><button class="grd-btn primary" type="submit">ساخت کوپن</button></div></form>';
        }
        echo '</div></section>';

        echo '<aside class="grd-card"><header class="grd-card-head"><h2>کوپن‌های موجود</h2></header>';
        if ( ! Griffin_Login::has_woocommerce() ) {
            $this->dash->empty_state( 'tag', 'ووکامرس غیرفعال', '' );
        } else {
            $coupons = Griffin_Login_Store::coupons( 25 );
            if ( empty( $coupons ) ) {
                $this->dash->empty_state( 'tag', 'کوپنی نیست', 'اولین کد تخفیف را بسازید.' );
            } else {
                $rows = array();
                foreach ( $coupons as $coupon ) {
                    $rows[] = array(
                        '<code dir="ltr">' . esc_html( $coupon->get_code() ) . '</code>',
                        esc_html( 'percent' === $coupon->get_discount_type() ? $coupon->get_amount() . '٪' : $this->dash->money( $coupon->get_amount() ) ),
                        esc_html( number_format_i18n( (int) $coupon->get_usage_count() ) . ' استفاده' ),
                    );
                }
                $this->dash->table( array( 'کد', 'مقدار', 'استفاده' ), $rows );
            }
        }
        echo '</aside></div>';
    }

    /** طرح‌ها. */
    private function plans() {
        $plans = Griffin_Login_Store::plans();
        echo '<div class="grd-columns">';
        echo '<section class="grd-card"><header class="grd-card-head"><h2>طرح‌های موجود</h2></header>';
        if ( empty( $plans ) ) {
            $this->dash->empty_state( 'crown', 'طرحی ثبت نشده', 'از فرم کنار، اولین طرح عضویت را بسازید.' );
        } else {
            $rows = array();
            foreach ( $plans as $plan ) {
                $rows[] = array(
                    esc_html( $plan['name'] ),
                    esc_html( $this->dash->money( $plan['price'] ) ),
                    esc_html( number_format_i18n( $plan['days'] ) . ' روز' ),
                    '<form method="post" action="' . esc_url( $this->post_url() ) . '">' . $this->dash->hidden_html( 'plan_delete', 'a-plans', array( 'plan' => $plan['id'] ) ) . '<button class="grd-btn ghost sm" type="submit">حذف</button></form>',
                );
            }
            $this->dash->table( array( 'نام', 'قیمت', 'مدت', '' ), $rows );
        }
        echo '</section>';

        echo '<aside class="grd-card"><header class="grd-card-head"><h2>افزودن طرح</h2></header><div class="grd-card-body">';
        echo '<form class="grd-form" method="post" action="' . esc_url( $this->post_url() ) . '">';
        $this->dash->form_hidden( 'plan_save', 'a-plans' );
        echo '<label class="grd-field"><span>نام طرح</span><input type="text" name="name" required /></label>';
        echo '<div class="grd-grid-2"><label class="grd-field"><span>قیمت (تومان)</span><input type="number" name="price" min="0" step="1000" required /></label>';
        echo '<label class="grd-field"><span>مدت (روز)</span><input type="number" name="days" min="0" value="30" required /></label></div>';
        echo '<label class="grd-field"><span>برچسب</span><input type="text" name="badge" placeholder="پیشنهاد ویژه" /></label>';
        echo '<label class="grd-field"><span>امکانات (هر خط یک مورد)</span><textarea name="features" rows="4"></textarea></label>';
        echo '<div class="grd-actions"><button class="grd-btn primary" type="submit">ذخیره طرح</button></div></form></div></aside></div>';
    }

    /** بازاریابی. */
    private function marketing() {
        $campaigns = Griffin_Login_Store::campaigns();
        $channels  = array( 'email' => 'ایمیل', 'sms' => 'پیامک', 'telegram' => 'تلگرام', 'whatsapp' => 'واتساپ', 'instagram' => 'اینستاگرام' );
        echo '<div class="grd-columns">';
        echo '<section class="grd-card"><header class="grd-card-head"><h2>کمپین‌های بازاریابی</h2><span class="grd-chip">' . esc_html( number_format_i18n( count( $campaigns ) ) . ' کمپین' ) . '</span></header>';
        if ( empty( $campaigns ) ) {
            $this->dash->empty_state( 'megaphone', 'کمپینی ساخته نشده', 'از فرم کنار، اولین کمپین تخفیف را بسازید.' );
        } else {
            $rows = array();
            foreach ( $campaigns as $campaign ) {
                $rows[] = array(
                    '<span class="grd-strong">' . esc_html( $campaign['name'] ) . '</span>',
                    '<code dir="ltr">' . esc_html( $campaign['code'] ) . '</code>',
                    esc_html( isset( $channels[ $campaign['channel'] ] ) ? $channels[ $campaign['channel'] ] : $campaign['channel'] ),
                    esc_html( mysql2date( 'Y/m/d', $campaign['created'] ) ),
                    '<form method="post" action="' . esc_url( $this->post_url() ) . '">' . $this->dash->hidden_html( 'campaign_delete', 'a-marketing', array( 'campaign' => $campaign['id'] ) ) . '<button class="grd-btn ghost sm" type="submit">حذف</button></form>',
                );
            }
            $this->dash->table( array( 'نام', 'کد', 'کانال', 'تاریخ', '' ), $rows );
        }
        echo '</section>';

        echo '<aside class="grd-card"><header class="grd-card-head"><h2>کمپین جدید</h2></header><div class="grd-card-body">';
        echo '<form class="grd-form" method="post" action="' . esc_url( $this->post_url() ) . '">';
        $this->dash->form_hidden( 'campaign_save', 'a-marketing' );
        echo '<label class="grd-field"><span>نام کمپین</span><input type="text" name="name" required /></label>';
        echo '<label class="grd-field"><span>کد تخفیف</span><input type="text" name="code" dir="ltr" placeholder="YALDA30" /></label>';
        echo '<div class="grd-grid-2"><label class="grd-field"><span>کانال</span><select name="channel">';
        foreach ( $channels as $key => $label ) {
            echo '<option value="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</option>';
        }
        echo '</select></label><label class="grd-field"><span>مخاطب</span><select name="audience"><option value="all">همه کاربران</option><option value="customers">مشتریان</option><option value="subscribers">اعضای خبرنامه</option></select></label></div>';
        echo '<label class="grd-field"><span>متن پیام</span><textarea name="message" rows="4" placeholder="کد {{code}} برای شما فعال شد."></textarea></label>';
        echo '<div class="grd-actions"><button class="grd-btn primary" type="submit">ذخیره کمپین</button></div></form>';
        echo '<p class="grd-hint">پس از ذخیره می‌توانید متن آماده را کپی و در کانال دلخواه منتشر کنید.</p>';
        echo '</div></aside></div>';
    }

    /* ---------------------------------------------------------------------
     * کانال‌ها، همکاری و گزارش
     * ------------------------------------------------------------------ */

    /** کانال‌ها. */
    private function channels() {
        $channels = Griffin_Login_Store::channels();
        ?>
        <div class="grd-columns">
            <section class="grd-card">
                <header class="grd-card-head"><h2>اتصال کانال‌ها</h2></header>
                <div class="grd-card-body">
                    <form class="grd-form" method="post" action="<?php echo esc_url( $this->post_url() ); ?>">
                        <?php $this->dash->form_hidden( 'channels_save', 'a-channels' ); ?>
                        <div class="grd-grid-2">
                            <label class="grd-field"><span>توکن ربات تلگرام</span><input type="text" name="telegram_token" dir="ltr" value="<?php echo esc_attr( $channels['telegram_token'] ); ?>" placeholder="123456:ABC-DEF" /></label>
                            <label class="grd-field"><span>شناسه چت تلگرام</span><input type="text" name="telegram_chat" dir="ltr" value="<?php echo esc_attr( $channels['telegram_chat'] ); ?>" placeholder="@channel" /></label>
                            <label class="grd-field"><span>توکن ربات بله</span><input type="text" name="bale_token" dir="ltr" value="<?php echo esc_attr( $channels['bale_token'] ); ?>" /></label>
                            <label class="grd-field"><span>شماره واتساپ</span><input type="text" name="whatsapp" dir="ltr" value="<?php echo esc_attr( $channels['whatsapp'] ); ?>" /></label>
                            <label class="grd-field"><span>اینستاگرام</span><input type="text" name="instagram" dir="ltr" value="<?php echo esc_attr( $channels['instagram'] ); ?>" placeholder="@shop" /></label>
                            <label class="grd-field"><span>ایمیل فرستنده</span><input type="email" name="email_from" dir="ltr" value="<?php echo esc_attr( $channels['email_from'] ); ?>" /></label>
                        </div>
                        <div class="grd-actions"><button class="grd-btn primary" type="submit">ذخیره کانال‌ها</button></div>
                    </form>
                </div>
            </section>

            <aside class="grd-card">
                <header class="grd-card-head"><h2>وضعیت اتصال</h2></header>
                <div class="grd-card-body">
                    <ul class="grd-kv">
                        <?php
                        $status = array(
                            'تلگرام'  => $channels['telegram_token'],
                            'بله'     => $channels['bale_token'],
                            'واتساپ'  => $channels['whatsapp'],
                            'ایمیل'   => $channels['email_from'],
                        );
                        foreach ( $status as $label => $value ) {
                            echo '<li><span>' . esc_html( $label ) . '</span><strong>' . ( $value ? '<span class="grd-badge ok">تنظیم شده</span>' : '<span class="grd-badge muted">تنظیم نشده</span>' ) . '</strong></li>'; // phpcs:ignore
                        }
                        ?>
                    </ul>
                    <hr class="grd-hr" />
                    <form method="post" action="<?php echo esc_url( $this->post_url() ); ?>">
                        <?php $this->dash->form_hidden( 'channel_test', 'a-channels' ); ?>
                        <button class="grd-btn ghost wide" type="submit">آزمایش اتصال تلگرام</button>
                    </form>
                    <p class="grd-hint">آزمایش، متد getMe ربات را صدا می‌زند و صحت توکن را بررسی می‌کند.</p>
                </div>
            </aside>
        </div>
        <?php
    }

    /** درخواست‌های همکاری. */
    private function partners() {
        $rows_db = Griffin_Login_Store::partners( 40 );
        echo '<section class="grd-card"><header class="grd-card-head"><h2>درخواست‌های همکاری</h2><span class="grd-chip">' . esc_html( number_format_i18n( count( $rows_db ) ) ) . '</span></header>';
        if ( empty( $rows_db ) ) {
            $this->dash->empty_state( 'handshake', 'درخواستی ثبت نشده', 'درخواست‌های کاربران در این بخش جمع می‌شوند.' );
            echo '</section>';
            return;
        }
        $rows = array();
        foreach ( $rows_db as $row ) {
            $user   = get_user_by( 'id', (int) $row->user_id );
            $rows[] = array(
                esc_html( $row->brand ),
                esc_html( $row->field ),
                '<span class="grd-meta" dir="ltr">' . esc_html( $row->phone ) . '</span>',
                esc_html( $user ? $user->display_name : '—' ),
                $this->dash->status_badge( $row->status ),
                '<div class="grd-row-actions">'
                . '<form method="post" action="' . esc_url( $this->post_url() ) . '">' . $this->dash->hidden_html( 'partner_decide', 'a-partners', array( 'row' => $row->id, 'decide' => 'approved' ) ) . '<button class="grd-btn sm primary" type="submit">تأیید</button></form>'
                . '<form method="post" action="' . esc_url( $this->post_url() ) . '">' . $this->dash->hidden_html( 'partner_decide', 'a-partners', array( 'row' => $row->id, 'decide' => 'rejected' ) ) . '<button class="grd-btn sm danger" type="submit">رد</button></form>'
                . '</div>',
            );
        }
        $this->dash->table( array( 'برند', 'حوزه', 'تماس', 'کاربر', 'وضعیت', '' ), $rows );
        echo '</section>';
    }

    /** گزارش‌ها. */
    private function reports() {
        $stats  = Griffin_Login_Store::stats( 0 );
        $events = get_option( 'griffin_login_events', array() );
        ?>
        <div class="grd-stats">
            <?php
            $this->dash->stat( 'کاربران', number_format_i18n( $stats['users'] ), 'کل اعضای سایت', 'users' );
            $this->dash->stat( 'سفارش‌ها', number_format_i18n( $stats['orders'] ), 'کل سفارش‌ها', 'bag' );
            $this->dash->stat( 'مجموع فروش', $stats['spent'] < 0 ? '—' : $this->dash->money( $stats['spent'] ), 'بر مبنای سفارش‌ها', 'chart' );
            $this->dash->stat( 'کیف پول کاربران', $this->dash->money( $stats['wallet'] ), 'موجودی کل', 'wallet' );
            ?>
        </div>
        <section class="grd-card">
            <header class="grd-card-head"><h2>آخرین رخدادها</h2><a class="grd-link" href="<?php echo esc_url( admin_url( 'admin.php?page=griffin-login-security' ) ); ?>">گزارش کامل</a></header>
            <?php
            if ( empty( $events ) || ! is_array( $events ) ) {
                $this->dash->empty_state( 'chart', 'رخدادی ثبت نشده', 'ورودها، ثبت‌نام‌ها و خطاها اینجا ثبت می‌شوند.' );
            } else {
                $rows = array();
                foreach ( array_slice( $events, 0, 20 ) as $event ) {
                    $rows[] = array(
                        esc_html( isset( $event['time'] ) ? $event['time'] : '' ),
                        esc_html( isset( $event['event'] ) ? $event['event'] : '' ),
                        esc_html( isset( $event['detail'] ) ? $event['detail'] : '' ),
                    );
                }
                $this->dash->table( array( 'زمان', 'رخداد', 'شرح' ), $rows );
            }
            ?>
        </section>
        <?php
    }
}