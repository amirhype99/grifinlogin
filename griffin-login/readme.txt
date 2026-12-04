= 1.3.4.9.1 =
* رفع باگ «ذخیره نمی‌شود» برای روش ورود/ثبت‌نام: کلیدهای login_style و reg_style به فهرست مجاز صفحهٔ «تنظیمات ورود» اضافه شدند. پیش‌تر sanitize_settings آن‌ها را حذف می‌کرد، پس مقدار همیشه روی پیش‌فرض «هر دو» می‌ماند.
* رفع خطای مرگبار فهرست افزونه‌ها: متد action_links که فیلتر plugin_action_links به آن اشاره می‌کرد وجود نداشت؛ اضافه شد و «تنظیمات گریفین» را نشان می‌دهد.
* ورود با رمز، ورود با ایمیل و ارسال کد پیامکی دیگر به پرچم‌های قدیمی enable_password/enable_email/enable_phone/enable_otp وابسته نیستند و مستقیماً از login_style پیروی می‌کنند.
* پرچم‌های قدیمی از فهرست ذخیرهٔ صفحهٔ «تنظیمات ورود» حذف شدند تا دیگر روی صفر بازنویسی نشوند.

= 1.3.4.4.9 =
* نام بخش به «تنظیمات ظاهری و فرم ساز» تغییر کرد.
* رفع باگ اصلی: انتخاب «رمز عبور / کد پیامکی / هر دو» حالا ذخیره و اعمال می‌شود. پیش‌تر پرچم‌های قدیمی enable_password/enable_otp منبع تصمیم بودند و روی صفر مانده بودند؛ حالا login_style و reg_style تنها مرجع‌اند.
* رفع باگ: فیلدهای ایمیل، رمز عبور و تکرار رمز در فرم ثبت‌نام دوباره نمایش داده می‌شوند (وابستگی به تنظیمات قدیمی حذف شد).
* وقتی هر دو روش فعال است، دو دکمهٔ «رمز عبور / کد پیامکی» داخل فرم نمایش داده می‌شود.
* تقویم شمسی: بازهٔ سال از ۱۳۰۰ تا سال جاری (حداکثر ۱۵۰۰) — پیش‌تر بازهٔ اشتباه ۷۵۰ بود.
* کادرهای راهنما قطعاً خوانا شدند: متن سفید روی زمینهٔ تیره.
* نمونهٔ رنگ بزرگ و حاشیه‌دار برای همهٔ تنظیمات رنگ.
* لینک «ثبت‌نام کنید» همیشه پایین فرم ورود نمایش داده می‌شود.

= 1.3.4.4-beta =
* روش ورود و روش ثبت‌نام به بخش «تنظیمات ورود» منتقل و با یک دکمهٔ ذخیره ادغام شدند؛ دو تنظیم مستقل‌اند (login_style / reg_style): رمز عبور، کد پیامکی، یا هر دو.
* حالت «فقط کد پیامکی» تنها فیلد شمارهٔ موبایل را نشان می‌دهد و تنظیمات فیلدها/ترتیب را نادیده می‌گیرد؛ تنظیمات فیلدها تنها در حالت رمز عبور اعمال می‌شود.
* حذف چهار چک‌باکس پنهان زیر رادیوها و حذف کلید تکراری «فعال بودن ثبت‌نام» از این صفحه.
* فقط سه دکمهٔ ذخیره: «سیستم ورود و ثبت‌نام»، «فیلدها»، «ظاهر فرم».
* انتخاب تصویر با کتابخانهٔ رسانهٔ وردپرس (آپلود/انتخاب) به‌جای وارد کردن نشانی.
* نمونهٔ رنگ کنار هر تنظیم رنگ + توضیح کاربرد هر رنگ.
* رفع خوانایی کادرهای راهنما: زمینهٔ تیره به‌جای نوار روشن با متن روشن.
* نشان برند با تصویر PNG گریفین (assets/img/griffin-icon.png).
* لینک «ثبت‌نام کنید» همیشه پایین فرم ورود نمایش داده می‌شود.
* دکمهٔ «به‌روزرسانی پیش‌نمایش» برای فرم زنده.
* پنل کنترل با طراحی فیگما: زمینهٔ تخت #414478، اکسنت #69E0CD، نشان گریفین طلایی (SVG) و نام برند با فونت نستعلیق.
* ناوبری به شکل قرص (pill) با حالت فعال کامل؛ همهٔ سطوح تخت، بدون گرادیان و بدون نوار موازی.
* تنظیمات فرم بازنویسی شد: رادیوهای روش ورود و روش ثبت‌نام، کلیدهای روشن/خاموش، و فهرست فیلدها.
* سازندهٔ فیلدها: کشیدن و رها کردن برای تغییر ترتیب، افزودن فیلد از کاتالوگ یا فیلد دلخواه، حذف هر فیلد با ✕، و تغییر برچسب/راهنما/اجباری.
* شبکه‌های اجتماعی: شبکهٔ نشان‌ها به‌جای فرم‌های طولانی؛ انتخاب یک نشان، تنظیمات همان سرویس را باز می‌کند. هاور هر نشان با رنگ برند همان سرویس درخشش و بزرگ‌نمایی دارد.
* رفع باگ: بستن نادرست IIFE با (Query) باعث می‌شد هیچ اسکریپت پیشخوان اجرا نشود.
* رفع باگ: قرار گرفتن کارت‌ها داخل جدول باعث می‌شد مرورگر آن‌ها را از ستون اصلی بیرون بیندازد.
* موبایل: کشوی سایدبار (همبرگر) با پردهٔ تیره، بستن با Escape و کلیک روی پرده.

