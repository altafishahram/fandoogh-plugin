# نقشه معماری Fandoogh Framework

## هدف سند

این سند نقشه سطح بالای قابلیت‌ها، محل پیاده‌سازی و مرز مسئولیت‌ها را ثبت می‌کند تا توسعه بعدی بدون حذف یا تکرار قابلیت‌های موجود انجام شود. این سند جایگزین بررسی کد هر قابلیت نیست.

## نقشه قابلیت‌ها و نقاط ورود

| قابلیت | پیاده‌سازی اصلی | نقاط اتصال شناخته‌شده |
|---|---|---|
| توضیحات دسته محصول | `modules/description` | مدیریت، Frontend، شورت‌کد/Widget و Repository/Service/Renderer |
| ویدئوی دسته محصول | `modules/video` | مدیریت، پوستر، گالری و Dynamic Tags |
| FAQ دسته محصول | `modules/faq` | مدیریت، خروجی Frontend و FAQ Schema |
| FAQ محصول | `modules/faq/Product*` | مدیریت محصول، Frontend، شورت‌کد و Product FAQ Tag/Schema |
| پاسخ شاخص محصول | `modules/faq/Product*` | داده و خروجی محصول، شورت‌کد و Dynamic Tag |
| مگامنو | `modules/mega-menu` | Admin، Frontend، Renderer، Repository، Service، دسکتاپ، موبایل، شورت‌کد و Elementor Widget |
| نظرات | `modules/reviews` | Admin، AJAX عمومی، RateLimiter، Cache، Sync، Renderer و Viewها |
| مشتریان | `app/Customers` | Post Type، Taxonomy، MetaBoxes، Repository، Service، Renderer، Shortcodes و Dynamic Tags |
| پروژه‌ها | `app/Projects` | Post Type، Taxonomy، MetaBoxes، Repository، Service، Renderer و Shortcodes |
| قیمت همکاری | `app/CRM/PartnerPricing` | Access، Admin، Pricing، Display و Widget |
| پوسته پنل | `app/AdminTheme` | Schema، Sanitizer، Repository، Manager و CSS Generator |
| Elementor | `app/Elementor` | Support، Widgets، DynamicTags، Categories و Tags |

## جریان راه‌اندازی

1. فایل `fandoogh-core.php` ثابت‌های مسیر و نسخه را تعریف می‌کند.
2. Autoloader ثبت و فایل‌های پایه موردنیاز بارگذاری می‌شوند.
3. Activation و Deactivation Hookها به کلاس‌های Core متصل می‌شوند.
4. در Hook مربوط به `init`، نمونه Application ساخته می‌شود.
5. Application ابتدا Migration و Cleanup را راه‌اندازی می‌کند.
6. Managerها وضعیت ماژول‌ها را می‌خوانند و ماژول‌های فعال Boot می‌شوند.
7. Elementor Integration با وضعیت ماژول‌ها راه‌اندازی می‌شود.

## مدیریت ماژول‌ها

- `config/modules.php`: وضعیت پیش‌فرض ماژول‌ها.
- `config/module-registry.php`: مشخصات نمایشی ماژول‌ها.
- `app/Managers/ModuleManager.php`: خواندن، همگام‌سازی و ذخیره وضعیت.
- `app/Core/Application.php`: نگاشت کلید ماژول به کلاس Boot.

هنگام افزودن یا حذف قابلیت، تنظیم پیش‌فرض، Registry، نگاشت Boot و تست/مستندات باید بررسی شوند. برای ماژول‌هایی که چند قابلیت را در یک کلاس راه‌اندازی می‌کنند، استقلال تنظیمات باید در منطق Boot نیز رعایت شود.

## مرزهای مهم برای تغییرات آینده

- مگامنو را به‌عنوان زیرسیستم مستقل حفظ کنید؛ مسیرهای دسکتاپ و موبایل هر دو بخشی از قابلیت‌اند.
- FAQ دسته و FAQ محصول را بدون بررسی وابستگی‌ها ادغام یا تفکیک نکنید.
- پوسته پنل از ظاهر Frontend فروشگاه مستقل است.
- قیمت همکاری داده و قیمت شخصی‌سازی‌شده تولید می‌کند؛ هر تغییر باید اثر کش، Cart، Checkout و نمایش قیمت را بررسی کند.
- Reviews از مسیر مستقل خود استفاده می‌کند و باید روی فایل‌سیستم case-sensitive آزمایش شود.
- Dynamic Tagها قرارداد نوع داده و دسته Elementor دارند؛ Text، URL، Image، Media و Gallery نباید بدون بررسی یک دسته مشترک بگیرند.
- داده‌های مشتریان، پروژه‌ها، نظرات و متای دسته‌ها باید در Migration و Uninstall با حفظ مالکیت داده مدیریت شوند.

## چک‌لیست تغییر هر قابلیت

- [ ] نقاط ورود Admin، Frontend، AJAX، Shortcode و Elementor شناسایی شدند.
- [ ] کلیدهای Option و Meta و Migration بررسی شدند.
- [ ] کنترل Capability و Nonce برای هر عملیات بررسی شد.
- [ ] ورودی‌ها validate/sanitize و خروجی‌ها escape شدند.
- [ ] کش و داده‌های وابسته به کاربر بررسی شدند.
- [ ] وضعیت ماژول غیرفعال و فعال آزمایش شد.
- [ ] سازگاری موبایل، RTL و دسترس‌پذیری بررسی شد.
- [ ] آزمون خودکار و Smoke Test واقعی اجرا شد.
- [ ] راهنمای کاربر، توسعه و Changelog به‌روز شدند.
