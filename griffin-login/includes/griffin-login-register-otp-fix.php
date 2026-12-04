<?php
/**
 * Griffin Login: register-view OTP/password switch.
 *
 * The login view shows a switch between password and OTP when both are on.
 * The register view never got one, so sign-up showed only the password form.
 *
 * verify_otp() in class-griffin-login-otp.php already creates an account the
 * first time a phone number is verified, so OTP sign-up uses the same
 * griffin_send_otp / griffin_verify_otp actions as OTP login. This file only
 * adds the missing front-end form and switch for the register view. It does
 * not modify class-griffin-login-form.php or frontend.js.
 *
 * @package GriffinLogin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Read the register method settings from the plugin option.
 *
 * @return array
 */
function griffin_login_regotp_settings() {
	$opt = get_option( GRIFFIN_LOGIN_OPTION, array() );
	if ( ! is_array( $opt ) ) {
		$opt = array();
	}
	$reg_style = isset( $opt['reg_style'] ) ? (string) $opt['reg_style'] : 'both';
	if ( ! in_array( $reg_style, array( 'classic', 'otp', 'both' ), true ) ) {
		$reg_style = 'both';
	}
	$enable_reg = isset( $opt['enable_registration'] ) ? (bool) $opt['enable_registration'] : true;

	return array(
		'enabled'  => $enable_reg,
		'password' => in_array( $reg_style, array( 'classic', 'both' ), true ),
		'otp'      => in_array( $reg_style, array( 'otp', 'both' ), true ),
	);
}

/**
 * Enqueue the fix script for guests when OTP sign-up is enabled.
 *
 * @return void
 */
function griffin_login_regotp_enqueue() {
	if ( is_admin() || is_user_logged_in() ) {
		return;
	}
	$cfg = griffin_login_regotp_settings();
	if ( ! $cfg['enabled'] || ! $cfg['otp'] ) {
		return;
	}

	wp_enqueue_script(
		'griffin-login-register-otp-fix',
		GRIFFIN_LOGIN_URL . 'assets/js/register-otp-fix.js',
		array(),
		GRIFFIN_LOGIN_VERSION,
		true
	);
	wp_localize_script(
		'griffin-login-register-otp-fix',
		'GriffinRegOtpFix',
		array(
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'nonce'       => wp_create_nonce( 'griffin_login_nonce' ),
			'hasOtp'      => $cfg['otp'],
			'hasPassword' => $cfg['password'],
			'messages'    => array(
				'sendCode' => 'ارسال کد تأیید',
				'resend'   => 'ارسال مجدد',
				'code'     => 'کد تأیید',
				'submit'   => 'تأیید و ثبت‌نام',
				'error'    => 'خطایی رخ داد؛ دوباره تلاش کنید.',
				'sent'     => 'در حال ارسال...',
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'griffin_login_regotp_enqueue', 20 );
