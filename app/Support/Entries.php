<?php
declare(strict_types=1);
namespace Fandoogh\Support;
defined('ABSPATH') || exit;

final class Entries
{
    public function boot(): void
    {
        add_action('init', [$this, 'register']);
        add_action('add_meta_boxes_fa_support_entry', [$this, 'boxes']);
        add_action('save_post_fa_support_entry', [$this, 'save']);
        add_filter('manage_fa_support_entry_posts_columns', [$this, 'columns']);
        add_action('manage_fa_support_entry_posts_custom_column', [$this, 'column'], 10, 2);
    }

    public function register(): void
    {
        register_post_type('fa_support_entry', [
            'labels' => ['name' => 'صندوق درخواست‌ها', 'singular_name' => 'درخواست', 'edit_item' => 'رسیدگی به درخواست', 'search_items' => 'جست‌وجوی درخواست‌ها'],
            'public' => false, 'show_ui' => true, 'show_in_menu' => 'fa', 'show_in_rest' => false,
            'supports' => ['title'], 'capability_type' => 'post', 'map_meta_cap' => false,
            'capabilities' => self::capabilities(false),
        ]);
    }

    public static function capabilities(bool $create = true): array
    {
        $caps = [];
        foreach (['edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts'] as $cap) $caps[$cap] = 'manage_options';
        $caps['create_posts'] = $create ? 'manage_options' : 'do_not_allow';
        return $caps;
    }

    public static function create(string $kind, array $payload, int $userId = 0): int|\WP_Error
    {
        if (!in_array($kind, ['form', 'chat', 'order'], true) || $userId < 0) return new \WP_Error('invalid_entry', 'نوع درخواست معتبر نیست.');
        // Recursive plain text bounds protect storage and all downstream notifications.
        $clean = self::clean($payload);
        $title = match ($kind) { 'form' => 'فرم: ' . ($clean['form_name'] ?? 'درخواست'), 'chat' => 'پیام پشتیبانی کاربر #' . $userId, default => 'اعلان سفارش #' . ($clean['order_id'] ?? '') };
        $id = wp_insert_post(['post_type' => 'fa_support_entry', 'post_status' => 'private', 'post_title' => Forms\Schema::truncate($title, 0, 180), 'post_author' => $userId], true);
        if (is_wp_error($id)) return $id;
        if (!$id) return new \WP_Error('entry_failed', 'ذخیره درخواست انجام نشد.');
        $values = ['_fa_support_kind' => $kind, '_fa_support_payload' => $clean, '_fa_support_user' => $userId, '_fa_support_sender' => 'user', '_fa_support_status' => 'new', '_fa_support_delivery' => 'pending'];
        foreach ($values as $key => $value) {
            if (update_post_meta((int) $id, $key, $value) === false) {
                wp_delete_post((int) $id, true);
                return new \WP_Error('entry_failed', 'ذخیره درخواست انجام نشد.');
            }
        }
        return (int) $id;
    }

    private static function clean(array $payload, int $depth = 0): array
    {
        if ($depth > 3) return [];
        $out = [];
        foreach (array_slice($payload, 0, 60, true) as $key => $value) {
            $safeKey = is_int($key) ? $key : Forms\Schema::truncate(sanitize_text_field((string) $key), 0, 240);
            if (is_array($value)) $out[$safeKey] = self::clean($value, $depth + 1);
            elseif (is_scalar($value)) $out[$safeKey] = Forms\Schema::truncate(sanitize_textarea_field((string) $value), 0, 6000);
        }
        return $out;
    }

    public static function notify(int $id): void
    {
        if (get_post_type($id) !== 'fa_support_entry') return;
        $settings = Settings::get();
        if (!empty($settings['email']) && !get_post_meta($id, '_fa_support_email_sent', true)) {
            $payload = get_post_meta($id, '_fa_support_payload', true);
            $body = "درخواست جدید در فندق\n\n" . self::text(is_array($payload) ? $payload : []) . "\n\n" . admin_url('post.php?post=' . $id . '&action=edit');
            $sent = wp_mail($settings['email'], 'درخواست جدید فندق #' . $id, $body);
            update_post_meta($id, '_fa_support_email_sent', $sent ? 'yes' : '');
            update_post_meta($id, '_fa_support_email_status', $sent ? 'accepted' : 'failed');
        }
        Queue::enqueue($id);
    }

    public static function text(array $payload): string
    {
        $lines = [];
        foreach ($payload as $key => $value) $lines[] = (string) $key . ': ' . (is_array($value) ? "\n" . self::text($value) : (string) $value);
        return implode("\n", $lines);
    }

