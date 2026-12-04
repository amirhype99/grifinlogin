<?php
/**
 * Griffin Login: register-view OTP/password switch.
 *
 * Problem: when both OTP and password are enabled for the LOGIN form, the
 * login view correctly shows a switch between them. The REGISTER view never
 * got that switch, so sign-up only ever showed the password form even when
 * OTP sign-up was turned on in settings.
 *
 * verify_otp() in class-griffin-login-otp.php already creates a new account
 * automatically the first time a phone number is verified, so OTP sign-up
 * and OTP login are, on the backend, the exact same request. This file only
 * adds the missing front-end form and switch for the register view and
 * wires it to the existing griffin_send_otp / griffin_verify_otp actions.
 * It does not modify class-griffin-login-form.php or frontend.js, so there
 * is no risk of breaking the existing login switch or password sign-up.
 *
 * @package GriffinLogin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Read the register method settings directly from the plugin option.
 *
 * @return array{enabled:bool,password:bool,otp:bool}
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
 * Enqueue the fix script only on pages where Griffin's own form script is
 * already loading, and only when OTP sign-up is actually turned on.
 *
 * @return void
 */
function griffin_login_regotp_enqueue() {
	if ( is_admin() ) {
		return;
	}
	// Griffin's own script handle; only piggyback where it is really needed.
	if ( ! wp_script_is( 'griffin-login-front', 'enqueued' ) && ! wp_script_is( 'griffin-login-front', 'registered' ) ) {
		return;
	}

	$cfg = griffin_login_regotp_settings();
	if ( ! $cfg['enabled'] || ! $cfg['otp'] ) {
		return; // Nothing to fix: OTP sign-up isn't enabled.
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
			'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
			'nonce'        => wp_create_nonce( 'griffin_login_nonce' ),
			'hasOtp'       => $cfg['otp'],
			'hasPassword'  => $cfg['password'],
			'messages'     => array(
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
