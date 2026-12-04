<?php
/**
 * ورود OAuth: گوگل، اپل، گیت‌هاب و مایکروسافت.
 *
 * @package GriffinLogin
 */

defined( 'ABSPATH' ) || exit;

class Griffin_Login_OAuth {

    /** @var Griffin_Login */
    private $core;

    /** @var array ارائه‌دهندگان پشتیبانی‌شده */
    public static $providers = array( 'google', 'apple', 'github', 'microsoft' );

    /**
     * سازنده.
     *
     * @param Griffin_Login $core هسته.
     */
    public function __construct( $core ) {
        $this->core = $core;
        add_action( 'init', array( $this, 'maybe_start_login' ), 5 );
        add_action( 'init', array( $this, 'maybe_handle_callback' ), 6 );
    }

    /**
     * نشانی بازگشت (Callback URL).
     *
     * @param string $provider ارائه‌دهنده.
     * @return string
     */
    public static function callback_url( $provider ) {
        $provider = sanitize_key( $provider );
        if ( get_option( 'permalink_structure' ) ) {
            return home_url( '/griffin-oauth/' . $provider . '/' );
        }
        return add_query_arg( array( 'griffin_oauth' => $provider ), home_url( '/' ) );
    }

    /**
     * تنظیمات endpoint هر ارائه‌دهنده.
     *
     * @param string $provider ارائه‌دهنده.
     * @return array|false
     */
    private function provider_config( $provider ) {
        $configs = array(
            'google'    => array(
                'authorize' => 'https://accounts.google.com/o/oauth2/v2/auth',
                'token'     => 'https://oauth2.googleapis.com/token',
                'profile'   => 'https://openidconnect.googleapis.com/v1/userinfo',
                'scope'     => 'openid email profile',
                'extra'     => array( 'prompt' => 'select_account', 'access_type' => 'online' ),
            ),
            'apple'     => array(
                'authorize' => 'https://appleid.apple.com/auth/authorize',
                'token'     => 'https://appleid.apple.com/auth/token',
                'profile'   => '',
                'scope'     => 'name email',
                'extra'     => array( 'response_mode' => 'form_post' ),
            ),
            'github'    => array(
                'authorize' => 'https://github.com/login/oauth/authorize',
                'token'     => 'https://github.com/login/oauth/access_token',
                'profile'   => 'https://api.github.com/user',
                'scope'     => 'read:user user:email',
                'extra'     => array(),
            ),
            'microsoft' => array(
                'authorize' => 'https://login.microsoftonline.com/common/oauth2/v2.0/authorize',
                'token'     => 'https://login.microsoftonline.com/common/oauth2/v2.0/token',
                'profile'   => 'https://graph.microsoft.com/v1.0/me',
                'scope'     => 'openid email profile User.Read',
                'extra'     => array(),
            ),
            'facebook'  => array(
                'authorize' => 'https://www.facebook.com/v19.0/dialog/oauth',
                'token'     => 'https://graph.facebook.com/v19.0/oauth/access_token',
                'profile'   => 'https://graph.facebook.com/me?fields=id,name,email',
                'scope'     => 'email public_profile',
                'extra'     => array(),
            ),
            'twitter'   => array(
                'authorize' => 'https://twitter.com/i/oauth2/authorize',
                'token'     => 'https://api.twitter.com/2/oauth2/token',
                'profile'   => 'https://api.twitter.com/2/users/me?user.fields=name,username',
                'scope'     => 'users.read tweet.read',
                'extra'     => array(),
            ),
            'linkedin'  => array(
                'authorize' => 'https://www.linkedin.com/oauth/v2/authorization',
                'token'     => 'https://www.linkedin.com/oauth/v2/accessToken',
                'profile'   => 'https://api.linkedin.com/v2/userinfo',
                'scope'     => 'openid profile email',
                'extra'     => array(),
            ),
            'yahoo'     => array(
                'authorize' => 'https://api.login.yahoo.com/oauth2/request_auth',
                'token'     => 'https://api.login.yahoo.com/oauth2/get_token',
                'profile'   => 'https://api.login.yahoo.com/openid/v1/userinfo',
                'scope'     => 'openid profile email',
                'extra'     => array(),
            ),
            'discord'   => array(
                'authorize' => 'https://discord.com/api/oauth2/authorize',
                'token'     => 'https://discord.com/api/oauth2/token',
                'profile'   => 'https://discord.com/api/users/@me',
                'scope'     => 'identify email',
                'extra'     => array(),
            ),
            'reddit'    => array(
                'authorize' => 'https://www.reddit.com/api/v1/authorize',
                'token'     => 'https://www.reddit.com/api/v1/access_token',
                'profile'   => 'https://oauth.reddit.com/api/v1/me',
                'scope'     => 'identity',
                'extra'     => array(),
            ),
            'twitch'    => array(
                'authorize' => 'https://id.twitch.tv/oauth2/authorize',
                'token'     => 'https://id.twitch.tv/oauth2/token',
                'profile'   => 'https://api.twitch.tv/helix/users',
                'scope'     => 'user:read:email',
                'extra'     => array(),
            ),
            'wordpress' => array(
                'authorize' => 'https://public-api.wordpress.com/oauth2/authorize',
                'token'     => 'https://public-api.wordpress.com/oauth2/token',
                'profile'   => 'https://public-api.wordpress.com/rest/v1.1/me',
                'scope'     => 'auth',
                'extra'     => array(),
            ),
        );
        return isset( $configs[ $provider ] ) ? $configs[ $provider ] : false;
    }

