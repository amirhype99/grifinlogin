<?php
/**
 * پوسته مستقل داشبورد (بدون سربرگ و پابرگ قالب).
 *
 * @package GriffinLogin
 * @var array $griffin_dash
 */

defined( 'ABSPATH' ) || exit;

$d     = $griffin_dash;
$style = in_array( $d['style'], array( 'aurora', 'midnight', 'light' ), true ) ? $d['style'] : 'aurora';
$css   = isset( $d['custom_css'] ) ? (string) $d['custom_css'] : '';
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta name="robots" content="noindex, nofollow" />
    <title><?php echo esc_html( $d['title'] . ' — ' . $d['site'] ); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="stylesheet" href="<?php echo esc_url( $d['dash']->core->font_url() ); ?>" media="print" onload="this.media='all'" />
    <noscript><link rel="stylesheet" href="<?php echo esc_url( $d['dash']->core->font_url() ); ?>" /></noscript>
    <link rel="stylesheet" href="<?php echo esc_url( $d['dash']->core->asset( 'css/dashboard.css' ) . '?ver=' . GRIFFIN_LOGIN_VERSION ); ?>" />
    <style>:root{--grd-primary:<?php echo esc_attr( $d['primary'] ); ?>;--grd-radius:<?php echo (int) ( isset( $d['radius'] ) ? $d['radius'] : 20 ); ?>px;}</style>
    <?php if ( $css ) : ?>
    <style><?php echo wp_strip_all_tags( $css ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></style>
    <?php endif; ?>
</head>
<body class="grd-body grd-theme-<?php echo esc_attr( $style ); ?>" data-view="<?php echo esc_attr( $d['view'] ); ?>">
<?php include GRIFFIN_LOGIN_PATH . 'templates/dashboard-app.php'; ?>
</body>
</html>