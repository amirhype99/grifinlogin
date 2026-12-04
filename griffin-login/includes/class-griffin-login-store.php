<?php
/**
 * لایه داده داشبورد: تیکت، کیف پول، طرح‌ها، همکاری، علاقه‌مندی‌ها و کمپین‌ها.
 *
 * @package GriffinLogin
 */

defined( 'ABSPATH' ) || exit;

class Griffin_Login_Store {

    /**
     * نام کامل جدول.
     *
     * @param string $name نام کوتاه.
     * @return string
     */
    public static function table( $name ) {
        global $wpdb;
        return $wpdb->prefix . 'griffin_' . $name;
    }

    /**
     * ساخت یا ارتقای جدول‌ها.
     *
     * @return void
     */
    public static function install() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset = $wpdb->get_charset_collate();
        $tickets = self::table( 'tickets' );
        $messages = self::table( 'ticket_messages' );
        $wallet  = self::table( 'wallet' );
        $partner = self::table( 'partners' );
        $subs    = self::table( 'subscriptions' );

        $sql = array();

        $sql[] = "CREATE TABLE {$tickets} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  subject varchar(191) NOT NULL DEFAULT '',
  department varchar(32) NOT NULL DEFAULT 'general',
  priority varchar(16) NOT NULL DEFAULT 'normal',
  status varchar(16) NOT NULL DEFAULT 'open',
  created datetime NULL DEFAULT NULL,
  updated datetime NULL DEFAULT NULL,
  PRIMARY KEY  (id),
  KEY user_id (user_id),
  KEY status (status)
) {$charset};";

        $sql[] = "CREATE TABLE {$messages} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  ticket_id bigint(20) unsigned NOT NULL DEFAULT 0,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  is_staff tinyint(1) NOT NULL DEFAULT 0,
  body longtext NULL,
  created datetime NULL DEFAULT NULL,
  PRIMARY KEY  (id),
  KEY ticket_id (ticket_id)
) {$charset};";

        $sql[] = "CREATE TABLE {$wallet} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  amount decimal(18,0) NOT NULL DEFAULT 0,
  type varchar(16) NOT NULL DEFAULT 'credit',
  status varchar(16) NOT NULL DEFAULT 'approved',
  reason varchar(191) NOT NULL DEFAULT '',
  ref varchar(64) NOT NULL DEFAULT '',
  created datetime NULL DEFAULT NULL,
  PRIMARY KEY  (id),
  KEY user_id (user_id),
  KEY status (status)
) {$charset};";

        $sql[] = "CREATE TABLE {$partner} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  brand varchar(191) NOT NULL DEFAULT '',
  field varchar(191) NOT NULL DEFAULT '',
  phone varchar(32) NOT NULL DEFAULT '',
  message text NULL,
  status varchar(16) NOT NULL DEFAULT 'pending',
  created datetime NULL DEFAULT NULL,
  PRIMARY KEY  (id),
  KEY user_id (user_id),
  KEY status (status)
) {$charset};";

        $sql[] = "CREATE TABLE {$subs} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  plan varchar(64) NOT NULL DEFAULT 'pro',
  status varchar(16) NOT NULL DEFAULT 'active',
  source varchar(32) NOT NULL DEFAULT 'admin',
  started datetime NULL DEFAULT NULL,
  expires datetime NULL DEFAULT NULL,
  PRIMARY KEY  (id),
  KEY user_id (user_id),
  KEY status (status)
) {$charset};";

        foreach ( $sql as $statement ) {
            dbDelta( $statement );
        }
    }

    /* ---------------------------------------------------------------------
     * تیکت‌ها
     * ------------------------------------------------------------------ */

    /**
     * ایجاد تیکت.
     *
     * @param int    $user_id    کاربر.
     * @param string $subject    موضوع.
     * @param string $department دپارتمان.
     * @param string $priority   اولویت.
     * @param string $body       متن.
     * @return int
     */
    public static function ticket_create( $user_id, $subject, $department, $priority, $body ) {
        global $wpdb;
        $now = current_time( 'mysql' );
        $wpdb->insert(
            self::table( 'tickets' ),
            array(
                'user_id'    => (int) $user_id,
                'subject'    => sanitize_text_field( $subject ),
                'department' => sanitize_key( $department ),
                'priority'   => sanitize_key( $priority ),
                'status'     => 'open',
                'created'    => $now,
                'updated'    => $now,
            ),
            array( '%d', '%s', '%s', '%s', '%s', '%s', '%s' )
        );
        $id = (int) $wpdb->insert_id;
        if ( $id && '' !== trim( (string) $body ) ) {
            self::ticket_reply( $id, $user_id, $body, false );
        }
        self::clear_stats_cache( $user_id );
        return $id;
    }

    /**
     * پاک‌کردن کش آمار داشبورد.
     *
     * @param int $user_id شناسه کاربر (صفر برای آمار کل سایت).
     * @return void
     */
    public static function clear_stats_cache( $user_id = 0 ) {
        delete_transient( 'griffin_stats_' . ( $user_id ? absint( $user_id ) : 'site' ) );
    }

    /**
     * فهرست تیکت‌ها.
     *
     * @param array $args شرط‌ها.
     * @return array
     */
    public static function tickets( $args = array() ) {
        global $wpdb;
        $args = wp_parse_args(
            $args,
            array(
                'user_id' => 0,
                'status'  => '',
                'search'  => '',
                'limit'   => 20,
                'offset'  => 0,
            )
        );
        $where  = array( '1=1' );
        $params = array();
        if ( $args['user_id'] ) {
            $where[]  = 'user_id = %d';
            $params[] = (int) $args['user_id'];
        }
        if ( $args['status'] ) {
            $where[]  = 'status = %s';
            $params[] = $args['status'];
        }
        if ( $args['search'] ) {
            $where[]  = 'subject LIKE %s';
            $params[] = '%' . $wpdb->esc_like( $args['search'] ) . '%';
        }
        $sql = 'SELECT * FROM ' . self::table( 'tickets' ) . ' WHERE ' . implode( ' AND ', $where ) . ' ORDER BY updated DESC LIMIT %d OFFSET %d';
        $params[] = (int) $args['limit'];
        $params[] = (int) $args['offset'];
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        return $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
    }

    /**
     * شمارش تیکت‌ها.
     *
     * @param array $args شرط‌ها.
     * @return int
     */
    public static function tickets_count( $args = array() ) {
        global $wpdb;
        $args = wp_parse_args( $args, array( 'user_id' => 0, 'status' => '' ) );
        if ( $args['user_id'] && $args['status'] ) {
            return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::table( 'tickets' ) . ' WHERE user_id = %d AND status = %s', $args['user_id'], $args['status'] ) );
        }
        if ( $args['user_id'] ) {
            return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::table( 'tickets' ) . ' WHERE user_id = %d', $args['user_id'] ) );
        }
        if ( $args['status'] ) {
            return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::table( 'tickets' ) . ' WHERE status = %s', $args['status'] ) );
        }
        return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::table( 'tickets' ) );
    }

    /**
     * یک تیکت.
     *
     * @param int $id شناسه.
     * @return object|null
     */
    public static function ticket( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'tickets' ) . ' WHERE id = %d', (int) $id ) );
    }

    /**
     * پیام‌های تیکت.
     *
     * @param int $id شناسه تیکت.
     * @return array
     */
    public static function ticket_messages( $id ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'ticket_messages' ) . ' WHERE ticket_id = %d ORDER BY id ASC', (int) $id ) );
    }

    /**
     * پاسخ به تیکت.
     *
     * @param int    $id      تیکت.
     * @param int    $user_id کاربر.
     * @param string $body    متن.
     * @param bool   $staff   پاسخ کارشناس.
     * @return bool
     */
    public static function ticket_reply( $id, $user_id, $body, $staff = false ) {
        global $wpdb;
        $body = wp_kses_post( $body );
        if ( '' === trim( wp_strip_all_tags( $body ) ) ) {
            return false;
        }
        $now = current_time( 'mysql' );
        $wpdb->insert(
            self::table( 'ticket_messages' ),
            array(
                'ticket_id' => (int) $id,
                'user_id'   => (int) $user_id,
                'is_staff'  => $staff ? 1 : 0,
                'body'      => $body,
                'created'   => $now,
            ),
            array( '%d', '%d', '%d', '%s', '%s' )
        );
        $wpdb->update(
            self::table( 'tickets' ),
            array(
                'updated' => $now,
                'status'  => $staff ? 'answered' : 'open',
            ),
            array( 'id' => (int) $id ),
            array( '%s', '%s' ),
            array( '%d' )
        );
        return true;
    }

    /**
     * تغییر وضعیت تیکت.
     *
     * @param int    $id     شناسه.
     * @param string $status وضعیت.
     * @return void
     */
    public static function ticket_set_status( $id, $status ) {
        global $wpdb;
        if ( ! in_array( $status, array( 'open', 'answered', 'pending', 'closed' ), true ) ) {
            return;
        }
        $wpdb->update( self::table( 'tickets' ), array( 'status' => $status, 'updated' => current_time( 'mysql' ) ), array( 'id' => (int) $id ), array( '%s', '%s' ), array( '%d' ) );
    }

    /* ---------------------------------------------------------------------
     * کیف پول
     * ------------------------------------------------------------------ */

    /**
     * موجودی کیف پول.
     *
     * @param int $user_id کاربر.
     * @return int
     */
    public static function wallet_balance( $user_id ) {
        global $wpdb;
        $sum = $wpdb->get_var(
            $wpdb->prepare(
                'SELECT COALESCE(SUM(CASE WHEN type = %s THEN amount ELSE -amount END),0) FROM ' . self::table( 'wallet' ) . ' WHERE user_id = %d AND status = %s',
                'credit',
                (int) $user_id,
                'approved'
            )
        );
        return (int) $sum;
    }

    /**
     * ثبت تراکنش کیف پول.
     *
     * @param int    $user_id کاربر.
     * @param int    $amount  مبلغ.
     * @param string $type    credit|debit.
     * @param string $reason  شرح.
     * @param string $status  approved|pending.
     * @param string $ref     مرجع.
     * @return int
     */
    public static function wallet_add( $user_id, $amount, $type = 'credit', $reason = '', $status = 'approved', $ref = '' ) {
        global $wpdb;
        $type = in_array( $type, array( 'credit', 'debit' ), true ) ? $type : 'credit';
        $wpdb->insert(
            self::table( 'wallet' ),
            array(
                'user_id' => (int) $user_id,
                'amount'  => abs( (int) $amount ),
                'type'    => $type,
                'status'  => in_array( $status, array( 'approved', 'pending', 'rejected' ), true ) ? $status : 'approved',
                'reason'  => sanitize_text_field( $reason ),
                'ref'     => sanitize_text_field( $ref ),
                'created' => current_time( 'mysql' ),
            ),
            array( '%d', '%d', '%s', '%s', '%s', '%s', '%s' )
        );
        self::clear_stats_cache( $user_id );
        return (int) $wpdb->insert_id;
    }

    /**
     * تراکنش‌های یک کاربر.
     *
     * @param int $user_id کاربر.
     * @param int $limit   تعداد.
     * @return array
     */
    public static function wallet_rows( $user_id, $limit = 30 ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'wallet' ) . ' WHERE user_id = %d ORDER BY id DESC LIMIT %d', (int) $user_id, (int) $limit ) );
    }

    /**
     * درخواست‌های در انتظار تأیید.
     *
     * @return array
     */
    public static function wallet_pending() {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'wallet' ) . ' WHERE status = %s ORDER BY id DESC LIMIT 50', 'pending' ) );
    }

    /**
     * تغییر وضعیت تراکنش.
     *
     * @param int    $id     شناسه.
     * @param string $status وضعیت.
     * @return void
     */
    public static function wallet_set_status( $id, $status ) {
        global $wpdb;
        if ( ! in_array( $status, array( 'approved', 'rejected' ), true ) ) {
            return;
        }
        $wpdb->update( self::table( 'wallet' ), array( 'status' => $status ), array( 'id' => (int) $id ), array( '%s' ), array( '%d' ) );
    }

    /**
     * مجموع موجودی همه کاربران.
     *
     * @return int
     */
    public static function wallet_total() {
        global $wpdb;
        $sum = $wpdb->get_var(
            $wpdb->prepare(
                'SELECT COALESCE(SUM(CASE WHEN type = %s THEN amount ELSE -amount END),0) FROM ' . self::table( 'wallet' ) . ' WHERE status = %s',
                'credit',
                'approved'
            )
        );
        return (int) $sum;
    }

    /* ---------------------------------------------------------------------
     * درخواست همکاری
     * ------------------------------------------------------------------ */

    /**
     * ثبت درخواست همکاری.
     *
     * @param int   $user_id کاربر.
     * @param array $data    داده‌ها.
     * @return int
     */
    public static function partner_create( $user_id, $data ) {
        global $wpdb;
        $wpdb->insert(
            self::table( 'partners' ),
            array(
                'user_id' => (int) $user_id,
                'brand'   => sanitize_text_field( isset( $data['brand'] ) ? $data['brand'] : '' ),
                'field'   => sanitize_text_field( isset( $data['field'] ) ? $data['field'] : '' ),
                'phone'   => Griffin_Login_Security::phone( isset( $data['phone'] ) ? $data['phone'] : '' ),
                'message' => sanitize_textarea_field( isset( $data['message'] ) ? $data['message'] : '' ),
                'status'  => 'pending',
                'created' => current_time( 'mysql' ),
            ),
            array( '%d', '%s', '%s', '%s', '%s', '%s', '%s' )
        );
        return (int) $wpdb->insert_id;
    }

    /**
     * فهرست درخواست‌های همکاری.
     *
     * @param int $limit تعداد.
     * @return array
     */
    public static function partners( $limit = 30 ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'partners' ) . ' ORDER BY id DESC LIMIT %d', (int) $limit ) );
    }

    /**
     * تغییر وضعیت درخواست همکاری.
     *
     * @param int    $id     شناسه.
     * @param string $status وضعیت.
     * @return void
     */
    public static function partner_set_status( $id, $status ) {
        global $wpdb;
        if ( ! in_array( $status, array( 'pending', 'approved', 'rejected' ), true ) ) {
            return;
        }
        $wpdb->update( self::table( 'partners' ), array( 'status' => $status ), array( 'id' => (int) $id ), array( '%s' ), array( '%d' ) );
    }

    /* ---------------------------------------------------------------------
     * طرح‌های عضویت
     * ------------------------------------------------------------------ */

    /**
     * فهرست طرح‌ها.
     *
     * @return array
     */
    public static function plans() {
        $plans = get_option( 'griffin_login_plans', array() );
        return is_array( $plans ) ? $plans : array();
    }

    /**
     * یک طرح.
     *
     * @param string $id شناسه.
     * @return array|null
     */
    public static function plan( $id ) {
        foreach ( self::plans() as $plan ) {
            if ( isset( $plan['id'] ) && $plan['id'] === $id ) {
                return $plan;
            }
        }
        return null;
    }

    /**
     * ذخیره طرح.
     *
     * @param array $data داده‌ها.
     * @return string شناسه طرح.
     */
    public static function plan_save( $data ) {
        $plans = self::plans();
        $id    = isset( $data['id'] ) && $data['id'] ? sanitize_key( $data['id'] ) : 'plan_' . wp_rand( 1000, 9999 );
        $plan  = array(
            'id'       => $id,
            'name'     => sanitize_text_field( isset( $data['name'] ) ? $data['name'] : '' ),
            'price'    => max( 0, (int) ( isset( $data['price'] ) ? $data['price'] : 0 ) ),
            'days'     => max( 0, (int) ( isset( $data['days'] ) ? $data['days'] : 0 ) ),
            'badge'    => sanitize_text_field( isset( $data['badge'] ) ? $data['badge'] : '' ),
            'features' => sanitize_textarea_field( isset( $data['features'] ) ? $data['features'] : '' ),
        );
        $found = false;
        foreach ( $plans as $index => $existing ) {
            if ( isset( $existing['id'] ) && $existing['id'] === $id ) {
                $plans[ $index ] = $plan;
                $found           = true;
            }
        }
        if ( ! $found ) {
            $plans[] = $plan;
        }
        update_option( 'griffin_login_plans', $plans, false );
        return $id;
    }

    /**
     * حذف طرح.
     *
     * @param string $id شناسه.
     * @return void
     */
    public static function plan_delete( $id ) {
        $plans = array();
        foreach ( self::plans() as $plan ) {
            if ( ! isset( $plan['id'] ) || $plan['id'] !== $id ) {
                $plans[] = $plan;
            }
        }
        update_option( 'griffin_login_plans', $plans, false );
    }

    /* ---------------------------------------------------------------------
     * علاقه‌مندی‌ها
     * ------------------------------------------------------------------ */

    /**
     * شناسه محصولات علاقه‌مندی.
     *
     * @param int $user_id کاربر.
     * @return array
     */
    public static function wishlist( $user_id ) {
        $items = get_user_meta( $user_id, 'griffin_wishlist', true );
        return is_array( $items ) ? array_values( array_unique( array_map( 'absint', $items ) ) ) : array();
    }

    /**
     * افزودن یا حذف از علاقه‌مندی‌ها.
     *
     * @param int $user_id کاربر.
     * @param int $product محصول.
     * @return bool وضعیت نهایی (true = در فهرست).
     */
    public static function wishlist_toggle( $user_id, $product ) {
        $items   = self::wishlist( $user_id );
        $product = absint( $product );
        $in      = in_array( $product, $items, true );
        if ( $in ) {
            $items = array_values( array_diff( $items, array( $product ) ) );
        } else {
            $items[] = $product;
        }
        update_user_meta( $user_id, 'griffin_wishlist', $items );
        return ! $in;
    }

    /* ---------------------------------------------------------------------
     * اشتراک و کاربر ویژه (Pro)
     * ------------------------------------------------------------------ */

    /**
     * ثبت یا به‌روزرسانی اشتراک کاربر.
     *
     * @param int    $user_id کاربر.
     * @param string $plan    نام طرح.
     * @param string $status  active|expired|cancelled.
     * @param string $expires تاریخ انقضا (mysql) یا خالی = نامحدود.
     * @param string $source  منبع: admin|purchase|wallet.
     * @return int شناسه ردیف.
     */
    public static function sub_set( $user_id, $plan, $status = 'active', $expires = '', $source = 'admin' ) {
        global $wpdb;
        $table   = self::table( 'subscriptions' );
        $user_id = absint( $user_id );
        $plan    = sanitize_key( $plan );
        if ( ! $user_id || ! $plan ) {
            return 0;
        }
        $existing = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE user_id = %d AND plan = %s", $user_id, $plan ) );
        $data     = array(
            'status'  => sanitize_key( $status ),
            'source'  => sanitize_key( $source ),
            'expires' => $expires ? $expires : null,
        );
        if ( $existing ) {
            $wpdb->update( $table, $data, array( 'id' => $existing ), array( '%s', '%s', '%s' ), array( '%d' ) );
            $id = $existing;
        } else {
            $wpdb->insert(
                $table,
                array_merge( $data, array( 'user_id' => $user_id, 'plan' => $plan, 'started' => current_time( 'mysql' ) ) ),
                array( '%s', '%s', '%s', '%d', '%s', '%s' )
            );
            $id = (int) $wpdb->insert_id;
        }
        self::clear_stats_cache( $user_id );
        return $id;
    }

    /**
     * اشتراک فعال کاربر (طرح → تاریخ انقضا).
     *
     * @param int $user_id کاربر.
     * @return array
     */
    public static function sub_active( $user_id ) {
        global $wpdb;
        $table = self::table( 'subscriptions' );
        $rows  = $wpdb->get_results(
            $wpdb->prepare( "SELECT plan, expires, started FROM {$table} WHERE user_id = %d AND status = 'active' ORDER BY id DESC", absint( $user_id ) ),
            ARRAY_A
        );
        $out = array();
        $now = current_time( 'timestamp' );
        foreach ( (array) $rows as $row ) {
            $expires = is_array( $row ) ? ( isset( $row['expires'] ) ? $row['expires'] : '' ) : ( isset( $row->expires ) ? $row->expires : '' );
            if ( ! empty( $expires ) && strtotime( (string) $expires ) < $now ) {
                continue;
            }
            $out[] = is_array( $row ) ? $row : array(
                'plan'    => isset( $row->plan ) ? $row->plan : '',
                'expires' => isset( $row->expires ) ? $row->expires : '',
                'started' => isset( $row->started ) ? $row->started : '',
            );
        }
        return $out;
    }

    /**
     * آیا کاربر ویژه است؟
     *
     * @param int $user_id کاربر.
     * @return bool
     */
    public static function is_pro( $user_id = 0 ) {
        if ( ! $user_id ) {
            $user_id = get_current_user_id();
        }
        if ( ! $user_id || user_can( $user_id, 'manage_options' ) ) {
            return (bool) $user_id;
        }
        $subs = self::sub_active( $user_id );
        if ( empty( $subs ) ) {
            return false;
        }
        $plans = array_map( 'trim', explode( ',', (string) Griffin_Login::instance()->get( 'pro_plans', 'pro,premium,vip' ) ) );
        foreach ( $subs as $sub ) {
            if ( in_array( strtolower( (string) $sub['plan'] ), array_map( 'strtolower', $plans ), true ) ) {
                return true;
            }
        }
        return false;
    }

    /**
     * نام فعال‌ترین طرح کاربر (برای سطح‌بندی اشتراک).
     *
     * @param int $user_id شناسه کاربر؛ ۰ یعنی کاربر جاری.
     * @return string نام طرح یا رشتهٔ خالی.
     */
    public static function user_plan( $user_id = 0 ) {
        if ( ! $user_id ) {
            $user_id = get_current_user_id();
        }
        if ( ! $user_id ) {
            return '';
        }
        if ( user_can( $user_id, 'manage_options' ) ) {
            return 'vip';
        }
        $subs = self::sub_active( $user_id );
        $rank = array( 'pro' => 1, 'premium' => 2, 'vip' => 3 );
        $best = '';
        $best_rank = 0;
        foreach ( (array) $subs as $sub ) {
            $plan = strtolower( trim( (string) $sub['plan'] ) );
            $r    = isset( $rank[ $plan ] ) ? $rank[ $plan ] : 1;
            if ( $r >= $best_rank ) {
                $best_rank = $r;
                $best      = $plan;
            }
        }
        return $best;
    }

    /**
     * آیا کاربر طرح لازم (یا سطح بالاتر) را دارد؟
     *
     * @param string $plan    طرح لازم: pro / premium / vip یا نام دلخواه.
     * @param int    $user_id شناسه کاربر؛ ۰ یعنی کاربر جاری.
     * @return bool
     */
    public static function has_plan( $plan, $user_id = 0 ) {
        $need = strtolower( trim( (string) $plan ) );
        if ( '' === $need ) {
            return self::is_pro( $user_id );
        }
        $have = self::user_plan( $user_id );
        if ( '' === $have ) {
            return false;
        }
        if ( $have === $need ) {
            return true;
        }
        $rank = array( 'pro' => 1, 'premium' => 2, 'vip' => 3 );
        $need_r = isset( $rank[ $need ] ) ? $rank[ $need ] : 1;
        $have_r = isset( $rank[ $have ] ) ? $rank[ $have ] : 1;
        return $have_r >= $need_r;
    }

    /**
     * ??? ????????? ???? ??????.
     *
     * @param int $limit ???.
     * @return array
     */
    public static function sub_rows( $limit = 50 ) {
        global $wpdb;
        $table = self::table( 'subscriptions' );
        return (array) $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id DESC LIMIT " . absint( $limit ) );
    }

    /* ---------------------------------------------------------------------
     * کمپین‌های بازاریابی
     * ------------------------------------------------------------------ */

    /**
     * فهرست کمپین‌ها.
     *
     * @return array
     */
    public static function campaigns() {
        $items = get_option( 'griffin_login_campaigns', array() );
        return is_array( $items ) ? $items : array();
    }

    /**
     * ذخیره کمپین.
     *
     * @param array $data داده‌ها.
     * @return string
     */
    public static function campaign_save( $data ) {
        $items = self::campaigns();
        $id    = 'camp_' . wp_rand( 1000, 9999 );
        $items[] = array(
            'id'       => $id,
            'name'     => sanitize_text_field( isset( $data['name'] ) ? $data['name'] : '' ),
            'code'     => sanitize_text_field( isset( $data['code'] ) ? $data['code'] : '' ),
            'channel'  => sanitize_key( isset( $data['channel'] ) ? $data['channel'] : 'email' ),
            'audience' => sanitize_key( isset( $data['audience'] ) ? $data['audience'] : 'all' ),
            'message'  => sanitize_textarea_field( isset( $data['message'] ) ? $data['message'] : '' ),
            'created'  => current_time( 'mysql' ),
        );
        update_option( 'griffin_login_campaigns', $items, false );
        return $id;
    }

    /**
     * حذف کمپین.
     *
     * @param string $id شناسه.
     * @return void
     */
    public static function campaign_delete( $id ) {
        $items = array();
        foreach ( self::campaigns() as $item ) {
            if ( ! isset( $item['id'] ) || $item['id'] !== $id ) {
                $items[] = $item;
            }
        }
        update_option( 'griffin_login_campaigns', $items, false );
    }

    /* ---------------------------------------------------------------------
     * کانال‌ها
     * ------------------------------------------------------------------ */

    /**
     * تنظیمات کانال‌ها.
     *
     * @return array
     */
    public static function channels() {
        $saved = get_option( 'griffin_login_channels', array() );
        return wp_parse_args(
            is_array( $saved ) ? $saved : array(),
            array(
                'telegram_token' => '',
                'telegram_chat'  => '',
                'bale_token'     => '',
                'whatsapp'       => '',
                'instagram'      => '',
                'email_from'     => '',
            )
        );
    }

    /**
     * ذخیره کانال‌ها.
     *
     * @param array $data داده‌ها.
     * @return void
     */
    public static function channels_save( $data ) {
        $clean = array();
        foreach ( array( 'telegram_token', 'telegram_chat', 'bale_token', 'whatsapp', 'instagram', 'email_from' ) as $key ) {
            $clean[ $key ] = sanitize_text_field( isset( $data[ $key ] ) ? $data[ $key ] : '' );
        }
        update_option( 'griffin_login_channels', $clean, false );
    }

    /* ---------------------------------------------------------------------
     * آمار
     * ------------------------------------------------------------------ */

    /**
     * آمار خلاصه برای داشبورد.
     *
     * @param int $user_id اگر صفر باشد آمار کل سایت.
     * @return array
     */
    public static function stats( $user_id = 0 ) {
        $cache_key = 'griffin_stats_' . ( $user_id ? absint( $user_id ) : 'site' );
        $cached    = get_transient( $cache_key );
        if ( is_array( $cached ) ) {
            return $cached;
        }

        $stats = array(
            'orders'   => 0,
            'spent'    => 0,
            'tickets'  => 0,
            'wallet'   => 0,
            'downloads'=> 0,
            'users'    => 0,
        );
        if ( Griffin_Login::has_woocommerce() ) {
            /* شمارش دقیق با صفحه‌بندی؛ جمع مبلغ فقط تا سقف مشخص محاسبه می‌شود تا روی فروشگاه‌های بزرگ سنگین نشود. */
            $count_args = array( 'limit' => 1, 'paginate' => true );
            if ( $user_id ) {
                $count_args['customer_id'] = $user_id;
            }
            $counted         = wc_get_orders( $count_args );
            /* wc_get_orders با paginate=true شیئی با total_orders برمی‌گرداند (بعضی نسخه‌ها total). */
            $stats['orders'] = ( is_object( $counted ) && isset( $counted->total_orders ) ) ? (int) $counted->total_orders
                : ( is_object( $counted ) && isset( $counted->total ) ? (int) $counted->total : 0 );

            $limit = $user_id ? 500 : 400;
            if ( $stats['orders'] > 0 && $stats['orders'] <= $limit ) {
                $args = array( 'limit' => -1, 'return' => 'ids' );
                if ( $user_id ) {
                    $args['customer_id'] = $user_id;
                }
                $orders = wc_get_orders( $args );
                foreach ( (array) $orders as $order_id ) {
                    $order   = wc_get_order( $order_id );
                    $stats['spent'] += $order ? (int) $order->get_total() : 0;
                }
            } else {
                $stats['spent'] = -1; // بیش از سقف محاسبه؛ در داشبورد به‌صورت «—» نمایش داده می‌شود.
            }
        }
        $stats['tickets'] = self::tickets_count( $user_id ? array( 'user_id' => $user_id ) : array() );
        $stats['wallet']  = $user_id ? self::wallet_balance( $user_id ) : self::wallet_total();
        if ( $user_id && Griffin_Login::has_woocommerce() && function_exists( 'wc_get_customer_available_downloads' ) ) {
            $stats['downloads'] = count( (array) wc_get_customer_available_downloads( $user_id ) );
        }
        if ( ! $user_id ) {
            $count          = count_users();
            $stats['users'] = isset( $count['total_users'] ) ? (int) $count['total_users'] : 0;
        }
        set_transient( $cache_key, $stats, 5 * MINUTE_IN_SECONDS );
        return $stats;
    }

    /**
     * کوپن‌های ووکامرس به‌صورت آرایه‌ای از WC_Coupon.
     *
     * تابع wc_get_coupons() در ووکامرس وجود ندارد؛ این متد جایگزین امن آن است و
     * در صورت نبودن ووکامرس آرایه خالی برمی‌گرداند.
     *
     * @param int $limit تعداد.
     * @return array
     */
    public static function coupons( $limit = 25 ) {
        if ( ! Griffin_Login::has_woocommerce() || ! class_exists( 'WC_Coupon' ) ) {
            return array();
        }
        $ids = get_posts(
            array(
                'post_type'              => 'shop_coupon',
                'post_status'            => 'publish',
                'posts_per_page'         => max( 1, (int) $limit ),
                'orderby'                => 'date',
                'order'                  => 'DESC',
                'fields'                 => 'ids',
                'no_found_rows'          => true,
                'update_post_meta_cache' => false,
                'update_post_term_cache' => false,
            )
        );
        $coupons = array();
        foreach ( (array) $ids as $id ) {
            $coupon = new WC_Coupon( $id );
            if ( $coupon->get_id() ) {
                $coupons[] = $coupon;
            }
        }
        return $coupons;
    }

    /**
     * تعداد کوپن‌های یک کاربر.
     *
     * @param int $user_id کاربر.
     * @return int
     */
    public static function coupons_owned( $user_id ) {
        $count = 0;
        foreach ( self::coupons( 100 ) as $coupon ) {
            if ( (int) $coupon->get_meta( '_griffin_owner' ) === (int) $user_id ) {
                $count++;
            }
        }
        return $count;
    }
}