= 1.3.4.4 =
* قالب‌های آماده حذف شدند؛ همه‌چیز با توکن‌های طراحی کنترل می‌شود: رنگ، فونت، اندازه، گردی، فاصله، پس‌زمینه و تصویر.
* «تنظیمات فرم» بازنویسی شد: سازندهٔ بصری فیلدها با کشیدن‌ورهاکردن، ترتیب دلخواه، برچسب و placeholder اختصاصی، نصف/تمام عرض، فیلد سفارشی و اجباری‌بودن هر فیلد.
* چهار پریست رنگ (کلاسیک، گلَس، مینیمال، گرادیان) به‌عنوان مجموعه توکن، نه قالب.
* پیش‌نمایش زندهٔ فرم داخل تنظیمات (فقط یک iframe سبک برای خود فرم).
* تشخیص خودکار ورود: کلیک در فاز capture، پشتیبانی از نوار پایین موبایل، data-href و آیکون‌های شبکه‌های اجتماعی.
* پوستهٔ پنل مدیریت: منوی همبرگری موبایل، سایدبار ثابت، کارت‌های یکدست؛ هیچ عنصری از صفحه بیرون نمی‌زند.
* سوییچ‌ها با هندسهٔ فلکس (بدون absolute) تا در RTL/LTR و هر قالبی سالم بمانند.
* مدیریت سفارش‌ها: جست‌وجو، فیلتر وضعیت، جزئیات، تغییر وضعیت و حذف؛ سازگار با HPOS.
* اشتراک و پرو: قفل محتوا بر اساس سطح اشتراک، فایل‌های دانلودی و محصولات ووکامرس.
* برداشت از کیف پول با تأیید ادمین.
* پیام‌رسان‌ها: تلگرام، بله، ایتا، روبیکا، سروش، واتساپ کلود + SMTP کامل.
* رفع خطای ذخیرهٔ تنظیمات که با ذخیرهٔ یک بخش، سوییچ‌های بخش‌های دیگر را خاموش می‌کرد.
= 1.3.4.2 =
* Fixed: manually linked login/dashboard URLs returned 404 — route detection now works from the request path itself, even when WordPress rewrite rules are not flushed (uploading an update never runs the activation hook; rules now auto-refresh when slugs change).
* New: "نام‌های دیگر صفحه ورود" setting in تنظیمات اتصال — common aliases (login, signin, register, signup) resolve to the login page automatically and never hijack real pages.
* Fixed: standalone dashboard ("صفحه جداگانه") now reliably wins over any conflicting page/permalink, because the rewrite rules are flushed automatically.
* Fixed: admin orders section is exception-safe — unknown WooCommerce/HPOS query args no longer fatal the page; order-number search uses a direct wc_get_order() lookup (HPOS-safe).
* Fixed: site-wide order count and total always read 0 in reports (wc_get_orders paginate returns total_orders, not total).
* Fixed: ?mode=register on the standalone login route was ignored; register_url() now lands on the registration form.

