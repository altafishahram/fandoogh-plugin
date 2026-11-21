<?php
declare(strict_types=1);
namespace Fandoogh\Support;
defined('ABSPATH') || exit;

final class Admin
{
    public function boot(): void
    {
        add_action('admin_post_fa_support_settings', [$this, 'save']);
        add_action('admin_post_fa_support_export', [$this, 'export']);
    }

    public function save(): void
    {
        if (!current_user_can('manage_options')) wp_die('دسترسی غیرمجاز', '', ['response' => 403]);
        check_admin_referer('fa_support_settings');
        $raw = $_POST['settings'] ?? [];
        if (!is_array($raw)) wp_die('ورودی نامعتبر', '', ['response' => 400]);
        $settings = Settings::sanitize(wp_unslash($raw));
        update_option('fa_support_settings', $settings, false);
        $notice = 'saved';
        if (isset($_POST['register_webhook'])) {
            $result = Messaging::registerWebhook();
            $notice = is_wp_error($result) ? 'webhook_failed' : 'webhook_saved';
        }
        wp_safe_redirect(add_query_arg(['page' => 'fa-support-forms', 'fa_support_notice' => $notice], admin_url('admin.php')));
        exit;
    }

    public static function render(): void
    {
        if (!current_user_can('manage_options')) return;
        $s = Settings::get();
        $notice = is_string($_GET['fa_support_notice'] ?? null) ? sanitize_key($_GET['fa_support_notice']) : '';
        $messages = ['saved' => 'تنظیمات ذخیره شد.', 'webhook_saved' => 'تنظیمات ذخیره و وب‌هوک ثبت شد.', 'webhook_failed' => 'تنظیمات ذخیره شد، اما ثبت وب‌هوک موفق نبود. توکن، دسترسی اینترنت و HTTPS سایت را بررسی کنید.'];
        ?>
        <header class="fa-admin-welcome"><div><h1 tabindex="-1">فرم‌ها و پشتیبانی</h1><p>فرم مستقل، صندوق درخواست‌ها و پاسخ‌گویی از بله یا تلگرام.</p></div></header>
        <?php if (isset($messages[$notice])) : ?><div class="notice <?php echo $notice === 'webhook_failed' ? 'notice-error' : 'notice-success'; ?>"><p><?php echo esc_html($messages[$notice]); ?></p></div><?php endif; ?>
        <section class="fa-panel"><header><h2>شروع کار</h2></header>
            <p>ابتدا ماژول «فرم‌ها و پشتیبانی» را در بخش CRM فعال کنید. فرم‌ها بدون المنتور پرو کار می‌کنند؛ برای اعلان پیام‌رسان، بات و شناسه گیرندگان را تنظیم کنید.</p>
            <div class="fa-quick-links"><a href="<?php echo esc_url(admin_url('admin.php?page=fa-crm')); ?>">فعال‌سازی ماژول</a><a href="<?php echo esc_url(admin_url('edit.php?post_type=fa_support_form')); ?>">مدیریت فرم‌ها</a><a href="<?php echo esc_url(admin_url('edit.php?post_type=fa_support_entry')); ?>">صندوق درخواست‌ها</a><a href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=fa_support_export'), 'fa_support_export')); ?>">خروجی CSV درخواست‌ها</a></div>
            <p><code dir="ltr">[fa_form id="123"]</code> فرم انتخاب‌شده را نمایش می‌دهد. <code dir="ltr">[fa_support_chat]</code> چت کاربران واردشده است. در فرم المنتور پرو، اقدام «پشتیبانی فندق» را انتخاب کنید.</p>
        </section>
        <section class="fa-panel"><header><h2>تنظیمات اعلان‌ها</h2></header>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="fa_support_settings"><?php wp_nonce_field('fa_support_settings'); ?>
            <table class="form-table"><tbody>
            <tr><th><label for="fa-support-enabled">اعلان پیام‌رسان</label></th><td><input id="fa-support-enabled" type="checkbox" name="settings[enabled]" value="1" <?php checked(!empty($s['enabled'])); ?>></td></tr>
            <tr><th><label for="fa-support-provider">پیام‌رسان</label></th><td><select id="fa-support-provider" name="settings[provider]"><?php foreach (['bale' => 'بله', 'telegram' => 'تلگرام'] as $key => $label) : ?><option value="<?php echo esc_attr($key); ?>" <?php selected($s['provider'], $key); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?></select></td></tr>
            <tr><th><label for="fa-support-token">توکن بات</label></th><td><input autocomplete="new-password" id="fa-support-token" type="password" name="settings[token]" class="regular-text" value=""><p class="description"><?php echo !empty($s['token']) ? 'توکن ذخیره شده است؛ خالی بگذارید تا حفظ شود.' : 'توکن بات را وارد کنید.'; ?> برای تغییر پیام‌رسان، توکن همان پیام‌رسان را وارد و وب‌هوک را دوباره ثبت کنید.</p></td></tr>
            <tr><th><label for="fa-support-admins">گیرندگان اعلان</label></th><td><input dir="ltr" id="fa-support-admins" name="settings[admin_ids]" class="regular-text" value="<?php echo esc_attr(implode(',', $s['admin_ids'])); ?>"><p class="description">شناسه‌های عددی گفت‌وگو، جداشده با کاما. شناسه گروه می‌تواند منفی باشد.</p></td></tr>
            <tr><th><label for="fa-support-senders">پشتیبانان مجاز</label></th><td><input dir="ltr" id="fa-support-senders" name="settings[admin_user_ids]" class="regular-text" value="<?php echo esc_attr(implode(',', $s['admin_user_ids'])); ?>"><p class="description">شناسه شخصی پشتیبانانی که اجازه پاسخ دارند؛ برای گروه، حتماً شناسه اشخاص را مشخص کنید.</p></td></tr>
            <tr><th><label for="fa-support-email">ایمیل اعلان</label></th><td><input dir="ltr" id="fa-support-email" type="email" name="settings[email]" class="regular-text" value="<?php echo esc_attr($s['email']); ?>"><p class="description">خالی = بدون اعلان ایمیلی. تحویل نهایی به تنظیمات ایمیل سایت بستگی دارد.</p></td></tr>
            <tr><th>اعلان سفارش</th><td><label><input type="checkbox" name="settings[order_notifications]" value="1" <?php checked(!empty($s['order_notifications'])); ?>> ارسال سفارش‌های در حال انجام یا تکمیل‌شده</label></td></tr>
            <tr><th>پیگیری سفارش در بات</th><td><label><input type="checkbox" name="settings[bot_order_tracking]" value="1" <?php checked(!empty($s['bot_order_tracking'])); ?>> فعال؛ دریافت وضعیت نیازمند احراز مالکیت سفارش است.</label></td></tr>
            </tbody></table>
            <p><button class="button button-primary" type="submit">ذخیره تنظیمات</button> <button class="button" name="register_webhook" value="1" type="submit">ذخیره و ثبت وب‌هوک</button></p>
            <p>برای دریافت پاسخ، سایت باید HTTPS و مسیر REST قابل دسترسی داشته باشد. ارسال‌ها با WP-Cron انجام می‌شوند؛ در سایت کم‌ترافیک، Cron سرور را تنظیم کنید. این نسخه یک پیام‌رسان فعال در هر زمان دارد.</p>
        </form></section>
        <?php
    }