    public function boxes(): void
    {
        add_meta_box('fa-support-details', 'اطلاعات و رسیدگی', [$this, 'details'], 'fa_support_entry', 'normal', 'high');
    }

    public function details(\WP_Post $post): void
    {
        if (!current_user_can('manage_options')) return;
        $data = get_post_meta($post->ID, '_fa_support_payload', true);
        wp_nonce_field('fa_support_entry', 'fa_support_entry_nonce');
        echo '<div dir="rtl"><pre style="white-space:pre-wrap;overflow-wrap:anywhere">' . esc_html(self::text(is_array($data) ? $data : [])) . '</pre>';
        echo '<p>نوع: ' . esc_html((string) get_post_meta($post->ID, '_fa_support_kind', true)) . ' — تحویل پیام‌رسان: ' . esc_html((string) get_post_meta($post->ID, '_fa_support_delivery', true)) . '</p>';
        $error = (string) get_post_meta($post->ID, '_fa_support_last_error', true);
        if ($error !== '') echo '<p>' . esc_html($error) . '</p>';
        foreach (get_post_meta($post->ID, '_fa_support_admin_note', false) as $note) {
            if (is_array($note)) echo '<p><strong>پاسخ پشتیبان از بات:</strong> ' . esc_html((string) ($note['text'] ?? '')) . '</p>';
        }
        $status = get_post_meta($post->ID, '_fa_support_status', true) ?: 'new';
        echo '<label>وضعیت رسیدگی <select name="fa_support_status">';
        foreach (['new' => 'جدید', 'in_progress' => 'در حال رسیدگی', 'closed' => 'بسته‌شده'] as $key => $label) echo '<option value="' . esc_attr($key) . '" ' . selected($status, $key, false) . '>' . esc_html($label) . '</option>';
        echo '</select></label><p><label>یادداشت داخلی<br><textarea class="large-text" name="fa_support_note" rows="4">' . esc_textarea((string) get_post_meta($post->ID, '_fa_support_note', true)) . '</textarea></label></p>';
        echo '<p><label><input type="checkbox" name="fa_support_retry" value="1"> تلاش مجدد برای اعلان ناموفق یا مانده در صف هنگام ذخیره</label></p></div>';
    }

    public function save(int $id): void
    {
        if (!current_user_can('manage_options') || wp_is_post_revision($id) || wp_is_post_autosave($id)) return;
        $nonce = $_POST['fa_support_entry_nonce'] ?? '';
        if (!is_string($nonce) || !wp_verify_nonce(sanitize_text_field(wp_unslash($nonce)), 'fa_support_entry')) return;
        $status = $_POST['fa_support_status'] ?? '';
        if (is_string($status) && in_array($status, ['new', 'in_progress', 'closed'], true)) update_post_meta($id, '_fa_support_status', $status);
        $note = $_POST['fa_support_note'] ?? '';
        if (is_string($note)) update_post_meta($id, '_fa_support_note', Forms\Schema::truncate(sanitize_textarea_field(wp_unslash($note)), 0, 6000));
        if (!empty($_POST['fa_support_retry']) && (in_array(get_post_meta($id, '_fa_support_delivery', true), ['failed', 'disabled', 'pending'], true) || get_post_meta($id, '_fa_support_email_status', true) === 'failed')) {
            delete_post_meta($id, '_fa_support_attempts');
            self::notify($id);
        }
    }

    public function columns(array $columns): array
    {
        $columns['fa_kind'] = 'نوع'; $columns['fa_status'] = 'رسیدگی'; $columns['fa_delivery'] = 'تحویل';
        return $columns;
    }

    public function column(string $column, int $id): void
    {
        $key = ['fa_kind' => '_fa_support_kind', 'fa_status' => '_fa_support_status', 'fa_delivery' => '_fa_support_delivery'][$column] ?? '';
        if ($key !== '') {
            $value = (string) get_post_meta($id, $key, true);
            $labels = ['form' => 'فرم', 'chat' => 'چت', 'order' => 'سفارش', 'new' => 'جدید', 'in_progress' => 'در حال رسیدگی', 'closed' => 'بسته‌شده', 'pending' => 'در صف', 'sent' => 'ارسال‌شده', 'failed' => 'ناموفق', 'disabled' => 'غیرفعال', 'not_required' => 'نیاز ندارد'];
            echo esc_html($labels[$value] ?? $value);
        }
    }
}
