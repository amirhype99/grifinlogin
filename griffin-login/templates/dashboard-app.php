<?php
/**
 * بدنه داشبورد (بدون html/head) — مشترک بین حالت مستقل و حالت داخل قالب سایت.
 *
 * @package GriffinLogin
 * @var array $griffin_dash
 */

defined( 'ABSPATH' ) || exit;

$d      = $griffin_dash;
$dash   = $d['dash'];
$style  = in_array( $d['style'], array( 'aurora', 'midnight', 'light' ), true ) ? $d['style'] : 'aurora';
$user   = $d['user'];
$wallet = $d['wallet'];
$embed  = isset( $d['layout'] ) && 'theme' === $d['layout'];
?>
<div class="grd-app<?php echo $embed ? ' grd-embedded' : ''; ?>" data-gl-layout="<?php echo $embed ? 'theme' : 'standalone'; ?>">
    <aside class="grd-side" id="grd-side" aria-label="منوی داشبورد">
        <div class="grd-side-head">
            <div class="grd-brand">
                <span class="grd-logo"><?php echo esc_html( Griffin_Login::first_char( $d['site'] ) ); ?></span>
                <div>
                    <strong><?php echo esc_html( $d['site'] ); ?></strong>
                    <small><?php echo $d['is_admin'] ? 'پنل مدیریت' : 'پنل کاربری'; ?></small>
                </div>
            </div>
            <button type="button" class="grd-side-close" id="grd-side-close" aria-label="بستن منو">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>

        <nav class="grd-nav">
            <?php foreach ( $d['nav'] as $group ) : ?>
                <span class="grd-nav-label"><?php echo esc_html( $group['label'] ); ?></span>
                <?php foreach ( $group['items'] as $item ) : ?>
                    <a class="grd-nav-item<?php echo $d['view'] === $item['key'] ? ' is-active' : ''; ?>"
                       href="<?php echo esc_url( add_query_arg( 'view', $item['key'], $d['base'] ) ); ?>">
                        <span class="grd-nav-ico"><?php echo $dash->ico_html( $item['icon'] ); // phpcs:ignore ?></span>
                        <span><?php echo esc_html( $item['label'] ); ?></span>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>

        <div class="grd-side-foot">
            <img src="<?php echo esc_url( $d['avatar'] ); ?>" alt="" />
            <div class="grd-side-user">
                <strong><?php echo esc_html( $user->display_name ); ?></strong>
                <span><?php echo esc_html( $d['dash']->role_label( $user ) ); ?></span>
            </div>
            <a class="grd-side-logout" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>" title="خروج" aria-label="خروج از حساب">
                <?php echo $dash->ico_html( 'logout' ); // phpcs:ignore ?>
            </a>
        </div>
    </aside>

    <div class="grd-shell">
        <header class="grd-top">
            <button type="button" class="grd-burger" id="grd-burger" aria-label="باز کردن منو" aria-controls="grd-side" aria-expanded="false">
                <?php echo $dash->ico_html( 'menu' ); // phpcs:ignore ?>
            </button>
            <div class="grd-top-title">
                <h1><?php echo esc_html( $d['title'] ); ?></h1>
                <p><?php echo esc_html( $d['subtitle'] ); ?></p>
            </div>
            <div class="grd-top-actions">
                <a class="grd-wallet-chip" href="<?php echo esc_url( add_query_arg( 'view', 'wallet', $d['base'] ) ); ?>">
                    <?php echo $dash->ico_html( 'wallet' ); // phpcs:ignore ?>
                    <span><?php echo esc_html( number_format_i18n( $wallet ) ); ?></span>
                    <small>تومان</small>
                </a>
                <a class="grd-top-avatar" href="<?php echo esc_url( add_query_arg( 'view', 'profile', $d['base'] ) ); ?>" title="اطلاعات من" aria-label="اطلاعات من">
                    <img src="<?php echo esc_url( $d['avatar'] ); ?>" alt="" />
                </a>
                <?php if ( ! $embed ) : ?>
                <a class="grd-top-site" href="<?php echo esc_url( home_url( '/' ) ); ?>">مشاهده سایت</a>
                <?php else : ?>
                <a class="grd-top-site" href="<?php echo esc_url( home_url( '/' ) ); ?>">بازگشت به سایت</a>
                <?php endif; ?>
            </div>
        </header>

        <main class="grd-content" id="grd-content">
            <?php echo $d['content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </main>
    </div>
</div>

<div class="grd-scrim" id="grd-scrim" hidden></div>

<nav class="grd-bottomnav" aria-label="ناوبری سریع">
    <?php
    $quick = array(
        'overview' => array( 'خانه', 'grid' ),
        'orders'   => array( 'سفارش‌ها', 'bag' ),
        'wallet'   => array( 'کیف پول', 'wallet' ),
        'tickets'  => array( 'تیکت', 'ticket' ),
        'profile'  => array( 'حساب من', 'user' ),
    );
    foreach ( $quick as $key => $item ) :
        if ( ! $dash->allowed( $key ) ) {
            continue;
        }
        ?>
        <a class="grd-bn-item<?php echo $d['view'] === $key ? ' is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'view', $key, $d['base'] ) ); ?>">
            <?php echo $dash->ico_html( $item[1] ); // phpcs:ignore ?>
            <span><?php echo esc_html( $item[0] ); ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<script src="<?php echo esc_url( $d['dash']->core->asset( 'js/dashboard.js' ) . '?ver=' . GRIFFIN_LOGIN_VERSION ); ?>" defer></script>