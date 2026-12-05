<?php
/**
 * Reliable social-login settings screen.
 *
 * Replaces the broken icon/pane renderer without modifying the large admin
 * class. The original settings registration and sanitisation remain in use.
 *
 * @package GriffinLogin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Replace only the social settings page callback.
 *
 * @return void
 */
function griffin_login_social_fix_register_page() {
	$hook = get_plugin_page_hookname( 'griffin-login-social', 'griffin-login' );
	if ( ! $hook ) {
		return;
	}

	remove_all_actions( $hook );
	add_action( $hook, 'griffin_login_social_fix_render' );
}
add_action( 'admin_menu', 'griffin_login_social_fix_register_page', 999 );

/**
 * Load the isolated fix assets on the social page only.
 *
 * @param string $hook_suffix Current admin hook.
 * @return void
 */
function griffin_login_social_fix_assets( $hook_suffix ) {
	if ( 'griffin-login_page_griffin-login-social' !== $hook_suffix ) {
		return;
	}

	wp_enqueue_style(
		'griffin-login-social-fix',
		GRIFFIN_LOGIN_URL . 'assets/css/social-settings-fix.css',
		array( 'griffin-login-admin', 'griffin-login-panel' ),
		GRIFFIN_LOGIN_VERSION
	);
	wp_enqueue_script(
		'griffin-login-social-fix',
		GRIFFIN_LOGIN_URL . 'assets/js/social-settings-fix.js',
		array(),
		GRIFFIN_LOGIN_VERSION,
		true
	);
}
add_action( 'admin_enqueue_scripts', 'griffin_login_social_fix_assets', 100 );

/**
 * Read one option value safely.
 *
 * @param string $key     Option key.
 * @param mixed  $default Default value.
 * @return mixed
 */
function griffin_login_social_fix_value( $key, $default = '' ) {
	$settings = get_option( GRIFFIN_LOGIN_OPTION, array() );
	return is_array( $settings ) && array_key_exists( $key, $settings ) ? $settings[ $key ] : $default;
}

/**
 * Print a text/password setting row.
 *
 * @param string $provider Provider key.
 * @param string $key      Field suffix.
 * @param string $label    Field label.
 * @param bool   $secret   Whether this is a secret.
 * @param string $help     Optional help.
 * @return void
 */
function griffin_login_social_fix_field( $provider, $key, $label, $secret = false, $help = '' ) {
	$option_key = $provider . '_' . $key;
	$value      = griffin_login_social_fix_value( $option_key, '' );
	$name       = GRIFFIN_LOGIN_OPTION . '[' . $option_key . ']';
	$type       = $secret ? 'password' : 'text';
	$placeholder = $secret && $value ? 'ذخیره شده است؛ برای تغییر، مقدار جدید را وارد کنید' : '';

	echo '<div class="gl-social-field">';
	echo '<label for="gl-social-' . esc_attr( $option_key ) . '">' . esc_html( $label ) . '</label>';
	echo '<input class="regular-text" type="' . esc_attr( $type ) . '" id="gl-social-' . esc_attr( $option_key ) . '" name="' . esc_attr( $name ) . '" value="' . ( $secret ? '' : esc_attr( $value ) ) . '" placeholder="' . esc_attr( $placeholder ) . '" autocomplete="off" />';
	if ( $secret && $value ) {
		echo '<span class="gl-social-saved">✓ مقدار محرمانه ذخیره شده است</span>';
	}
	if ( $help ) {
		echo '<p class="description">' . wp_kses_post( $help ) . '</p>';
	}
	echo '</div>';
}

/**
 * Render a provider panel.
 *
 * @param array $provider Provider configuration.
 * @return void
 */
