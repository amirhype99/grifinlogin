<?php
/**
 * داشبورد داخل قالب سایت (با سربرگ و پابرگ خود سایت).
 *
 * وقتی گزینه «نمایش داخل قالب سایت» فعال باشد، این فایل از طریق
 * template_include بارگذاری می‌شود؛ داشبورد همان ظاهر را دارد ولی
 * هدر و فوتر سایت بالای/پایین آن می‌آید.
 *
 * @package GriffinLogin
 * @var array $griffin_dash
 */

defined( 'ABSPATH' ) || exit;

$d = $griffin_dash;
get_header();
?>
<div class="grd-embedwrap">
    <?php include GRIFFIN_LOGIN_PATH . 'templates/dashboard-app.php'; ?>
</div>
<?php
get_footer();