    /**
     * نگاشت پاسخ پروفایل سرویس‌های مختلف به ایمیل/نام/شناسه.
     *
     * @param array $profile پاسخ JSON.
     * @return array email, name, subject
     */
    private function map_profile( $profile ) {
        $node = $profile;
        if ( isset( $profile['data'] ) && is_array( $profile['data'] ) ) {
            $node = isset( $profile['data'][0] ) && is_array( $profile['data'][0] ) ? $profile['data'][0] : $profile['data'];
        }
        $email = '';
        foreach ( array( 'email', 'mail', 'emailAddress', 'preferred_username' ) as $key ) {
            if ( ! empty( $node[ $key ] ) && is_email( $node[ $key ] ) ) {
                $email = $node[ $key ];
                break;
            }
        }
        $subject = '';
        foreach ( array( 'sub', 'id', 'ID', 'user_id', 'account_id' ) as $key ) {
            if ( ! empty( $node[ $key ] ) ) {
                $subject = $node[ $key ];
                break;
            }
        }
        $name = '';
        foreach ( array( 'name', 'display_name', 'displayName', 'username', 'login', 'screen_name' ) as $key ) {
            if ( ! empty( $node[ $key ] ) ) {
                $name = $node[ $key ];
                break;
            }
        }
        return array(
            'email'   => sanitize_email( (string) $email ),
            'name'    => sanitize_text_field( (string) $name ),
            'subject' => sanitize_text_field( (string) $subject ),
        );
    }

    /**
     * آیا ارائه‌دهنده کامل تنظیم شده است؟
     *
     * @param string $provider ارائه‌دهنده.
     * @return bool
     */
    private function is_ready( $provider ) {
        if ( ! $this->core->get( 'enable_' . $provider ) || ! $this->core->get( $provider . '_client_id' ) ) {
            return false;
        }
        if ( 'apple' === $provider ) {
            return (bool) ( $this->core->get( 'apple_private_key' ) || $this->core->get( 'apple_client_secret' ) );
        }
        return (bool) $this->core->get( $provider . '_client_secret' );
    }

    /**
     * شروع جریان ورود.
     *
     * @return void
     */
    public function maybe_start_login() {
        if ( empty( $_GET['griffin_login_oauth'] ) ) {
            return;
        }
        $provider = sanitize_key( wp_unslash( $_GET['griffin_login_oauth'] ) );
        if ( ! in_array( $provider, self::$providers, true ) || ! $this->is_ready( $provider ) ) {
            $this->stop( 'این روش ورود فعال یا کامل تنظیم نشده است.' );
        }
        $config = $this->provider_config( $provider );
        if ( ! $config ) {
            $this->stop( 'ارائه‌دهنده ناشناخته است.' );
        }

        $state  = wp_generate_password( 40, false, false );
        $return = '';
        if ( isset( $_GET['redirect_to'] ) && is_string( $_GET['redirect_to'] ) ) {
            $return = wp_validate_redirect( rawurldecode( wp_unslash( $_GET['redirect_to'] ) ), '' );
        }
        set_transient(
            'griffin_oauth_state_' . $state,
            array(
                'provider' => $provider,
                'created'  => time(),
                'redirect' => $return,
            ),
            10 * MINUTE_IN_SECONDS
        );

        $args = array_merge(
            array(
                'client_id'     => $this->core->get( $provider . '_client_id' ),
                'redirect_uri'  => self::callback_url( $provider ),
                'response_type' => 'code',
                'scope'         => $config['scope'],
                'state'         => $state,
            ),
            $config['extra']
        );

        wp_redirect( $config['authorize'] . '?' . http_build_query( $args, '', '&' ) ); // phpcs:ignore WordPress.Security.SafeRedirect
        exit;
    }

