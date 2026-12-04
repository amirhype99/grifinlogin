<?php
/**
 * ارسال پیام به کانال‌های پیام‌رسان ایرانی و واتساپ.
 *
 * پشتیبانی از: تلگرام، بله، ایتا، روبیکا، سروش و واتساپ Cloud API.
 * کدهای OTP و اعلان‌های مدیریت می‌توانند به این کانال‌ها هم آینه شوند.
 *
 * @package GriffinLogin
 */

defined( 'ABSPATH' ) || exit;

class Griffin_Login_Channels {

    /**
     * فهرست کانال‌های فعال با برچسب فارسی.
     *
     * @return array
     */
    public static function all() {
        return array(
            'telegram' => array( 'تلگرام', 'ch_telegram_on', 'ch_telegram_token', 'ch_telegram_chat' ),
            'bale'     => array( 'بله', 'ch_bale_on', 'ch_bale_token', 'ch_bale_chat' ),
            'eitaa'    => array( 'ایتا', 'ch_eitaa_on', 'ch_eitaa_token', 'ch_eitaa_chat' ),
            'rubika'   => array( 'روبیکا', 'ch_rubika_on', 'ch_rubika_token', 'ch_rubika_chat' ),
            'soroush'  => array( 'سروش', 'ch_soroush_on', 'ch_soroush_token', 'ch_soroush_chat' ),
            'whatsapp' => array( 'واتساپ', 'wa_on', 'wa_token', 'wa_phone_id' ),
        );
    }

    /**
     * کانال‌های فعال‌شده در تنظیمات.
     *
     * @return array کلید => برچسب
     */
    public static function enabled() {
        $core   = Griffin_Login::instance();
        $result = array();
        foreach ( self::all() as $key => $row ) {
            if ( $core->get( $row[1], 0 ) && $core->get( $row[2], '' ) ) {
                $result[ $key ] = $row[0];
            }
        }
        return $result;
    }

    /**
     * ارسال متن به یک کانال.
     *
     * @param string $channel کلید کانال.
     * @param string $text    متن پیام.
     * @return bool
     */
    public static function send( $channel, $text ) {
        $core  = Griffin_Login::instance();
        $all   = self::all();
        $text  = trim( (string) $text );
        if ( ! isset( $all[ $channel ] ) || '' === $text ) {
            return false;
        }
        list( , $on_key, $token_key, $chat_key ) = $all[ $channel ];
        if ( ! $core->get( $on_key, 0 ) ) {
            return false;
        }
        $token = trim( (string) $core->get( $token_key, '' ) );
        $chat  = trim( (string) $core->get( $chat_key, '' ) );
        if ( '' === $token || '' === $chat ) {
            return false;
        }

        $result = false;
        switch ( $channel ) {
            case 'telegram':
                /* API رسمی بات تلگرام */
                $result = self::post( 'https://api.telegram.org/bot' . rawurlencode( $token ) . '/sendMessage', array( 'chat_id' => $chat, 'text' => $text ) );
                break;

            case 'bale':
                /* API بات بله با ساختار مشابه تلگرام */
                $result = self::post( 'https://tapi.bale.ai/bot' . rawurlencode( $token ) . '/sendMessage', array( 'chat_id' => $chat, 'text' => $text ) );
                break;

            case 'eitaa':
                /* سرویس ایتایار */
                $result = self::post( 'https://eitaayar.ir/api/' . rawurlencode( $token ) . '/sendMessage', array( 'chat_id' => $chat, 'text' => $text ) );
                break;

            case 'rubika':
                /* API بات روبیکا — در صورت تغییر نشانی از فیلتر استفاده کنید */
                $url = apply_filters( 'griffin_channel_url_rubika', 'https://botapi.rubika.ir/v3/' . rawurlencode( $token ) . '/sendMessage' );
                $result = self::post( $url, array( 'chat_id' => $chat, 'text' => $text ) );
                break;

            case 'soroush':
                /* API پلتفرم سروش پلاس */
                $url = apply_filters( 'griffin_channel_url_soroush', 'https://chat.soroush-project.ir/v1/bot/' . rawurlencode( $token ) . '/sendMessage' );
                $result = self::post( $url, array( 'chat_key' => $chat, 'message' => $text ) );
                break;

            case 'whatsapp':
                /* WhatsApp Cloud API */
                $phone_id = trim( (string) $core->get( 'wa_phone_id', '' ) );
                if ( '' === $phone_id ) {
                    return false;
                }
                $result = self::post(
                    'https://graph.facebook.com/v19.0/' . rawurlencode( $phone_id ) . '/messages',
                    array(
                        'messaging_product' => 'whatsapp',
                        'to'                => $chat,
                        'type'              => 'text',
                        'text'              => array( 'body' => $text ),
                    ),
                    array( 'Authorization' => 'Bearer ' . $token )
                );
                break;
        }

        return (bool) apply_filters( 'griffin_channel_sent', $result, $channel, $text );
    }

    /**
     * ارسال متن به همهٔ کانال‌های فعال.
     *
     * @param string $text متن.
     * @return int تعداد کانال‌هایی که موفق بودند.
     */
    public static function broadcast( $text ) {
        $ok   = 0;
        $list = self::enabled();
        foreach ( array_keys( $list ) as $channel ) {
            if ( self::send( $channel, $text ) ) {
                $ok++;
            }
        }
        return $ok;
    }

    /**
     * POST با هدر اختیاری.
     *
     * @param string $url    نشانی.
     * @param array  $body   داده.
     * @param array  $header هدرهای اضافی.
     * @return bool
     */
    private static function post( $url, $body, $header = array() ) {
        $response = wp_remote_post(
            $url,
            array(
                'timeout'    => 12,
                'headers'    => array_merge( array( 'Content-Type' => 'application/json; charset=utf-8' ), $header ),
                'body'       => wp_json_encode( $body ),
                'data_format' => 'body',
            )
        );
        if ( is_wp_error( $response ) ) {
            return false;
        }
        $code = (int) wp_remote_retrieve_response_code( $response );
        return $code >= 200 && $code < 300;
    }
}
