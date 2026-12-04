<?php
/**
 * آداپتورهای ارسال پیامک با قرارداد یکسان.
 *
 * @package GriffinLogin
 */

defined( 'ABSPATH' ) || exit;

class Griffin_Login_SMS {

    /** @var Griffin_Login */
    private $core;

    /**
     * سازنده.
     *
     * @param Griffin_Login $core هسته.
     */
    public function __construct( $core ) {
        $this->core = $core;
    }

    /**
     * ارسال کد یک‌بارمصرف.
     *
     * @param string $phone شماره موبایل نرمال‌شده.
     * @param string $code  کد.
     * @return true|WP_Error
     */
    public function send( $phone, $code ) {
        $provider = $this->core->get( 'sms_provider', 'kavenegar' );
        $api_key  = trim( (string) $this->core->get( 'sms_api_key', '' ) );
        $sender   = trim( (string) $this->core->get( 'sms_sender', '' ) );
        $pattern  = trim( (string) $this->core->get( 'sms_pattern', '' ) );

        if ( '' === $api_key && 'melipayamak' !== $provider ) {
            return new WP_Error( 'griffin_sms_config', 'ابتدا کلید API در تنظیمات پیامک وارد شود.' );
        }

        $message = $pattern && false !== strpos( $pattern, '%token%' )
            ? str_replace( '%token%', $code, $pattern )
            : 'کد ورود شما: ' . $code;

        $response = null;

        switch ( $provider ) {
            case 'kavenegar':
                if ( $pattern && false === strpos( $pattern, '%token%' ) && false === strpos( $pattern, ' ' ) ) {
                    $url = 'https://api.kavenegar.com/v1/' . rawurlencode( $api_key ) . '/verify/lookup.json';
                    $response = wp_remote_post(
                        $url,
                        array(
                            'timeout' => 20,
                            'body'    => array(
                                'receptor' => $phone,
                                'token'    => $code,
                                'template' => $pattern,
                            ),
                        )
                    );
                } else {
                    $url = 'https://api.kavenegar.com/v1/' . rawurlencode( $api_key ) . '/sms/send.json';
                    $response = wp_remote_post(
                        $url,
                        array(
                            'timeout' => 20,
                            'body'    => array(
                                'receptor' => $phone,
                                'message'  => $message,
                                'sender'   => $sender,
                            ),
                        )
                    );
                }
                break;

            case 'melipayamak':
                $response = wp_remote_post(
                    'https://rest.payamak-panel.com/api/SendSMS/SendSMS',
                    array(
                        'timeout' => 20,
                        'headers' => array( 'Content-Type' => 'application/json' ),
                        'body'    => wp_json_encode(
                            array(
                                'username' => $this->core->get( 'sms_username', '' ),
                                'password' => '' !== $api_key ? $api_key : $this->core->get( 'sms_password', '' ),
                                'to'       => $phone,
                                'from'     => $sender,
                                'text'     => $message,
                                'isFlash'  => false,
                            )
                        ),
                    )
                );
                break;

            case 'farazsms':
            case 'iranpayamak':
                $response = wp_remote_post(
                    'https://api2.ippanel.com/api/v1/sms/pattern/normal/send',
                    array(
                        'timeout' => 20,
                        'headers' => array(
                            'Content-Type' => 'application/json',
                            'apikey'       => $api_key,
                        ),
                        'body'    => wp_json_encode(
                            array(
                                'code'      => $pattern ? $pattern : '',
                                'sender'    => $sender,
                                'recipient' => $phone,
                                'variable'  => array( 'token' => $code, 'code' => $code ),
                            )
                        ),
                    )
                );
                break;

            case 'custom':
                $endpoint = esc_url_raw( (string) $this->core->get( 'sms_endpoint', '' ) );
                if ( ! $endpoint || ! wp_http_validate_url( $endpoint ) ) {
                    return new WP_Error( 'griffin_sms_endpoint', 'آدرس API اختصاصی معتبر نیست.' );
                }
                $response = wp_remote_post(
                    $endpoint,
                    array(
                        'timeout' => 20,
                        'headers' => array(
                            'Content-Type'  => 'application/json',
                            'Authorization' => 'Bearer ' . $api_key,
                        ),
                        'body'    => wp_json_encode(
                            array(
                                'to'      => $phone,
                                'message' => $message,
                                'token'   => $code,
                                'sender'  => $sender,
                            )
                        ),
                    )
                );
                break;

            default:
                return new WP_Error( 'griffin_sms_provider', 'درگاه پیامکی پشتیبانی نمی‌شود.' );
        }

        if ( is_wp_error( $response ) ) {
            Griffin_Login_Security::log( 'sms_error', $response->get_error_message() );
            return new WP_Error( 'griffin_sms_network', 'ارتباط با درگاه پیامک برقرار نشد.' );
        }

        $status = (int) wp_remote_retrieve_response_code( $response );
        $body   = wp_remote_retrieve_body( $response );

        if ( $status < 200 || $status >= 300 ) {
            Griffin_Login_Security::log( 'sms_http', 'HTTP ' . $status . ' ' . substr( $body, 0, 100 ) );
            return new WP_Error( 'griffin_sms_http', 'ارسال پیامک ناموفق بود (کد ' . $status . '). تنظیمات درگاه را بررسی کنید.' );
        }

        $json = json_decode( $body, true );
        if ( is_array( $json ) ) {
            if ( isset( $json['return']['status'] ) && (int) $json['return']['status'] !== 200 ) {
                $msg = isset( $json['return']['message'] ) ? $json['return']['message'] : 'خطای درگاه';
                Griffin_Login_Security::log( 'sms_reject', substr( (string) $msg, 0, 100 ) );
                return new WP_Error( 'griffin_sms_reject', 'درگاه پیامک درخواست را رد کرد: ' . $msg );
            }
            if ( isset( $json['status'] ) && 'error' === $json['status'] ) {
                $msg = isset( $json['message'] ) ? $json['message'] : 'خطای درگاه';
                Griffin_Login_Security::log( 'sms_reject', substr( (string) $msg, 0, 100 ) );
                return new WP_Error( 'griffin_sms_reject', 'درگاه پیامک درخواست را رد کرد: ' . $msg );
            }
        }

        Griffin_Login_Security::log( 'sms_sent', 'provider=' . $provider );
        return true;
    }
}