<?php
/**
 * حذف افزونه.
 *
 * توجه: جدول‌های تیکت، کیف پول و همکاری عمداً حذف نمی‌شوند تا داده کاربران از دست نرود.
 * برای حذف کامل، جدول‌های griffin_* را دستی پاک کنید.
 *
 * @package GriffinLogin
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'griffin_login_settings' );
delete_option( 'griffin_login_events' );
delete_option( 'griffin_login_plans' );
delete_option( 'griffin_login_campaigns' );
delete_option( 'griffin_login_channels' );
delete_option( 'griffin_login_db_version' );
delete_option( 'griffin_login_rewrite_flushed' );

delete_transient( 'griffin_apple_secret' );
delete_transient( 'griffin_sms_test_error' );

wp_clear_scheduled_hook( 'griffin_login_cleanup' );