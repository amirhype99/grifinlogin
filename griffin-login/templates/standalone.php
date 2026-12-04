<?php
/**
 * قالب مستقل صفحه ورود (بدون سربرگ و پابرگ سایت).
 *
 * @package GriffinLogin
 * @var string             $griffin_content
 * @var string             $griffin_title
 * @var bool               $griffin_preview
 * @var Griffin_Login      $griffin_core
 */

defined( 'ABSPATH' ) || exit;

$griffin_dark  = Griffin_Login::is_dark_design( $griffin_core );
$griffin_class = 'griffin-standalone';
if ( $griffin_preview ) {
    $griffin_class .= ' is-preview';
}
if ( $griffin_dark ) {
    $griffin_class .= ' is-dark';
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta name="robots" content="noindex, nofollow" />
    <title><?php echo esc_html( $griffin_title ); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <?php /* فونت به‌صورت غیرمسدودکننده: اگر گوگل فونت در دسترس نباشد، فرم با فونت جایگزین فوراً نمایش داده می‌شود. */ ?>
    <link rel="stylesheet" href="<?php echo esc_url( $griffin_core->font_url() ); ?>" media="print" onload="this.media='all'" />
    <noscript><link rel="stylesheet" href="<?php echo esc_url( $griffin_core->font_url() ); ?>" /></noscript>
    <link rel="stylesheet" href="<?php echo esc_url( $griffin_core->asset( 'css/frontend.css' ) . '?ver=' . GRIFFIN_LOGIN_VERSION ); ?>" />
    <?php $griffin_custom_css = trim( (string) $griffin_core->get( 'custom_css', '' ) ); ?>
    <?php if ( '' !== $griffin_custom_css ) : ?>
    <style><?php echo wp_strip_all_tags( $griffin_custom_css ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></style>
    <?php endif; ?>
    <script>window.GriffinLogin = <?php echo wp_json_encode( $griffin_core->js_config( array( 'standalone' => true ) ) ); ?>;</script>
</head>
<body class="<?php echo esc_attr( $griffin_class ); ?>">
    <div class="griffin-standalone-bg" aria-hidden="true">
        <span></span><span></span><span></span>
    </div>
    <?php if ( $griffin_preview ) : ?>
    <?php endif; ?>
    <main class="griffin-standalone-main">
        <?php echo $griffin_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    </main>
    <script src="<?php echo esc_url( $griffin_core->asset( 'js/frontend.js' ) . '?ver=' . GRIFFIN_LOGIN_VERSION ); ?>"></script>
</body>
</html>