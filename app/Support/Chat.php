<?php
declare(strict_types=1);
namespace Fandoogh\Support;
defined('ABSPATH') || exit;

final class Chat
{
    public function boot(): void
    {
        add_shortcode('fa_support_chat', [$this, 'render']);
        add_action('wp_ajax_fa_support_send', [$this, 'send']);
        add_action('wp_ajax_fa_support_poll', [$this, 'poll']);
        add_action('init', static function (): void {
            add_rewrite_endpoint('fandoogh-support', EP_ROOT | EP_PAGES);
            if (get_option('fa_support_endpoint_version') !== '1') {
                flush_rewrite_rules(false);
                update_option('fa_support_endpoint_version', '1', false);
            }
        });
        add_filter('woocommerce_account_menu_items', static function (array $items): array { $items['fandoogh-support'] = __('پشتیبانی', 'fandoogh'); return $items; });
        add_action('woocommerce_account_fandoogh-support_endpoint', function (): void { echo $this->render(); });
    }

    public function render(): string
    {
        if (!is_user_logged_in()) return '<p>' . esc_html__('برای ارسال پیام وارد حساب کاربری شوید.', 'fandoogh') . '</p>';
        wp_enqueue_script('fa-support-chat', FA_URL . 'assets/frontend/js/support-chat.js', [], FA_VERSION, true);
        wp_enqueue_style('fa-support-chat', FA_URL . 'assets/frontend/css/support-chat.css', [], FA_VERSION);
        return '<section class="fa-support-chat" data-url="' . esc_url(admin_url('admin-ajax.php')) . '" data-nonce="' . esc_attr(wp_create_nonce('fa_support_chat')) . '"><div class="fa-support-messages" role="log" aria-live="polite"></div><form><label>' . esc_html__('پیام به پشتیبانی', 'fandoogh') . '<textarea name="message" maxlength="4000" required></textarea></label><button type="submit">' . esc_html__('ارسال', 'fandoogh') . '</button></form><p class="fa-support-status" role="status"></p></section>';
    }

    private function authorize(): int
    {
        if (!is_user_logged_in()) wp_send_json_error(['message' => 'Unauthorized'], 401);
        check_ajax_referer('fa_support_chat', 'nonce');
        return get_current_user_id();
    }

    public function send(): void
    {
        $user = $this->authorize();
        $text = isset($_POST['message']) && is_string($_POST['message']) ? sanitize_textarea_field(wp_unslash($_POST['message'])) : '';
        if ($text === '' || strlen($text) > 16000 || preg_match_all('/./us', $text) > 4000) wp_send_json_error(['message' => __('پیام معتبر نیست.', 'fandoogh')], 400);
        $key = 'fa_support_rate_' . $user;
        if (get_transient($key)) wp_send_json_error(['message' => __('چند ثانیه صبر کنید.', 'fandoogh')], 429);
        set_transient($key, 1, 5);
        $id = Entries::create('chat', ['message' => $text], $user);
        if (is_wp_error($id)) wp_send_json_error(['message' => __('ذخیره پیام ناموفق بود.', 'fandoogh')], 500);
        Entries::notify($id);
        wp_send_json_success(['id' => $id]);
    }

    public function poll(): void
    {
        $user = $this->authorize();
        $cursor = isset($_POST['cursor']) && is_scalar($_POST['cursor']) ? max(0, (int) $_POST['cursor']) : 0;
        $messages = self::messages($user, $cursor);
        wp_send_json_success(['messages' => $messages, 'cursor' => $messages ? (int) end($messages)['id'] : $cursor]);
    }

    public static function messages(int $user, int $cursor): array
    {
        global $wpdb;
        // Cursor uses immutable IDs and exact user/kind meta; never exposes another conversation.
        $ids = $wpdb->get_col($wpdb->prepare("SELECT p.ID FROM {$wpdb->posts} p WHERE p.post_type = 'fa_support_entry' AND p.post_status = 'private' AND p.ID > %d AND EXISTS (SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id=p.ID AND m.meta_key='_fa_support_user' AND m.meta_value=%s) AND EXISTS (SELECT 1 FROM {$wpdb->postmeta} k WHERE k.post_id=p.ID AND k.meta_key='_fa_support_kind' AND k.meta_value='chat') ORDER BY p.ID ASC LIMIT 50", $cursor, (string) $user));
        return array_map(static function ($id): array {
            $payload = (array) get_post_meta((int) $id, '_fa_support_payload', true);
            return ['id' => (int) $id, 'sender' => get_post_meta((int) $id, '_fa_support_sender', true) === 'admin' ? 'admin' : 'user', 'message' => (string) ($payload['message'] ?? '')];
        }, $ids);
    }
}
