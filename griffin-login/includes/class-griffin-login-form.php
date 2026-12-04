<?php
/**
 * سازنده فرم ورود/ثبت‌نام و ۱۱ قالب ظاهری.
 *
 * @package GriffinLogin
 */

defined( 'ABSPATH' ) || exit;

class Griffin_Login_Form {

    /**
     * رندر کامل فرم.
     *
     * @param Griffin_Login $core هسته.
     * @param array         $args پارامترها.
     * @return string
     */
    public static function render( $core, $args = array() ) {
        $args = wp_parse_args(
            $args,
            array(
                'style'    => '',
                'mode'     => '',
                'context'  => 'shortcode',
                'preview'  => false,
                'redirect' => '',
                'title'    => '',
            )
        );


        $mode = $args['mode'] ? sanitize_key( $args['mode'] ) : $core->get( 'form_mode', 'both' );
        if ( ! in_array( $mode, array( 'both', 'login', 'register' ), true ) ) {
            $mode = 'both';
        }
        if ( isset( $_GET['mode'] ) ) {
            $requested = sanitize_key( wp_unslash( $_GET['mode'] ) );
            if ( in_array( $requested, array( 'login', 'register' ), true ) ) {
                $mode = $requested;
            }
        }
        if ( ! $core->get( 'enable_registration', 1 ) && 'register' === $mode ) {
            $mode = 'login';
        }

$register_enabled = (bool) $core->get( 'enable_registration', 1 );
        /* سبک ورود و ثبت‌نام: classic = رمز عبور، otp = کد پیامکی، both = هر دو. */
        $login_style  = in_array( (string) $core->get( 'login_style', 'both' ), array( 'classic', 'otp', 'both' ), true ) ? $core->get( 'login_style', 'both' ) : 'both';
        $reg_style    = in_array( (string) $core->get( 'reg_style', 'both' ), array( 'classic', 'otp', 'both' ), true ) ? $core->get( 'reg_style', 'both' ) : 'both';
        $has_password = in_array( $login_style, array( 'classic', 'both' ), true );
        $has_otp      = in_array( $login_style, array( 'otp', 'both' ), true );
        $reg_has_password = $register_enabled && in_array( $reg_style, array( 'classic', 'both' ), true );
        $reg_has_otp      = $register_enabled && in_array( $reg_style, array( 'otp', 'both' ), true );
        $forced_dark      = Griffin_Login::is_dark_design( $core );
        $policy           = $core->get( 'form_theme', 'both' );
        $theme            = $forced_dark ? 'dark' : ( 'dark' === $policy ? 'dark' : ( 'light' === $policy ? 'light' : $core->get( 'default_form_theme', 'light' ) ) );

        $visitor_country = $core->visitor_country();
        $password_min    = max( 6, (int) $core->get( 'password_min', 8 ) );


        $login_view = in_array( $mode, array( 'both', 'login' ), true );
        $reg_view   = $register_enabled && in_array( $mode, array( 'both', 'register' ), true );

$classes = array_merge( array( 'griffin-login-shell', 'gl-ctx-' . sanitize_key( $args['context'] ) ), Griffin_Login::design_classes( $core ) );
        if ( 'both' === $policy && $core->get( 'auto_theme', 1 ) ) {
            $classes[] = 'gl-auto-theme';
        }
        if ( 'both' !== $mode ) {
            $classes[] = 'gl-mode-single';
        }
        if ( $has_otp && ! $has_password ) {
            $classes[] = 'gl-otp-only';
        }

        $show_brand = 'none' !== $core->get( 'brand_mode', 'logo_text' );

        $redirect_to = '';
        if ( ! empty( $args['redirect'] ) ) {
            $redirect_to = esc_url_raw( $args['redirect'] );
        } elseif ( isset( $_GET['redirect_to'] ) && is_string( $_GET['redirect_to'] ) ) {
            $redirect_to = wp_validate_redirect( wp_unslash( $_GET['redirect_to'] ), '' );
        }

        ob_start();
        ?>
<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
     dir="rtl"
     data-gl-root="1"
     data-theme="<?php echo esc_attr( $theme ); ?>"
     data-forced-theme="<?php echo $forced_dark ? '1' : '0'; ?>"
     data-theme-policy="<?php echo esc_attr( 'both' === $policy ? ( $core->get( 'auto_theme', 1 ) ? 'auto' : $core->get( 'default_form_theme', 'light' ) ) : $policy ); ?>"
     data-mode="<?php echo esc_attr( $mode ); ?>"
     data-register="<?php echo $reg_view ? '1' : '0'; ?>"
     data-preview="<?php echo $args['preview'] ? '1' : '0'; ?>"
     style="<?php echo esc_attr( Griffin_Login::design_css_vars( $core, $mode ) ); ?>">

    <div class="gl-frame">
        <?php
        /* لایهٔ تصویر پس‌زمینه — اختیاری، از تنظیمات فرم. */
        $bg_img = (string) $core->get( 'form_bg_image', '' );
        if ( $bg_img ) :
            ?>
            <span class="gl-bgimg" aria-hidden="true" style="background-image:url('<?php echo esc_url( $bg_img ); ?>');background-size:<?php echo esc_attr( $core->get( 'form_bg_size', 'cover' ) ); ?>;background-position:<?php echo esc_attr( $core->get( 'form_bg_position', 'center center' ) ); ?>;background-repeat:<?php echo esc_attr( $core->get( 'form_bg_repeat', 'no-repeat' ) ); ?>;<?php echo $core->get( 'form_bg_fixed', 0 ) ? 'background-attachment:fixed;' : ''; ?>"></span>
        <?php endif; ?>
        <?php if ( $core->get( 'form_show_aside', 0 ) ) : ?>
        <aside class="gl-aside">
            <div class="gl-aside-inner">
                <div class="gl-aside-brand">
                    <?php echo self::brand( $core, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </div>
                <h2 class="gl-aside-title"><?php echo esc_html( $core->get( 'aside_title', '' ) ); ?></h2>
                <p class="gl-aside-text"><?php echo esc_html( $core->get( 'aside_text', '' ) ); ?></p>
                <ul class="gl-benefits">
                    <li><?php echo self::icon( 'check' ); // phpcs:ignore ?>دسترسی به سفارش‌ها و دانلودها</li>
                    <li><?php echo self::icon( 'check' ); // phpcs:ignore ?>پشتیبانی اختصاصی و تیکت</li>
                    <li><?php echo self::icon( 'check' ); // phpcs:ignore ?>کیف پول و تخفیف‌های ویژه</li>
                </ul>
                <?php if ( $core->get( 'aside_image', '' ) ) : ?>
                    <img class="gl-aside-img" src="<?php echo esc_url( $core->get( 'aside_image', '' ) ); ?>" alt="" loading="lazy" />
                <?php endif; ?>
            </div>
        </aside>
        <?php endif; ?>

        <div class="griffin-login-card gl-card">
            <header class="gl-head">
                <?php if ( $show_brand ) : ?>
                    <div class="gl-brand-wrap"><?php echo self::brand( $core, false ); // phpcs:ignore ?></div>
                <?php endif; ?>
                <h1 class="gl-title"
                    data-log-title="<?php echo esc_attr( $core->get( 'form_title', 'ورود به حساب کاربری' ) ); ?>"
                    data-reg-title="<?php echo esc_attr( $core->get( 'form_register_title', 'ایجاد حساب کاربری' ) ); ?>">
                    <?php
                    if ( $args['title'] ) {
                        echo esc_html( $args['title'] );
                    } elseif ( $reg_view && ! $login_view ) {
                        echo esc_html( $core->get( 'form_register_title', 'ایجاد حساب کاربری' ) );
                    } else {
                        echo esc_html( $core->get( 'form_title', 'ورود به حساب کاربری' ) );
                    }
                    ?>
                </h1>
                <p class="gl-sub" data-gl-sub="login"><?php echo esc_html( $core->get( 'form_subtitle', '' ) ); ?></p>
                <p class="gl-sub" data-gl-sub="register" <?php echo $login_view ? 'hidden' : ''; ?>><?php echo esc_html( $core->get( 'form_register_subtitle', '' ) ); ?></p>
            </header>

            <?php if ( $login_view && $reg_view && 'both' === $mode ) : ?>
            <div class="gl-tabs" role="tablist">
                <button type="button" class="gl-tab is-active" role="tab" aria-selected="true" data-gl-view="login">ورود</button>
                <button type="button" class="gl-tab" role="tab" aria-selected="false" data-gl-view="register">ثبت‌نام</button>
                <span class="gl-tab-pill" aria-hidden="true"></span>
            </div>
            <?php endif; ?>

            <div class="gl-body">
                <?php if ( $login_view ) : ?>
                <section class="gl-view" data-view="login" aria-label="ورود">
                    <?php echo self::socials( $core ); // phpcs:ignore ?>
                    <?php if ( self::has_socials( $core ) && ( $has_password || $has_otp ) ) : ?>
                        <div class="gl-or"><span><?php echo esc_html( $core->get( 'form_social_label', 'یا ادامه با' ) ); ?></span></div>
                    <?php endif; ?>

                    <?php if ( $has_password && $has_otp ) : ?>
                    <div class="gl-methods" role="tablist">
                        <button type="button" class="gl-method is-active" data-gl-method="password">رمز عبور</button>
                        <button type="button" class="gl-method" data-gl-method="otp">کد پیامکی</button>
                    </div>
                    <?php endif; ?>

                    <?php if ( $has_password ) : ?>
                    <form class="gl-form" data-gl-form="password" novalidate>
                        <input type="hidden" name="redirect_to" value="<?php echo esc_attr( $redirect_to ); ?>" />
                        <label class="gl-field">
                            <span class="gl-ico"><?php echo self::icon( 'mail' ); // phpcs:ignore ?></span>
                            <span class="gl-field-body">
                                <span class="gl-label"><?php echo esc_html( $core->get( 'form_login_label', 'ایمیل، نام کاربری یا موبایل' ) ); ?></span>
                                <input type="text" name="login" autocomplete="username" required dir="<?php echo $core->get( 'username_rtl', 1 ) ? 'rtl' : 'ltr'; ?>" placeholder="you@example.com" />
                            </span>
                        </label>
                        <label class="gl-field">
                            <span class="gl-ico"><?php echo self::icon( 'lock' ); // phpcs:ignore ?></span>
                            <span class="gl-field-body">
                                <span class="gl-label">رمز عبور</span>
                                <input type="password" name="password" autocomplete="current-password" required placeholder="••••••••" />
                            </span>
                            <button type="button" class="gl-eye" aria-label="نمایش رمز عبور"><?php echo self::icon( 'eye' ); // phpcs:ignore ?></button>
                        </label>
                        <div class="gl-row">
                            <?php if ( $core->get( 'show_remember', 1 ) ) : ?>
                            <label class="gl-check"><input type="checkbox" name="remember" value="1" checked /><span>مرا به خاطر بسپار</span></label>
                            <?php else : ?><span></span><?php endif; ?>
                            <button type="button" class="gl-link" data-gl-view="lost">فراموشی رمز عبور؟</button>
                        </div>
                        <button class="gl-submit" type="submit"><span>ورود به حساب</span><?php echo self::icon( 'arrow' ); // phpcs:ignore ?></button>
                    </form>
                    <?php endif; ?>

                    <?php if ( $has_otp ) : ?>
                    <form class="gl-form gl-form-otp" data-gl-form="otp" <?php echo $has_password ? 'hidden' : ''; ?> novalidate>
                        <input type="hidden" name="redirect_to" value="<?php echo esc_attr( $redirect_to ); ?>" />
<label class="gl-field">
                            <span class="gl-ico"><?php echo self::icon( 'phone' ); // phpcs:ignore ?></span>
                            <span class="gl-field-body">
                                <span class="gl-label">شماره موبایل</span>
                                <?php echo self::phone_input( $core, 'phone', $visitor_country, true ); // phpcs:ignore ?>
                            </span>
                        </label>
                        <div class="gl-field gl-field-btn">
                            <button type="button" class="gl-send">ارسال کد تأیید</button>
                        </div>
                        <label class="gl-field">
                            <span class="gl-ico"><?php echo self::icon( 'shield' ); // phpcs:ignore ?></span>
                            <span class="gl-field-body">
                                <span class="gl-label">کد یک‌بارمصرف</span>
                                <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="8" dir="ltr" required />
                            </span>
                        </label>
                        <button class="gl-submit" type="submit"><span>تأیید و ورود</span><?php echo self::icon( 'arrow' ); // phpcs:ignore ?></button>
                    </form>
                    <?php endif; ?>

<?php if ( $reg_view && 'both' === $mode ) : ?>
                    <p class="gl-alt">حساب کاربری ندارید؟ <button type="button" class="gl-link-strong" data-gl-view="register">ثبت‌نام کنید</button></p>
                    <?php else : ?>
                    <p class="gl-alt">حساب کاربری ندارید؟ <a class="gl-link-strong" href="<?php echo esc_url( $core->register_url() ); ?>">ثبت‌نام کنید</a></p>
                    <?php endif; ?>
                </section>
                <?php endif; ?>

<?php if ( $reg_view ) : ?>
                <section class="gl-view" data-view="register" <?php echo $login_view ? 'hidden' : ''; ?> aria-label="ثبت‌نام">
                    <form class="gl-form" data-gl-form="register" novalidate>
                        <input type="hidden" name="redirect_to" value="<?php echo esc_attr( $redirect_to ); ?>" />
                        <input type="hidden" name="country" value="<?php echo esc_attr( $visitor_country ); ?>" />
                        <?php
                        /* سازندهٔ بصری: ترتیب، برچسب، placeholder و الزام هر فیلد
                           از تنظیمات مدیر خوانده می‌شود — نه از قالب ثابت. */
                        $user_dir = $core->get( 'username_rtl', 1 ) ? 'rtl' : 'ltr';
foreach ( Griffin_Login::builder_fields( $core, 'register' ) as $bf ) :
    if ( 'password' === $bf['key'] || 'password_confirm' === $bf['key'] || 'terms' === $bf['key'] ) {
        continue; // رمز عبور و قوانین جداگانه پایین‌تر رندر می‌شوند.
    }
    echo self::render_field( $core, $bf, $user_dir, $visitor_country ); // phpcs:ignore
endforeach;
                        ?>
                        <?php if ( $reg_has_password ) : ?>
                        <label class="gl-field">
                            <span class="gl-ico"><?php echo self::icon( 'lock' ); // phpcs:ignore ?></span>
                            <span class="gl-field-body">
                                <span class="gl-label">رمز عبور</span>
                                <input type="password" name="password" autocomplete="new-password" required minlength="<?php echo (int) $password_min; ?>"
                                    data-gl-policy="<?php echo $core->get( 'password_policy', 1 ) ? '1' : '0'; ?>"
                                    data-gl-min="<?php echo (int) $password_min; ?>"
                                    data-gl-upper="<?php echo (int) $core->get( 'password_upper', 1 ); ?>"
                                    data-gl-number="<?php echo (int) $core->get( 'password_number', 1 ); ?>"
                                    data-gl-symbol="<?php echo (int) $core->get( 'password_symbol', 0 ); ?>" />
                            </span>
                            <button type="button" class="gl-eye" aria-label="نمایش رمز عبور"><?php echo self::icon( 'eye' ); // phpcs:ignore ?></button>
                        </label>
                        <?php if ( $core->get( 'password_strength', 1 ) ) : ?>
                        <div class="gl-strength" data-gl-strength="1" hidden>
                            <div class="gl-strength-bars" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></div>
                            <span class="gl-strength-label">قدرت رمز: —</span>
                        </div>
                        <?php endif; ?>
                        <?php else : ?>
                        <p class="gl-hint">ثبت‌نام با شماره موبایل و کد پیامکی انجام می‌شود؛ رمز عبور لازم نیست.</p>
                        <input type="hidden" name="otp_register" value="1" />
                        <?php endif; ?>
                        <?php if ( $reg_has_password ) : ?>
                        <label class="gl-field">
                            <span class="gl-ico"><?php echo self::icon( 'lock' ); // phpcs:ignore ?></span>
                            <span class="gl-field-body">
                                <span class="gl-label">تکرار رمز</span>
                                <input type="password" name="password2" autocomplete="new-password" required />
                            </span>
                        </label>
                        <?php endif; ?>
                        <?php if ( $core->get( 'show_terms', 1 ) ) : ?>
                        <label class="gl-check gl-check-wide">
                            <input type="checkbox" name="terms" value="1" required />
                            <span>
                                <?php
                                $terms_text = $core->get( 'terms_text', 'قوانین و مقررات سایت را می‌پذیرم' );
                                $terms_url  = $core->get( 'terms_url', '' );
                                if ( $terms_url ) {
                                    echo '<a href="' . esc_url( $terms_url ) . '" target="_blank" rel="noopener">' . esc_html( $terms_text ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                } else {
                                    echo esc_html( $terms_text );
                                }
                                ?>
                            </span>
                        </label>
                        <?php endif; ?>
                        <button class="gl-submit" type="submit"><span>ایجاد حساب کاربری</span><?php echo self::icon( 'arrow' ); // phpcs:ignore ?></button>
                    </form>
                    <?php if ( $login_view && 'both' === $mode ) : ?>
                    <p class="gl-alt">حساب دارید؟ <button type="button" class="gl-link-strong" data-gl-view="login">وارد شوید</button></p>
                    <?php else : ?>
                    <p class="gl-alt"><a class="gl-link-strong" href="<?php echo esc_url( $core->login_url() ); ?>">بازگشت به ورود</a></p>
                    <?php endif; ?>
                </section>
                <?php endif; ?>

                <?php if ( $login_view && $has_password ) : ?>
                <section class="gl-view" data-view="lost" hidden aria-label="بازیابی رمز">
<h2 class="gl-view-title">بازیابی رمز عبور</h2>
                    <p class="gl-view-text">ایمیل یا نام کاربری خود را وارد کنید؛ لینک بازیابی ارسال می‌شود.</p>
                    <form class="gl-form" data-gl-form="lost" novalidate>
                        <label class="gl-field">
                            <span class="gl-ico"><?php echo self::icon( 'mail' ); // phpcs:ignore ?></span>
                            <span class="gl-field-body">
                                <span class="gl-label">ایمیل یا نام کاربری</span>
                                <input type="text" name="account" autocomplete="username" required />
                            </span>
                        </label>
                        <button class="gl-submit" type="submit"><span>ارسال لینک بازیابی</span></button>
                    </form>
                    <?php if ( $core->get( 'reset_via_otp', 1 ) && $has_otp ) : ?>
                    <p class="gl-alt">رمز را فراموش کرده‌اید و به ایمیل دسترسی ندارید؟ <button type="button" class="gl-link-strong" data-gl-view="login" data-gl-method="otp">ورود با کد پیامکی</button></p>
                    <?php endif; ?>
                    <p class="gl-alt"><button type="button" class="gl-link-strong" data-gl-view="login">بازگشت به ورود</button></p>
                </section>
                <?php endif; ?>
            </div>

            <p class="gl-status" role="status" aria-live="polite"></p>

            <?php
            $footer = $core->get( 'footer_text', '' );
            if ( ! $footer ) {
                $footer = '© ' . date_i18n( 'Y' ) . ' ' . get_bloginfo( 'name' );
            }
            ?>
            <footer class="gl-foot"><?php echo wp_kses_post( $footer ); ?></footer>
        </div>
    </div>
</div>
        <?php
        return trim( ob_get_clean() );
    }

    /**
     * آیا ارائه‌دهنده اجتماعی فعالی وجود دارد؟
     *
     * @param Griffin_Login $core هسته.
     * @return bool
     */
    public static function has_socials( $core ) {
        return ! empty( self::social_list( $core ) );
    }

    /**
     * فهرست ارائه‌دهندگان آماده.
     *
     * @param Griffin_Login $core هسته.
     * @return array
     */
    public static function social_list( $core ) {
$labels = array(
            'google'    => 'Google',
            'apple'     => 'Apple',
            'github'    => 'GitHub',
            'microsoft' => 'Microsoft',
            'facebook'  => 'Meta (Facebook)',
            'twitter'   => 'X',
            'linkedin'  => 'LinkedIn',
            'yahoo'     => 'Yahoo',
            'discord'   => 'Discord',
            'reddit'    => 'Reddit',
            'twitch'    => 'Twitch',
            'wordpress' => 'WordPress',
        );
        $ready = array();
        foreach ( $labels as $key => $label ) {
            if ( ! $core->get( 'enable_' . $key ) ) {
                continue;
            }
            if ( ! $core->get( $key . '_client_id' ) ) {
                continue;
            }
            if ( 'apple' === $key ) {
                $secret = $core->get( 'apple_private_key' ) || $core->get( 'apple_client_secret' );
                if ( ! $secret ) {
                    continue;
                }
            } elseif ( ! $core->get( $key . '_client_secret' ) ) {
                continue;
            }
            $ready[ $key ] = $label;
        }
        return $ready;
    }

    /**
     * دکمه‌های ورود اجتماعی.
     *
     * @param Griffin_Login $core هسته.
     * @return string
     */
    public static function socials( $core ) {
        $list = self::social_list( $core );
        if ( empty( $list ) ) {
            return '';
        }
$redirect = '';
        if ( isset( $_GET['redirect_to'] ) && is_string( $_GET['redirect_to'] ) ) {
            $redirect = wp_validate_redirect( wp_unslash( $_GET['redirect_to'] ), '' );
        }
$out = '<div class="gl-socials gl-count-' . count( $list ) . '">';
        foreach ( $list as $key => $label ) {
            $url = add_query_arg(
                array(
                    'griffin_oauth' => $key,
                    'redirect_to'   => rawurlencode( $redirect ),
                ),
                home_url( '/' )
            );
            $icon = self::icon( $key );
            if ( ! $icon ) {
                $icon = '<span class="gl-si-letter">' . esc_html( mb_substr( $label, 0, 1 ) ) . '</span>';
            }
            $out .= '<a class="gl-social gl-' . esc_attr( $key ) . '" href="' . esc_url( $url ) . '" rel="nofollow" aria-label="ورود با ' . esc_attr( $label ) . '">';
            $out .= '<span class="gl-si">' . $icon . '</span>';
            $out .= '<span class="gl-social-text">' . esc_html( $label ) . '</span>';
            $out .= '</a>';
        }
        $out .= '</div>';
        return $out;
    }

    /**
     * لوگو و نام سایت.
     *
     * @param Griffin_Login $core     هسته.
     * @param bool          $in_aside داخل پنل کنار.
     * @return string
     */
    public static function brand( $core, $in_aside = false ) {
        $mode = $core->get( 'brand_mode', 'logo_text' );
        if ( 'none' === $mode ) {
            return '';
        }
        $logo = '';
        if ( 'text_only' !== $mode ) {
            if ( function_exists( 'get_custom_logo' ) && get_custom_logo() ) {
                $logo = get_custom_logo();
            } elseif ( get_site_icon_url() ) {
                $logo = '<img class="gl-site-logo" src="' . esc_url( get_site_icon_url( 180 ) ) . '" alt="" />';
            } else {
                $logo = '<span class="gl-mark">' . esc_html( Griffin_Login::first_char( get_bloginfo( 'name' ) ) ) . '</span>';
            }
        }
        $text = '';
        if ( 'logo_only' !== $mode ) {
            $text = '<span class="gl-brand-text"><strong>' . esc_html( get_bloginfo( 'name' ) ) . '</strong>';
            if ( ! $in_aside ) {
                $text .= '<small>' . esc_html( get_bloginfo( 'description' ) ) . '</small>';
            }
            $text .= '</span>';
        }
        return '<div class="gl-brand gl-brand-' . esc_attr( $mode ) . '">' . $logo . $text . '</div>';
    }

    /**
     * آیکون SVG.
     *
     * @param string $name نام.
     * @return string
     */
    public static function icon( $name ) {
        $icons = array(
            'google'    => '<svg viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9 3.6l6.7-6.7C35.6 2.5 30.2 0 24 0 14.6 0 6.4 5.4 2.5 13.2l7.8 6.1C12.2 13 17.6 9.5 24 9.5z"/><path fill="#4285F4" d="M46.1 24.5c0-1.6-.1-2.8-.4-4.1H24v8.2h12.5c-.3 2.1-1.6 5.2-4.6 7.3l7.5 5.8c4.4-4.1 6.7-10.1 6.7-17.2z"/><path fill="#FBBC05" d="M10.3 28.7A14.6 14.6 0 0 1 9.5 24c0-1.6.3-3.2.8-4.7l-7.8-6.1A24 24 0 0 0 0 24c0 3.9.9 7.5 2.5 10.8l7.8-6.1z"/><path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.5-5.8c-2 1.4-4.7 2.4-8.4 2.4-6.4 0-11.8-3.5-13.7-8.8l-7.8 6.1C6.4 42.6 14.6 48 24 48z"/></svg>',
            'apple'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M16.4 12.9c0-2.4 1.9-3.5 2-3.6-1.1-1.6-2.8-1.8-3.4-1.9-1.5-.1-2.8.8-3.5.8-.7 0-1.8-.8-3-.8-1.6 0-3 .9-3.8 2.3-1.6 2.8-.4 6.9 1.2 9.2.8 1.1 1.7 2.3 2.9 2.3 1.2 0 1.6-.7 3-.7 1.4 0 1.8.7 3 .7 1.2 0 2-1.1 2.8-2.2.9-1.3 1.3-2.5 1.3-2.6-.1 0-2.5-1-2.5-3.5zM14 5.7c.6-.8 1-1.8.9-2.9-.9.1-2 .6-2.7 1.4-.6.7-1.1 1.8-.9 2.8 1 .1 2-.5 2.7-1.3z"/></svg>',
            'github'    => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 .5A11.5 11.5 0 0 0 .5 12c0 5.1 3.3 9.4 7.9 10.9.6.1.8-.2.8-.6v-2c-3.2.7-3.9-1.5-3.9-1.5-.5-1.3-1.3-1.7-1.3-1.7-1-.7.1-.7.1-.7 1.1.1 1.7 1.2 1.7 1.2 1 1.7 2.7 1.2 3.3.9.1-.7.4-1.2.7-1.5-2.6-.3-5.3-1.3-5.3-5.8 0-1.3.5-2.3 1.2-3.2-.1-.3-.5-1.5.1-3.1 0 0 1-.3 3.2 1.2a11 11 0 0 1 5.8 0c2.2-1.5 3.2-1.2 3.2-1.2.6 1.6.2 2.8.1 3.1.8.9 1.2 1.9 1.2 3.2 0 4.5-2.7 5.5-5.3 5.8.4.4.8 1.1.8 2.2v3.3c0 .4.2.7.8.6 4.6-1.5 7.9-5.8 7.9-10.9A11.5 11.5 0 0 0 12 .5z"/></svg>',
            'microsoft' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#F25022" d="M1 1h10v10H1z"/><path fill="#7FBA00" d="M13 1h10v10H13z"/><path fill="#00A4EF" d="M1 13h10v10H1z"/><path fill="#FFB900" d="M13 13h10v10H13z"/></svg>',
            'mail'      => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="4.5" width="19" height="15" rx="3"/><path d="m3.5 6.5 8.5 6 8.5-6"/></svg>',
            'lock'      => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10.5" width="16" height="10" rx="3"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/><circle cx="12" cy="15.5" r="1.2"/></svg>',
            'user'      => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4.5 20.5c1.3-3.6 4-5.5 7.5-5.5s6.2 1.9 7.5 5.5"/></svg>',
            'phone'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6.5" y="2.5" width="11" height="19" rx="3"/><path d="M10.5 18.5h3"/></svg>',
            'shield'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2.8 4.5 6v6c0 4.4 3 7.7 7.5 9.2 4.5-1.5 7.5-4.8 7.5-9.2V6L12 2.8Z"/><path d="m9 12 2.2 2.2L15.5 10"/></svg>',
            'eye'       => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12S6 5.8 12 5.8 21.5 12 21.5 12 18 18.2 12 18.2 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.8"/></svg>',
            'arrow'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m11 6-6 6 6 6"/></svg>',
            'check'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7"/></svg>',
            'sun'       => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4.2"/><path d="M12 2.5v2M12 19.5v2M2.5 12h2M19.5 12h2M5.2 5.2l1.4 1.4M17.4 17.4l1.4 1.4M18.8 5.2l-1.4 1.4M6.6 17.4l-1.4 1.4"/></svg>',
            'moon'      => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.5 14.3A8.5 8.5 0 0 1 9.7 3.5a8.5 8.5 0 1 0 10.8 10.8Z"/></svg>',
            'calendar'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15.5" rx="3"/><path d="M8 3v4M16 3v4M3.5 10.5h17"/></svg>',
            'facebook'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M14 9h3V5.5h-3c-2.5 0-4.5 2-4.5 4.5v2H7V16h2.5v5.5H13V16h3l.5-4H13v-2c0-.6.4-1 1-1z"/></svg>',
            'twitter'   => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M3 3h4.3l4.4 6.2L17.2 3H21l-6.9 8 7.2 10h-4.4l-4.7-6.6L6.6 21H3l7.3-8.5L3 3z"/></svg>',
            'linkedin'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M4.5 3.5a2 2 0 1 1 0 4 2 2 0 0 1 0-4zM3 9h3v12H3zM9 9h2.9v1.7h.1c.4-.8 1.5-1.7 3.1-1.7 3.3 0 3.9 2.2 3.9 5V21h-3v-4.5c0-1.1 0-2.5-1.5-2.5s-1.8 1.2-1.8 2.4V21H9z"/></svg>',
            'yahoo'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M3 4h4.6l4.2 7.6L16 4h5l-6.7 11.2V20h-4v-4.8z"/></svg>',
            'discord'   => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M19 5.5A16 16 0 0 0 15 4l-.3.6a12 12 0 0 1 3.4 1.7 11.6 11.6 0 0 0-9.8 0A12 12 0 0 1 11.7 4.6L11.4 4A16 16 0 0 0 7.4 5.5C4.6 9.6 3.9 13.6 4.2 17.6a16 16 0 0 0 4.9 2.5l.9-1.6a10 10 0 0 1-1.7-.8l.4-.3a11.5 11.5 0 0 0 9.8 0l.4.3a10 10 0 0 1-1.7.8l.9 1.6a16 16 0 0 0 4.9-2.5c.4-4.7-.7-8.7-3-12.1zM9.4 15.1c-1 0-1.8-.9-1.8-2s.8-2 1.8-2 1.8.9 1.8 2-.8 2-1.8 2zm5.2 0c-1 0-1.8-.9-1.8-2s.8-2 1.8-2 1.8.9 1.8 2-.8 2-1.8 2z"/></svg>',
            'reddit'    => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="13" r="7" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="9.2" cy="12.5" r="1.1" fill="currentColor"/><circle cx="14.8" cy="12.5" r="1.1" fill="currentColor"/><path d="M9 15.5c.9.9 1.9 1.3 3 1.3s2.1-.4 3-1.3" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><circle cx="17.6" cy="6.4" r="1.6" fill="currentColor"/><path d="M12 6.2l.8-3 2.6.6" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/></svg>',
            'twitch'    => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M4 3h16v11.5L15.5 19H12l-2.5 2.5H7V19H4V3zm2 2v12h3v2l2-2h3l3-3V5H6zm5 3h2v5h-2V8zm4 0h2v5h-2V8z"/></svg>',
            'wordpress' => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9.2" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M4 12c0 3.2 1.8 5.9 4.5 7.2L5 9.4A8 8 0 0 0 4 12zm8 8c1 0 2-.2 2.9-.5l-.3-1-2.2-6.2-1.4 4.2-.7 2.2A8 8 0 0 0 12 20zm1.1-11.7c.7 0 1.3-.1 1.3-.1.3-.1.3-.6 0-.6 0 0-1.4.1-2.2.1-.8 0-2.2-.1-2.2-.1-.3 0-.4.5 0 .6 0 0 .5.1 1.1.1l1.7 4.6-1.9 5.6-3.2-9.4c.7 0 1.2-.1 1.2-.1.3-.1.3-.6 0-.6 0 0-1.4.1-2.3.1h-.5A8 8 0 0 1 12 4c2.9 0 5.5 1.5 7 3.7h-.3c-.8 0-1.4.7-1.4 1.5 0 .7.4 1.2.8 1.9.3.6.7 1.3.7 2.3 0 .7-.3 1.6-.6 2.7l-.8 2.6-2.3-7.4z"/></svg>',
        );
        return isset( $icons[ $name ] ) ? $icons[ $name ] : '';
    }

/**
     * تبدیل هگز به اجزای RGB.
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
            return '49,85,166';
        }
        return hexdec( substr( $hex, 0, 2 ) ) . ',' . hexdec( substr( $hex, 2, 2 ) ) . ',' . hexdec( substr( $hex, 4, 2 ) );
    }

    /**
     * فیلد شماره موبایل با انتخاب کد کشور.
     *
     * @param Griffin_Login $core     هسته.
     * @param string        $name     نام فیلد.
     * @param string        $country  کشور جاری.
     * @param bool          $required اجباری؟
     * @return string
     */
    /**
     * رندر یک فیلد از روی پیکربندی سازندهٔ بصری.
     *
     * @param Griffin_Login $core    هسته.
     * @param array         $f       تعریف فیلد (از builder_fields).
     * @param string        $dir     جهت فیلد نام کاربری.
     * @param string        $country کد کشور بازدیدکننده.
     * @return string
     */
    public static function render_field( $core, $f, $dir = 'rtl', $country = 'IR' ) {
        $key      = $f['key'];
        $label    = $f['label'];
        $ph       = $f['placeholder'];
        $required = ! empty( $f['required'] );
        $req_attr = $required ? ' required' : '';
        $half     = ( isset( $f['width'] ) && 'half' === $f['width'] ) ? ' gl-field-half' : '';
        $icon     = $f['icon'] ? '<span class="gl-ico">' . self::icon( $f['icon'] ) . '</span>' : '';

        /* نام فیلد ارسالی به سرور. */
        $name = $f['custom'] ? 'gl_custom[' . esc_attr( $key ) . ']' : esc_attr( $key );
        if ( 'postal' === $key ) {
            $name = 'postal_code';
        }

        $input = '';
        switch ( $f['type'] ) {
            case 'textarea':
                $input = '<textarea name="' . $name . '" rows="2" placeholder="' . esc_attr( $ph ) . '"' . $req_attr . '></textarea>';
                break;
            case 'jalali':
                $input = self::jalali_input( $core );
                break;
            case 'tel':
                if ( 'phone' === $key ) {
                    $input = self::phone_input( $core, 'phone', $country, $required );
                } else {
                    $input = '<input type="tel" name="' . $name . '" dir="ltr" placeholder="' . esc_attr( $ph ) . '"' . $req_attr . ' />';
                }
                break;
            case 'checkbox':
                return '<label class="gl-check gl-check-wide"><input type="checkbox" name="' . $name . '" value="1"' . $req_attr . ' /><span>' . esc_html( $label ) . '</span></label>';
            case 'select':
                $opts = '';
                foreach ( array_filter( array_map( 'trim', explode( "\n", (string) ( isset( $f['options'] ) ? $f['options'] : '' ) ) ) ) as $opt ) {
                    $opts .= '<option value="' . esc_attr( $opt ) . '">' . esc_html( $opt ) . '</option>';
                }
                $input = '<select name="' . $name . '"' . $req_attr . '><option value="">' . esc_html( $ph ) . '</option>' . $opts . '</select>';
                break;
            default:
                $type = in_array( $f['type'], array( 'email', 'password', 'number', 'date', 'url' ), true ) ? $f['type'] : 'text';
                $fd   = 'username' === $key ? esc_attr( $dir ) : ( in_array( $type, array( 'email', 'number' ), true ) ? 'ltr' : 'rtl' );
                $extra = '';
                if ( 'national_id' === $key ) {
                    $extra = ' inputmode="numeric" maxlength="10" pattern="[0-9]{10}" dir="ltr"';
                } elseif ( 'postal' === $key ) {
                    $extra = ' inputmode="numeric" maxlength="10" dir="ltr"';
                }
                $auto = array( 'email' => 'email', 'username' => 'username', 'name' => 'name', 'tel' => 'tel' );
                $ac   = isset( $auto[ $key ] ) ? ' autocomplete="' . $auto[ $key ] . '"' : '';
                $input = '<input type="' . $type . '" name="' . $name . '" dir="' . $fd . '" placeholder="' . esc_attr( $ph ) . '"' . $extra . $ac . $req_attr . ' />';
        }

        return '<label class="gl-field' . $half . '">' . $icon . '<span class="gl-field-body">'
            . '<span class="gl-label">' . esc_html( $label ) . ( $required ? '' : ' <em>(' . esc_html__( 'اختیاری', 'griffin-login' ) . ')</em>' ) . '</span>'
            . $input . '</span></label>';
    }
    public static function phone_input( $core, $name = 'phone', $country = 'IR', $required = false ) {
        $countries = Griffin_Login::countries();
        $select    = (bool) $core->get( 'country_select', 0 );
        $dial      = isset( $countries[ $country ][0] ) ? $countries[ $country ][0] : '98';

        $out = '<span class="gl-phone">';
        if ( $select ) {
            $out .= '<select class="gl-cc" name="gl_cc" aria-label="کد کشور">';
            foreach ( $countries as $code => $row ) {
                if ( '' === $row[0] ) {
                    continue;
                }
                $out .= '<option value="' . esc_attr( $row[0] ) . '" data-cc="' . esc_attr( $code ) . '" ' . selected( $code, $country, false ) . '>+' . esc_html( $row[0] ) . ' ' . esc_html( $row[1] ) . '</option>';
            }
            $out .= '</select>';
        } else {
            $out .= '<span class="gl-cc-fixed" aria-hidden="true">+' . esc_html( $dial ) . '</span>';
        }
        $out .= '<input type="tel" name="' . esc_attr( $name ) . '" autocomplete="tel" inputmode="tel" dir="ltr" placeholder="9121234567" ' . ( $required ? 'required' : '' ) . ' />';
        $out .= '</span>';
        return $out;
    }

    /**
     * ورودی تاریخ تولد شمسی (سه انتخاب سال/ماه/روز).
     *
     * @param Griffin_Login $core هسته.
     * @return string
     */
    public static function jalali_input( $core ) {
        $months = array( 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند' );
        $greg = (int) date_i18n( 'Y' );
        // بعضی سایت‌ها سال شمسی برمی‌گردانند؛ در آن حالت تبدیل دوباره لازم نیست.
        $now  = $greg > 1700 ? $greg - 621 : $greg;
        if ( $now < 1300 || $now > 1500 ) {
            $now = 1404;
        }
        $out    = '<span class="gl-date">';
        $out   .= '<select name="gl_bd[d]" aria-label="روز">';
        $out   .= '<option value="">روز</option>';
        for ( $d = 1; $d <= 31; $d++ ) {
            $out .= '<option value="' . $d . '">' . $d . '</option>';
        }
        $out   .= '</select>';
        $out   .= '<select name="gl_bd[m]" aria-label="ماه">';
        $out   .= '<option value="">ماه</option>';
        foreach ( $months as $i => $label ) {
            $out .= '<option value="' . ( $i + 1 ) . '">' . $label . '</option>';
        }
        $out   .= '</select>';
        $out   .= '<select name="gl_bd[y]" aria-label="سال">';
        $out   .= '<option value="">سال</option>';
        for ( $y = $now; $y >= 1300; $y-- ) {
            $out .= '<option value="' . $y . '">' . $y . '</option>';
        }
        $out .= '</select></span>';
        return $out;
    }

    /**
     * فیلدهای سفارشی تعریف‌شده توسط مدیر.
     *
     * قالب هر خط: key|برچسب|نوع|اجباری
     * نوع: text, email, tel, number, textarea, date
     *
     * @param Griffin_Login $core هسته.
     * @return array
     */
    public static function custom_fields( $core ) {
        $raw    = (string) $core->get( 'custom_fields', '' );
        $fields = array();
        if ( '' === trim( $raw ) ) {
            return $fields;
        }
        $allowed = array( 'text', 'email', 'tel', 'number', 'textarea', 'date' );
        foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
            $line = trim( $line );
            if ( '' === $line ) {
                continue;
            }
            $parts    = array_map( 'trim', explode( '|', $line ) );
            $key      = sanitize_key( isset( $parts[0] ) ? $parts[0] : '' );
            $label    = isset( $parts[1] ) ? sanitize_text_field( $parts[1] ) : '';
            $type     = isset( $parts[2] ) && in_array( $parts[2], $allowed, true ) ? $parts[2] : 'text';
            $required = isset( $parts[3] ) && in_array( strtolower( $parts[3] ), array( '1', 'yes', 'بله', 'true' ), true );
            if ( '' === $key || '' === $label ) {
                continue;
            }
            $fields[] = array( 'key' => $key, 'label' => $label, 'type' => $type, 'required' => $required );
        }
        return $fields;
    }

    /**
     * رنگ خوانا روی پس‌زمینه رنگی.
     *
     * @param string $hex پس‌زمینه.
     * @return string
     */
    public static function contrast( $hex ) {
        $hex = ltrim( (string) $hex, '#' );
        if ( 6 !== strlen( $hex ) ) {
            return '#ffffff';
        }
        $r = hexdec( substr( $hex, 0, 2 ) ) / 255;
        $g = hexdec( substr( $hex, 2, 2 ) ) / 255;
        $b = hexdec( substr( $hex, 4, 2 ) ) / 255;
        $l = 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
        return $l > 0.62 ? '#111827' : '#ffffff';
    }
}
