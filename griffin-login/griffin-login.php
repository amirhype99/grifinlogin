<?php
/**
 * Plugin Name: Griffin Login
 * Plugin URI:  https://webleap.ir/griffin-login
 * Description: سامانه ماژولار ورود، ثبت‌نام و داشبورد کاربری وردپرس — ۱۲ قالب آماده، ورود اجتماعی (گوگل، اپل، گیت‌هاب، مایکروسافت)، رمز یک‌بارمصرف پیامکی و پنل فارسی کاربر و مدیر.
 * Version:     1.3.4.9.4
 * Author:      وب لیپ
 * Author URI:  https://webbleap.ir
 * Text Domain: griffin-login
 * Domain Path: /languages
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * WC requires at least: 7.0
 * License: GPL-2.0-or-later
 *
 * @package GriffinLogin
 */

defined( 'ABSPATH' ) || exit;

define( 'GRIFFIN_LOGIN_VERSION', '1.3.4.9.4' );
define( 'GRIFFIN_LOGIN_FILE', __FILE__ );
define( 'GRIFFIN_LOGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'GRIFFIN_LOGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'GRIFFIN_LOGIN_OPTION', 'griffin_login_settings' );
define( 'GRIFFIN_LOGIN_DB_VERSION', '1.3.1' );

require_once GRIFFIN_LOGIN_PATH . 'includes/class-griffin-login.php';
require_once GRIFFIN_LOGIN_PATH . 'includes/griffin-login-compat.php';
require_once GRIFFIN_LOGIN_PATH . 'includes/griffin-login-register-otp-fix.php';
require_once GRIFFIN_LOGIN_PATH . 'includes/griffin-login-social-settings-fix.php';

/**
 * راه‌اندازی افزونه.
 *
 * @return void
 */
function griffin_login_init() {
    Griffin_Login::instance();
}
add_action( 'plugins_loaded', 'griffin_login_init', 5 );

register_activation_hook( __FILE__, array( 'Griffin_Login', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Griffin_Login', 'deactivate' ) );
