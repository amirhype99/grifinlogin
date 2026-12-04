<?php
/**
 * قالب خالی برای برگه‌ای که شورت‌کد ورود در آن قرار دارد.
 * سربرگ و پابرگ قالب سایت حذف می‌شود.
 *
 * @package GriffinLogin
 */

defined( 'ABSPATH' ) || exit;

$griffin_core  = Griffin_Login::instance();
$griffin_dark  = Griffin_Login::is_dark_design( $griffin_core );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?php echo esc_html( wp_get_document_title() ); ?></title>
    <?php wp_head(); ?>
</head>
<body class="griffin-standalone<?php echo $griffin_dark ? ' is-dark' : ''; ?>">
    <div class="griffin-standalone-bg" aria-hidden="true"><span></span><span></span><span></span></div>
    <main class="griffin-standalone-main">
        <?php
        while ( have_posts() ) {
            the_post();
            the_content();
        }
        ?>
    </main>
    <?php wp_footer(); ?>
</body>
</html>