function griffin_login_social_fix_provider( $provider ) {
	$key      = $provider['key'];
	$enabled  = (bool) griffin_login_social_fix_value( 'enable_' . $key, false );
	$callback = class_exists( 'Griffin_Login_OAuth' ) ? Griffin_Login_OAuth::callback_url( $key ) : home_url( '/griffin-oauth/' . $key . '/' );

	echo '<section class="gl-social-pane" data-gl-social-pane="' . esc_attr( $key ) . '"' . ( 'google' === $key ? '' : ' hidden' ) . '>';
	echo '<div class="gl-social-pane-head"><div><h2>' . esc_html( $provider['label'] ) . '</h2><p>' . esc_html( $provider['description'] ) . '</p></div>';
	echo '<label class="gl-social-toggle"><input type="checkbox" name="' . esc_attr( GRIFFIN_LOGIN_OPTION . '[enable_' . $key . ']' ) . '" value="1" ' . checked( $enabled, true, false ) . '><span></span><b>فعال</b></label></div>';
	echo '<div class="gl-social-callback"><strong>Callback URL</strong><code>' . esc_html( $callback ) . '</code><button type="button" class="button" data-gl-copy="' . esc_attr( $callback ) . '">کپی</button></div>';

	foreach ( $provider['fields'] as $field ) {
		griffin_login_social_fix_field( $key, $field[0], $field[1], ! empty( $field[2] ), isset( $field[3] ) ? $field[3] : '' );
	}

	echo '<div class="gl-social-actions"><button type="submit" class="button button-primary">ذخیره تنظیمات ' . esc_html( $provider['label'] ) . '</button></div>';
	echo '</section>';
}

/**
 * Render the replacement settings screen.
 *
 * @return void
 */
function griffin_login_social_fix_render() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to access this page.' ) );
	}

	$providers = array(
		array(
			'key'         => 'google',
			'label'       => 'Google',
			'mark'        => 'G',
			'description' => 'ورود با حساب گوگل از طریق OAuth 2.0.',
			'fields'      => array(
				array( 'client_id', 'Client ID', false ),
				array( 'client_secret', 'Client Secret', true ),
			),
		),
		array(
			'key'         => 'apple',
			'label'       => 'Apple',
			'mark'        => 'A',
			'description' => 'ورود با Apple ID و ساخت Client Secret.',
			'fields'      => array(
				array( 'client_id', 'Service ID / Client ID', false ),
				array( 'team_id', 'Team ID', false ),
				array( 'key_id', 'Key ID', false ),
				array( 'private_key', 'Private Key', true, 'محتوای کلید خصوصی اپل را کامل وارد کنید.' ),
				array( 'client_secret', 'Client Secret (اختیاری)', true ),
			),
		),
		array(
			'key'         => 'github',
			'label'       => 'GitHub',
			'mark'        => 'GH',
			'description' => 'ورود با حساب GitHub OAuth App.',
			'fields'      => array(
				array( 'client_id', 'Client ID', false ),
				array( 'client_secret', 'Client Secret', true ),
			),
		),
		array(
			'key'         => 'microsoft',
			'label'       => 'Microsoft',
			'mark'        => 'M',
			'description' => 'ورود با حساب Microsoft و Azure App Registration.',
			'fields'      => array(
				array( 'client_id', 'Application (Client) ID', false ),
				array( 'client_secret', 'Client Secret', true ),
			),
		),
	);

	$keys = array();
	foreach ( $providers as $provider ) {
		$keys[] = 'enable_' . $provider['key'];
		foreach ( $provider['fields'] as $field ) {
			$keys[] = $provider['key'] . '_' . $field[0];
		}
	}

	echo '<div class="wrap griffin-admin gl-social-admin" dir="rtl">';
	echo '<div class="gl-social-hero"><div><span>GRIFFIN LOGIN</span><h1>تنظیمات شبکه‌های اجتماعی</h1><p>سرویس را انتخاب کنید، Callback URL را در پنل همان سرویس ثبت کنید و کلیدها را ذخیره کنید.</p></div><div class="gl-social-shield">G</div></div>';
	settings_errors();
	echo '<form method="post" action="options.php" class="gl-social-form">';
	settings_fields( 'griffin_login_group' );
	echo '<input type="hidden" name="_gl_page" value="social">';
	echo '<input type="hidden" name="_gl_keys" value="' . esc_attr( implode( ',', $keys ) ) . '">';
	echo '<nav class="gl-social-tabs" aria-label="سرویس‌های ورود اجتماعی">';
	foreach ( $providers as $index => $provider ) {
		echo '<button type="button" class="gl-social-tab' . ( 0 === $index ? ' is-active' : '' ) . '" data-gl-social-tab="' . esc_attr( $provider['key'] ) . '" aria-selected="' . ( 0 === $index ? 'true' : 'false' ) . '"><span>' . esc_html( $provider['mark'] ) . '</span><b>' . esc_html( $provider['label'] ) . '</b></button>';
	}
	echo '</nav><div class="gl-social-panes">';
	foreach ( $providers as $provider ) {
		griffin_login_social_fix_provider( $provider );
	}
	echo '</div></form></div>';
}