    /**
     * پردازش بازگشت از ارائه‌دهنده.
     *
     * @return void
     */
    public function maybe_handle_callback() {
        $provider = '';
        if ( ! empty( $_GET['griffin_oauth'] ) ) {
            $provider = sanitize_key( wp_unslash( $_GET['griffin_oauth'] ) );
        } elseif ( ! empty( $_GET['griffin_login_oauth'] ) ) {
            $provider = sanitize_key( wp_unslash( $_GET['griffin_login_oauth'] ) );
        } elseif ( ! empty( $_POST['griffin_oauth'] ) ) {
            $provider = sanitize_key( wp_unslash( $_POST['griffin_oauth'] ) );
        }

        $code  = isset( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : ( isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '' );
        $state = isset( $_POST['state'] ) ? sanitize_text_field( wp_unslash( $_POST['state'] ) ) : ( isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '' );

        if ( '' === $code || '' === $state ) {
            return;
        }

        $state_data = get_transient( 'griffin_oauth_state_' . $state );
        if ( ! is_array( $state_data ) || empty( $state_data['provider'] ) ) {
            return;
        }
        if ( $provider && $provider !== $state_data['provider'] ) {
            return;
        }
        $provider = $state_data['provider'];
        delete_transient( 'griffin_oauth_state_' . $state );

        if ( ! in_array( $provider, self::$providers, true ) || ! $this->is_ready( $provider ) ) {
            $this->stop( 'این روش ورود فعال نیست.' );
        }
        if ( time() - (int) $state_data['created'] > 900 ) {
            $this->stop( 'زمان ورود به پایان رسیده است؛ دوباره تلاش کنید.' );
        }

        $config = $this->provider_config( $provider );
        if ( ! $config ) {
            $this->stop( 'ارائه‌دهنده ناشناخته است.' );
        }

        $body = array(
            'client_id'     => $this->core->get( $provider . '_client_id' ),
            'client_secret' => 'apple' === $provider ? $this->apple_secret() : $this->core->get( $provider . '_client_secret' ),
            'code'          => $code,
            'redirect_uri'  => self::callback_url( $provider ),
            'grant_type'    => 'authorization_code',
        );

        if ( 'apple' === $provider && ! $body['client_secret'] ) {
            $this->stop( 'کلید خصوصی Apple تنظیم نشده یا نامعتبر است.' );
        }

        $response = wp_remote_post(
            $config['token'],
            array(
                'timeout' => 25,
                'headers' => array(
                    'Accept'       => 'application/json',
                    'User-Agent'   => 'Griffin-Login/' . GRIFFIN_LOGIN_VERSION,
                    'Content-Type' => 'application/x-www-form-urlencoded',
                ),
                'body'    => $body,
            )
        );

        if ( is_wp_error( $response ) ) {
            $this->stop( 'ارتباط با سرویس‌دهنده برقرار نشد: ' . $response->get_error_message() );
        }

        $status = (int) wp_remote_retrieve_response_code( $response );
        $raw    = wp_remote_retrieve_body( $response );
        $data   = json_decode( $raw, true );

        if ( 200 !== $status || ! is_array( $data ) ) {
            $detail = is_array( $data ) && isset( $data['error_description'] ) ? $data['error_description'] : ( is_array( $data ) && isset( $data['error'] ) ? $data['error'] : 'HTTP ' . $status );
            Griffin_Login_Security::log( 'oauth_error', $provider . ' ' . substr( $detail, 0, 120 ) );
            $this->stop( 'دریافت توکن ناموفق بود: ' . $detail );
        }

        if ( empty( $data['access_token'] ) && empty( $data['id_token'] ) ) {
            $this->stop( 'سرویس‌دهنده توکن معتبری برنگرداند.' );
        }

        $email   = '';
        $subject = '';
        $name    = '';

        if ( 'apple' === $provider ) {
            $claims = $this->decode_jwt( isset( $data['id_token'] ) ? $data['id_token'] : '' );
            if ( ! $claims ) {
                $this->stop( 'توکن هویت اپل قابل خواندن نبود.' );
            }
            $email   = isset( $claims['email'] ) ? sanitize_email( $claims['email'] ) : '';
            $subject = isset( $claims['sub'] ) ? sanitize_text_field( $claims['sub'] ) : '';
            if ( ! empty( $_POST['user'] ) ) {
                $extra = json_decode( wp_unslash( $_POST['user'] ), true );
                if ( is_array( $extra ) && isset( $extra['name'] ) ) {
                    $first = isset( $extra['name']['firstName'] ) ? $extra['name']['firstName'] : '';
                    $last  = isset( $extra['name']['lastName'] ) ? $extra['name']['lastName'] : '';
                    $name  = trim( $first . ' ' . $last );
                }
            }
        } else {
            if ( empty( $data['access_token'] ) ) {
                $this->stop( 'توکن دسترسی دریافت نشد.' );
            }
            $profile_response = wp_remote_get(
                $config['profile'],
                array(
                    'timeout' => 20,
                    'headers' => array(
                        'Authorization' => 'Bearer ' . sanitize_text_field( $data['access_token'] ),
                        'Accept'        => 'application/json',
                        'User-Agent'    => 'Griffin-Login/' . GRIFFIN_LOGIN_VERSION,
                    ),
                )
            );
            if ( is_wp_error( $profile_response ) || 200 !== (int) wp_remote_retrieve_response_code( $profile_response ) ) {
                $this->stop( 'دریافت مشخصات حساب ناموفق بود.' );
            }
            $profile = json_decode( wp_remote_retrieve_body( $profile_response ), true );
            if ( ! is_array( $profile ) ) {
                $this->stop( 'پاسخ سرویس‌دهنده معتبر نبود.' );
            }

            if ( 'github' === $provider ) {
                $email = isset( $profile['email'] ) ? sanitize_email( $profile['email'] ) : '';
                if ( ! $email ) {
                    $email = $this->github_primary_email( $data['access_token'] );
                }
                $name    = isset( $profile['name'] ) ? sanitize_text_field( $profile['name'] ) : ( isset( $profile['login'] ) ? sanitize_text_field( $profile['login'] ) : '' );
                $subject = isset( $profile['id'] ) ? sanitize_text_field( (string) $profile['id'] ) : '';
            } elseif ( 'microsoft' === $provider ) {
                $email   = ! empty( $profile['mail'] ) ? sanitize_email( $profile['mail'] ) : ( isset( $profile['userPrincipalName'] ) ? sanitize_email( $profile['userPrincipalName'] ) : '' );
                $name    = isset( $profile['displayName'] ) ? sanitize_text_field( $profile['displayName'] ) : '';
                $subject = isset( $profile['id'] ) ? sanitize_text_field( (string) $profile['id'] ) : '';
            } else {
                $mapped  = $this->map_profile( $profile );
                $email   = $mapped['email'];
                $name    = $mapped['name'];
                $subject = $mapped['subject'];
                if ( isset( $profile['email_verified'] ) && ! $profile['email_verified'] ) {
                    $this->stop( 'ایمیل حساب تأیید نشده است.' );
                }
            }
        }

        if ( ! $email || ! $subject ) {
            $this->stop( 'سرویس‌دهنده ایمیل تأییدشده یا شناسه معتبری ارائه نکرد. لطفاً با ایمیل و رمز عبور وارد شوید.' );
        }

        $user = $this->find_or_create_user( $provider, $subject, $email, $name );
        if ( is_wp_error( $user ) ) {
            $this->stop( $user->get_error_message() );
        }

        wp_set_current_user( $user->ID );
        wp_set_auth_cookie( $user->ID, true, is_ssl() );
        Griffin_Login_Security::log( 'social_login', $provider . ' user_id=' . $user->ID );

        $redirect = $state_data['redirect'];
        if ( ! $redirect ) {
            $redirect = $this->core->get( 'redirect_after_login', '' );
        }
        if ( ! $redirect ) {
            $redirect = $this->core->get( 'enable_dashboard', 1 ) ? $this->core->dashboard_url() : home_url( '/' );
        }
        wp_safe_redirect( $redirect );
        exit;
    }

    /**
     * ساخت Client Secret برای اپل (JWT با امضای ES256).
     *
     * @return string
     */
    private function apple_secret() {
        $pasted = trim( (string) $this->core->get( 'apple_client_secret', '' ) );
        $key    = trim( (string) $this->core->get( 'apple_private_key', '' ) );
        $team   = trim( (string) $this->core->get( 'apple_team_id', '' ) );
        $kid    = trim( (string) $this->core->get( 'apple_key_id', '' ) );
        $client = trim( (string) $this->core->get( 'apple_client_id', '' ) );

        if ( ! $key || ! $team || ! $kid || ! $client || ! function_exists( 'openssl_sign' ) ) {
            return $pasted;
        }

        $cached = get_transient( 'griffin_apple_secret' );
        if ( $cached ) {
            return $cached;
        }

        if ( false === strpos( $key, 'BEGIN' ) ) {
            $key = "-----BEGIN PRIVATE KEY-----\n" . chunk_split( preg_replace( '/\s+/', '', $key ), 64, "\n" ) . "-----END PRIVATE KEY-----\n";
        }

        $header = array( 'alg' => 'ES256', 'kid' => $kid, 'typ' => 'JWT' );
        $claims = array(
            'iss' => $team,
            'iat' => time(),
            'exp' => time() + ( 150 * DAY_IN_SECONDS ),
            'aud' => 'https://appleid.apple.com',
            'sub' => $client,
        );

        $input = self::b64url( wp_json_encode( $header ) ) . '.' . self::b64url( wp_json_encode( $claims ) );
        $pkey  = openssl_pkey_get_private( $key );
        if ( ! $pkey ) {
            Griffin_Login_Security::log( 'apple_key_error', 'private key invalid' );
            return $pasted;
        }

        $der = '';
        if ( ! openssl_sign( $input, $der, $pkey, OPENSSL_ALGO_SHA256 ) ) {
            return $pasted;
        }
        $raw = self::der_to_raw( $der );
        if ( ! $raw ) {
            return $pasted;
        }
        $jwt = $input . '.' . self::b64url( $raw );
        set_transient( 'griffin_apple_secret', $jwt, HOUR_IN_SECONDS );
        return $jwt;
    }

    /**
     * تبدیل امضای DER به قالب خام R||S.
     *
     * @param string $der امضای DER.
     * @return string
     */
    private static function der_to_raw( $der ) {
        $length = strlen( $der );
        if ( $length < 8 || 0x30 !== ord( $der[0] ) ) {
            return '';
        }
        $offset = 2;
        if ( ord( $der[1] ) > 0x80 ) {
            $offset += ord( $der[1] ) - 0x80;
        }
        if ( $offset + 1 >= $length || 0x02 !== ord( $der[ $offset ] ) ) {
            return '';
        }
        $rlen = ord( $der[ $offset + 1 ] );
        $r    = substr( $der, $offset + 2, $rlen );
        $offset = $offset + 2 + $rlen;
        if ( $offset + 1 >= $length || 0x02 !== ord( $der[ $offset ] ) ) {
            return '';
        }
        $slen = ord( $der[ $offset + 1 ] );
        $s    = substr( $der, $offset + 2, $slen );
        $r    = ltrim( $r, "\x00" );
        $s    = ltrim( $s, "\x00" );
        if ( strlen( $r ) > 32 || strlen( $s ) > 32 ) {
            return '';
        }
        return str_pad( $r, 32, "\x00", STR_PAD_LEFT ) . str_pad( $s, 32, "\x00", STR_PAD_LEFT );
    }

    /**
     * Base64 URL-safe.
     *
     * @param string $data داده.
     * @return string
     */
    private static function b64url( $data ) {
        return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
    }

    /**
     * خواندن محتوای JWT (فقط payload).
     *
     * @param string $jwt توکن.
     * @return array|false
     */
    private function decode_jwt( $jwt ) {
        $parts = explode( '.', (string) $jwt );
        if ( count( $parts ) < 2 ) {
            return false;
        }
        $payload = strtr( $parts[1], '-_', '+/' );
        $payload .= str_repeat( '=', ( 4 - strlen( $payload ) % 4 ) % 4 );
        $json    = base64_decode( $payload, true );
        if ( ! $json ) {
            return false;
        }
        $data = json_decode( $json, true );
        return is_array( $data ) ? $data : false;
    }

    /**
     * ایمیل اصلی گیت‌هاب.
     *
     * @param string $token توکن.
     * @return string
     */
    private function github_primary_email( $token ) {
        $response = wp_remote_get(
            'https://api.github.com/user/emails',
            array(
                'timeout' => 15,
                'headers' => array(
                    'Authorization' => 'Bearer ' . sanitize_text_field( $token ),
                    'Accept'        => 'application/vnd.github+json',
                    'User-Agent'    => 'Griffin-Login',
                ),
            )
        );
        if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
            return '';
        }
        $emails = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( ! is_array( $emails ) ) {
            return '';
        }
        foreach ( $emails as $item ) {
            if ( ! empty( $item['primary'] ) && ! empty( $item['verified'] ) ) {
                return sanitize_email( $item['email'] );
            }
        }
        foreach ( $emails as $item ) {
            if ( ! empty( $item['verified'] ) ) {
                return sanitize_email( $item['email'] );
            }
        }
        return '';
    }