= 1.3.4.1 =
* Fixed: admin dashboard actions redirected to overview because sanitize_key() stripped hyphens from view names (a-orders → aorders). All admin actions now return to their own section.
* Fixed: the on-hold order filter was corrupted by sanitize_key(); status filters preserve hyphens now.
* New: full order management in the dashboard admin — list with search + status filters, order detail with items and totals, status change (confirm) and delete-to-trash, WooCommerce-compatible.
* New: subscription content locking by level — per post/page/product metabox (pro/premium/vip), the_content lock, [griffin_lock plan="..."] shortcode, and WooCommerce downloadable files filtered for users without the required plan.
* Fixed: mobile bottom-nav login buttons now work even when the theme calls preventDefault() on clicks (capture-phase activation + data-href support).
* Fixed: popup modal is printed whenever popup mode is on (not only when auto-detect is on), so floating buttons and popup shortcodes always work.
* Fixed: WP-admin drawer could leave a visible sliver on screen; it now slides fully off-screen in RTL and LTR and closes with Escape. Dashboard drawer geometry unified.
* Fixed: embedded dashboard icons no longer inherit theme scaling.
* Changed: form settings consolidated into a new "تنظیمات فرم" page — template picker (4 templates, desktop + mobile radio cards), login/registration method radios, field toggles with required checkboxes, custom fields, colors, texts and custom CSS.
* Changed: auto-connection settings moved to "تنظیمات اتصال" with clearer descriptions; the downloads section toggle now actually hides the downloads section.
* Improved: wishlist heart is now a small icon-only button next to add-to-cart, plus a corner heart on catalog cards.
=== Griffin Login ===
Contributors: webleap
Tags: login, register, otp, social-login, apple, dashboard, rtl, persian
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 1.3.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

سامانه ماژولار ورود، ثبت‌نام، رمز یک‌بارمصرف و داشبورد فارسی کاربر و مدیر برای وردپرس.

== توضیح ==

Griffin Login یک افزونه کامل احراز هویت فارسی (RTL) است:

* صفحه ورود و ثبت‌نام مستقل بدون سربرگ و پابرگ قالب
* ۱۱ قالب آماده با پیش‌نمایش زنده در پیشخوان
* ورود با رمز عبور، ایمیل، نام کاربری یا شماره موبایل
* ثبت‌نام مستقل از تنظیم ثبت‌نام وردپرس
* رمز یک‌بارمصرف پیامکی (کاوه‌نگار، ملی‌پیامک، IPPanel، API اختصاصی)
* ورود اجتماعی: Google، Apple، GitHub، Microsoft
* تشخیص خودکار حالت روشن/تیره دستگاه + کلید دستی
* تشخیص و اتصال خودکار دکمه‌های ورود قالب (پاپ‌آپ یا انتقال)
* داشبورد فارسی کاربر و مدیر، مستقل از قالب سایت

== نصب ==

1. فایل ZIP را از «افزونه‌ها → افزودن → بارگذاری افزونه» نصب و فعال کنید.
2. از منوی «Griffin Login → قالب‌ها و ظاهر» قالب دلخواه را انتخاب کنید.
3. در «تنظیمات ورود» روش‌های ورود و نقش کاربران جدید را مشخص کنید.
4. برای اتصال دکمه‌های ورود قالب، «اتصال خودکار» را فعال کنید.

نشانی صفحه ورود: /griffin-login/
نشانی داشبورد: /dashboard/

== شورت‌کدها ==

* [griffin_login] — فرم کامل ورود و ثبت‌نام
* [griffin_login mode="login"] — فقط ورود
* [griffin_register] — فقط ثبت‌نام
* [griffin_login style="aurora"] — قالب مشخص
* [griffin_login_popup text="ورود"] — دکمه پاپ‌آپ
* [griffin_login_button style="link" text="حساب من"] — لینک ورود

== قالب‌ها ==

classic, aurora, glass, gradient, minimal, soft, dark, neon, borderless, split, compact

== ورود با اپل ==

1. در Apple Developer یک App ID با قابلیت Sign in with Apple بسازید.
2. Services ID بسازید و Return URL را روی `https://example.com/griffin-oauth/apple/` تنظیم کنید.
3. یک Key از نوع Sign in with Apple بسازید و فایل `.p8` را دانلود کنید.
4. Team ID، Key ID، Services ID و محتوای فایل p8 را در تنظیمات وارد کنید.

Client Secret به‌صورت خودکار (JWT با امضای ES256) ساخته و کش می‌شود.

== حریم خصوصی و داده‌ها ==

* شماره موبایل در متای کاربر `griffin_phone` ذخیره می‌شود.
* تیکت‌ها، تراکنش‌های کیف پول و درخواست‌های همکاری در جدول‌های `wp_griffin_*` نگهداری می‌شوند.
* کد یک‌بارمصرف فقط به‌صورت هش ذخیره می‌شود و پس از مصرف حذف می‌گردد.

== تغییرات ==

