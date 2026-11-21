<?php
declare(strict_types=1);
namespace Fandoogh\Support;
defined('ABSPATH') || exit;

final class Webhook
{
    public function boot(): void
    {
        add_action('rest_api_init', function (): void {
            register_rest_route('fa-support/v1', '/webhook', ['methods' => 'POST', 'permission_callback' => [$this, 'authorize'], 'callback' => [$this, 'receive']]);
        });
    }

    public function authorize(\WP_REST_Request $request): bool
    {
        $settings = Settings::get();
        $secret = (string) ($settings['webhook_secret'] ?? '');
        $received = $request->get_header('x-telegram-bot-api-secret-token') ?: $request->get_param('secret');
        return !empty($settings['enabled']) && strlen($secret) >= 32 && is_string($received) && hash_equals($secret, $received);
    }

    public static function allowed(array $message, array $settings): bool
    {
        if (!is_scalar($message['chat']['id'] ?? null) || !is_scalar($message['from']['id'] ?? null)) return false;
        $chats = array_map('strval', (array) ($settings['admin_ids'] ?? []));
        $senders = array_map('strval', (array) ($settings['admin_user_ids'] ?? []));
        return in_array((string) ($message['chat']['id'] ?? ''), $chats, true) && in_array((string) ($message['from']['id'] ?? ''), $senders, true);
    }

    public static function matches(array $routes, string $provider, string $chat, string $message, string $bot = ''): bool
    {
        foreach ($routes as $route) {
            if (is_array($route) && ($route['provider'] ?? '') === $provider && ($bot === '' || ($route['bot_id'] ?? '') === $bot) && (string) ($route['chat_id'] ?? '') === $chat && (string) ($route['message_id'] ?? '') === $message) return true;
        }
        return false;
    }

    public function receive(\WP_REST_Request $request): \WP_REST_Response
    {
        $update = $request->get_json_params();
        $settings = Settings::get();
        $provider = (string) ($settings['provider'] ?? 'bale');
        $message = is_array($update) && is_array($update['message'] ?? null) ? $update['message'] : [];
        $updateId = is_array($update) ? ($update['update_id'] ?? null) : null;
        if (!is_scalar($updateId) || !preg_match('/^\d{1,20}$/', (string) $updateId) || !$message) return new \WP_REST_Response(['ok' => true]);
        if (!is_array($message['chat'] ?? null) || !is_array($message['from'] ?? null) || (isset($message['reply_to_message']) && !is_array($message['reply_to_message']))) return new \WP_REST_Response(['ok' => true]);
        if (!is_scalar($message['chat']['id'] ?? null) || !is_scalar($message['from']['id'] ?? null) || (isset($message['reply_to_message']['message_id']) && !is_scalar($message['reply_to_message']['message_id']))) return new \WP_REST_Response(['ok' => true]);
        $dedupe = 'fa_support_webhook_' . hash('sha256', $provider . ':' . hash('sha256', (string) ($settings['token'] ?? '')) . ':' . (string) $updateId);
        if (get_transient($dedupe)) return new \WP_REST_Response(['ok' => true]);
        $lock = $dedupe . '_lock';
        if (!add_option($lock, time(), '', false)) {
            if ((int) get_option($lock) < time() - 120) delete_option($lock);
            return new \WP_REST_Response(['ok' => false], 503);
        }
        try {
            $text = isset($message['text']) && is_string($message['text']) ? sanitize_textarea_field($message['text']) : '';
            if (strlen($text) > 16000) $text = '';
            if (preg_match('/^\/order(?:@[a-zA-Z0-9_]+)?(?:\s|$)/', $text)) {
                if (($message['chat']['type'] ?? '') === 'private') Orders::lookup($text, (string) ($message['chat']['id'] ?? ''));
            } elseif ($text !== '' && self::allowed($message, $settings) && !empty($message['reply_to_message']['message_id'])) {
                if (!$this->reply($message, $text, $provider)) return new \WP_REST_Response(['ok' => false], 503);
            } elseif ($text !== '' && ($message['chat']['type'] ?? '') === 'private' && empty($message['from']['is_bot'])) {
                $chat = (string) $message['chat']['id'];
                if (str_starts_with($text, '/')) {
                    Messaging::send(__('پیام خود را برای پشتیبانی بنویسید. پیگیری سفارش: /order شماره‌سفارش کلید‌سفارش ایمیل — اطلاعات سفارش را فقط در گفت‌وگوی خصوصی وارد کنید.', 'fandoogh'), $chat);
                } elseif (!self::allowed($message, $settings)) {
                    $rate = 'fa_support_bot_rate_' . hash('sha256', $provider . ':' . $chat);
                    if (!get_transient($rate)) {
                        $id = Entries::create('chat', ['message' => $text, 'bot_chat_id' => $chat, 'bot_provider' => $provider, 'bot_id' => hash('sha256', (string) $settings['token'])], 0);
                        if (is_wp_error($id)) return new \WP_REST_Response(['ok' => false], 503);
                        set_transient($rate, 1, 5);
                        Entries::notify($id);
                    }
                }
            }
            set_transient($dedupe, 1, DAY_IN_SECONDS);
        } finally { delete_option($lock); }
        return new \WP_REST_Response(['ok' => true]);
    }

    private function reply(array $message, string $text, string $provider): bool
    {
        // Exact indexed route first, then verify the complete tuple.
        $bot = hash('sha256', (string) (Settings::get()['token'] ?? ''));
        $routeKey = hash('sha256', $provider . ':' . $bot . ':' . (string) $message['chat']['id'] . ':' . (string) $message['reply_to_message']['message_id']);
        $ids = get_posts(['post_type' => 'fa_support_entry', 'post_status' => 'private', 'fields' => 'ids', 'posts_per_page' => 2, 'meta_key' => '_fa_support_route_key', 'meta_value' => $routeKey]);
        foreach ($ids as $id) {
            if (!self::matches((array) get_post_meta($id, '_fa_support_routes', true), $provider, (string) $message['chat']['id'], (string) $message['reply_to_message']['message_id'], $bot)) continue;
            $kind = get_post_meta($id, '_fa_support_kind', true);
            if ($kind === 'chat') {
                $user = (int) get_post_meta($id, '_fa_support_user', true);
                if ($user <= 0) {
                    $source = (array) get_post_meta($id, '_fa_support_payload', true);
                    $destination = (string) ($source['bot_chat_id'] ?? '');
                    if (($source['bot_provider'] ?? '') !== $provider || ($source['bot_id'] ?? '') !== $bot || !preg_match('/^[1-9][0-9]{0,19}$/', $destination)) return true;
                    $sent = Messaging::send($text, $destination);
                    if (is_wp_error($sent)) return false;
                }
                $reply = Entries::create('chat', ['message' => $text, 'reply_to' => (int) $id], $user);
                if (is_wp_error($reply)) return false;
                update_post_meta($reply, '_fa_support_sender', 'admin');
                update_post_meta($reply, '_fa_support_delivery', 'not_required');
            } else {
                add_post_meta($id, '_fa_support_admin_note', ['text' => $text, 'time' => time()]);
            }
            return true;
        }
        return true;
    }
}