    /**
     * اتصال شناسه اجتماعی به کاربر یا ساخت حساب.
     *
     * @param string $provider ارائه‌دهنده.
     * @param string $subject  شناسه یکتا.
     * @param string $email    ایمیل.
     * @param string $name     نام.
     * @return WP_User|WP_Error
     */
    private function find_or_create_user( $provider, $subject, $email, $name = '' ) {
        $meta_key = 'griffin_' . $provider . '_subject';
        $users    = get_users(
            array(
                'meta_key'   => $meta_key,
                'meta_value' => $subject,
                'number'     => 1,
            )
        );
        if ( ! empty( $users ) ) {
            return $users[0];
        }

        $existing = get_user_by( 'email', $email );
        if ( $existing ) {
            update_user_meta( $existing->ID, $meta_key, $subject );
            return $existing;
        }

        $base = sanitize_user( current( explode( '@', $email ) ), true );
        if ( ! $base ) {
            $base = 'user_' . wp_rand( 1000, 9999 );
        }
        $username = $base;
        $i        = 1;
        while ( username_exists( $username ) ) {
            $username = $base . '_' . wp_rand( 10, 9999 );
            $i++;
            if ( $i > 5 ) {
                $username = $base . '_' . time();
                break;
            }
        }

        $role = $this->core->get( 'register_role', 'customer' );
        if ( ! get_role( $role ) ) {
            $role = get_option( 'default_role', 'subscriber' );
        }

        $id = wp_insert_user(
            array(
                'user_login'   => $username,
                'user_email'   => $email,
                'user_pass'    => wp_generate_password( 40, true, true ),
                'display_name' => $name ? $name : $username,
                'first_name'   => $name ? $name : '',
                'role'         => $role,
            )
        );
        if ( is_wp_error( $id ) ) {
            return $id;
        }
        update_user_meta( $id, $meta_key, $subject );
        update_user_meta( $id, 'griffin_register_source', $provider );
        return get_user_by( 'id', $id );
    }

    /**
     * توقف با پیام قابل فهم و بازگشت به فرم.
     *
     * @param string $message پیام.
     * @return void
     */
    private function stop( $message ) {
        Griffin_Login_Security::log( 'oauth_stop', substr( wp_strip_all_tags( $message ), 0, 120 ) );
        wp_die(
            '<div style="font-family:Tahoma,sans-serif;direction:rtl;text-align:center;padding:40px 20px">'
            . '<h2 style="font-size:20px;margin:0 0 12px">ورود انجام نشد</h2>'
            . '<p style="color:#555;line-height:1.9">' . esc_html( $message ) . '</p>'
            . '<p><a href="' . esc_url( $this->core->login_url() ) . '" style="display:inline-block;background:#3155a6;color:#fff;padding:10px 22px;border-radius:10px;text-decoration:none">بازگشت به صفحه ورود</a></p>'
            . '</div>',
            'ورود ناموفق',
            array( 'response' => 400, 'back_link' => true )
        );
    }
}