= 1.3.4 =
* رفع اشکال مهم: ذخیرهٔ یک فرم در «تنظیمات ورود» بقیهٔ فرم‌های همان صفحه را خاموش می‌کرد — هر فرم حالا فقط کلیدهای خودش را ذخیره می‌کند.
* تشخیص خودکار دکمه‌های ورود بازنویسی شد: منوی پایین موبایل، لینک‌های login-2/my-account-2، پاپ‌آپ‌های المنتور و متن‌های فارسی بیشتر؛ اسکریپت تشخیص حالا در همهٔ صفحات اجرا می‌شود.
* سوییچ‌ها با مکانیزم flex بازنویسی شدند؛ دستگیره در RTL، LTR و موبایل هیچ‌وقت از ریل بیرون نمی‌زند.
* پنل کنترل جدید با سایدبار، لوگوی Griffin و گروه‌بندی بخش‌ها؛ در موبایل کشوی همبرگری.
* درگاه ایمیل (SMTP) و کانال‌های پیام‌رسان: تلگرام، بله، ایتا، روبیکا، سروش و واتساپ + آینهٔ کد OTP.
* درگاه‌های پرداخت: اسنپ‌پی، دیجی‌پی، ترب‌پی، سلام‌پی، تکنوپی، تارا و آژکیوم.
* سامانه اشتراک/کاربر ویژه (Pro) با شورت‌کد [griffin_pro] و قفل محصولات ویژه در ووکامرس.
* کیف پول: درخواست برداشت با تأیید مدیر.
* علاقه‌مندی‌ها: قلب روی کارت همهٔ محصولات، برگهٔ /wishlist/ خودکار، مسیر REST، شورت‌کد شمارندهٔ هدر، بازگشت درست مهمان پس از ورود.
* برندسازی: Facebook → Meta و Twitter → X؛ تنظیمات مستقل فرم ثبت‌نام؛ پاپ‌آپ مرکزی؛ مقاوم‌سازی داشبورد داخل قالب و موبایل.

= 1.3.3 =
* رفع دو خطای مرگبار: بخش «تخفیف‌ها» در داشبورد کاربر و «تعریف کد تخفیف» در پنل مدیر (فراخوانی تابع ناموجود wc_get_coupons).
* بازنویسی تشخیص خودکار دکمه‌های ورود برای قالب‌های رایج (کلاس/شناسه/aria-label/دکمه‌های مودال/AJAX).
* داشبورد هماهنگ با فرم ورود (رنگ، تم و گردی گوشه از تنظیمات فرم).
* امکان نمایش داشبورد داخل قالب سایت (با هدر و فوتر) یا مستقل.
* منوی همبرگری و کشوی موبایل + اصلاح جدول‌ها و فرم‌ها در موبایل.
* ۱۲ قالب با چیدمان واقعاً متفاوت؛ هر قالب سه پیش‌نمایش (دسکتاپ/موبایل/تیره).
* سیاست رمز عبور (طول، حرف بزرگ/کوچک، عدد، کاراکتر ویژه، شبیه نبودن به نام کاربری) و نوار قدرت رمز.
* نام کاربری راست‌به‌چپ برای فارسی.
* کد ملی با اعتبارسنجی، تاریخ تولد شمسی، کد کشور و محدودیت کشور، فیلدهای سفارشی و ترتیب فیلدها.
* هشت سرویس ورود اجتماعی تازه (Facebook، X، LinkedIn، Yahoo، Discord، Reddit، Twitch، WordPress).
* فهرست کدهای پیامکی ارسال‌شده، CSS اختصاصی، بازیابی رمز با کد پیامکی.

= 1.3.2 =
* رفع خطای مرگبار سایت: فایل ویجت المنتور از بسته حذف شده بود ولی هنوز بارگذاری می‌شد. ویجت المنتور فعلاً کامل حذف شد و همه require‌ها با file_exists/class_exists محافظت شدند.

= 1.3.1 =
* بازنویسی کامل صفحه ورود: قالب مستقل بدون سربرگ/پابرگ سایت و مسیر اختصاصی.
* ۱۱ قالب واقعی (شامل قالب آرورا) با گالری انتخاب در پیشخوان.
* داشبورد فارسی کاربر (۱۱ بخش) و مدیر (۱۱ بخش).
* افزودن ورود با Apple (ES256 + form_post).
* رفع تشخیص تم دستگاه و افزودن کلید تغییر حالت.
* بازنویسی تشخیص دکمه‌های ورود قالب (پاپ‌آپ/انتقال/منو/دکمه شناور).
* جداسازی فرم‌های ورود و ثبت‌نام و شورت‌کد مستقل ثبت‌نام.
* رفع پاک‌شدن تنظیمات صفحات دیگر هنگام ذخیره.
* رفع خطای قلاب `wp_register` و محدودیت ثبت‌نام وردپرس.
* جدول‌های تیکت، کیف پول، همکاری و طرح‌ها.

= 1.3.0 =
* شورت‌کد پاپ‌آپ، ویجت المنتور، بازیابی رمز، رنگ‌بندی و حالت تیره خودکار.

= 1.0.0 =
* نخستین نسخه.