    public function export(): void
    {
        if (!current_user_can('manage_options')) wp_die('دسترسی غیرمجاز', '', ['response' => 403]);
        check_admin_referer('fa_support_export');
        nocache_headers();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="fandoogh-requests.csv"');
        $stream = fopen('php://output', 'wb');
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, ['id', 'date', 'kind', 'status', 'delivery', 'user_id', 'content']);
        $page = 1;
        do {
            $posts = get_posts(['post_type' => 'fa_support_entry', 'post_status' => 'private', 'posts_per_page' => 100, 'paged' => $page++, 'orderby' => 'ID', 'order' => 'ASC']);
            foreach ($posts as $post) {
                $payload = get_post_meta($post->ID, '_fa_support_payload', true);
                $row = [$post->ID, $post->post_date, get_post_meta($post->ID, '_fa_support_kind', true), get_post_meta($post->ID, '_fa_support_status', true), get_post_meta($post->ID, '_fa_support_delivery', true), get_post_meta($post->ID, '_fa_support_user', true), Entries::text(is_array($payload) ? $payload : [])];
                fputcsv($stream, array_map([self::class, 'csvCell'], $row));
            }
        } while (count($posts) === 100);
        fclose($stream);
        exit;
    }

    public static function csvCell(mixed $value): string
    {
        $text = (string) $value;
        return preg_match('/^[\s]*[=+@-]/u', $text) ? "'" . $text : $text;
    }
}
