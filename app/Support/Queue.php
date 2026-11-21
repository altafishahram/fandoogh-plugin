<?php
declare(strict_types=1);
namespace Fandoogh\Support;
defined('ABSPATH') || exit;

final class Queue
{
    private const HOOK = 'fa_support_deliver_entry';

    public static function boot(): void
    {
        add_action(self::HOOK, [self::class, 'run'], 10, 1);
        add_action('init', [self::class, 'recover'], 20);
    }

    public static function enqueue(int $entryId): void
    {
        if ($entryId < 1 || get_post_type($entryId) !== 'fa_support_entry') { return; }
        if (get_post_meta($entryId, '_fa_support_delivery', true) === 'sent') { return; }
        update_post_meta($entryId, '_fa_support_delivery', 'pending');
        self::schedule($entryId, 1);
    }

    public static function recover(): void
    {
        $ids = get_posts(['post_type' => 'fa_support_entry', 'post_status' => 'private', 'fields' => 'ids', 'posts_per_page' => 20, 'meta_query' => ['relation' => 'AND', ['key' => '_fa_support_delivery', 'value' => 'pending'], ['relation' => 'OR', ['key' => '_fa_support_queued_at', 'compare' => 'NOT EXISTS'], ['key' => '_fa_support_queued_at', 'value' => time() - 300, 'compare' => '<', 'type' => 'NUMERIC']]]]);
        foreach ($ids as $id) { self::enqueue((int) $id); }
    }

    private static function schedule(int $id, int $delay): void
    {
        update_post_meta($id, '_fa_support_queued_at', time());
        if (wp_next_scheduled(self::HOOK, [$id])) { return; }
        $scheduled = wp_schedule_single_event(time() + $delay, self::HOOK, [$id], true);
        if (is_wp_error($scheduled) || $scheduled === false) {
            update_post_meta($id, '_fa_support_delivery', 'failed');
            update_post_meta($id, '_fa_support_last_error', 'Background delivery could not be scheduled.');
        }
    }

    public static function run(int $entryId): void
    {
        if (get_post_type($entryId) !== 'fa_support_entry' || get_post_meta($entryId, '_fa_support_delivery', true) === 'sent') { return; }
        $key = 'fa_support_queue_lock_' . $entryId;
        $existing = (int) get_option($key, 0);
        if ($existing > 0 && $existing < time() - 300) { delete_option($key); }
        if (!add_option($key, time(), '', false)) { return; }
        try {
            $settings = Settings::get();
            $payload = get_post_meta($entryId, '_fa_support_payload', true);
            $payload = is_array($payload) ? $payload : [];
            $kind = (string) get_post_meta($entryId, '_fa_support_kind', true);
            $text = self::text($entryId, $kind, $payload);
            $routes = get_post_meta($entryId, '_fa_support_routes', true);
            $routes = is_array($routes) ? $routes : [];
            $attempts = get_post_meta($entryId, '_fa_support_attempts', true);
            $attempts = is_array($attempts) ? $attempts : [];
            $remaining = false;
            $failed = false;
            $processed = false;
            if (!$settings['enabled'] || !$settings['admin_ids'] || $settings['token'] === '') {
                update_post_meta($entryId, '_fa_support_delivery', 'disabled');
                return;
            }
            foreach ($settings['admin_ids'] as $chatId) {
                $botId = hash('sha256', $settings['token']);
                $destination = $settings['provider'] . ':' . $botId . ':' . $chatId;
                $delivered = false;
                foreach ($routes as $route) {
                    if (($route['provider'] ?? '') === $settings['provider'] && ($route['bot_id'] ?? '') === $botId && (string) ($route['chat_id'] ?? '') === $chatId) { $delivered = true; break; }
                }
                if ($delivered) { continue; }
                $count = (int) ($attempts[$destination] ?? 0);
                if ($count >= 3) { $failed = true; continue; }
                if ($processed) { $remaining = true; continue; }
                $processed = true;
                $attempts[$destination] = $count + 1;
                update_post_meta($entryId, '_fa_support_attempts', $attempts);
                $result = Messaging::deliver($text, $chatId);
                if (is_wp_error($result)) {
                    update_post_meta($entryId, '_fa_support_last_error', 'Messaging delivery failed.');
                    if ($count + 1 < 3) { $remaining = true; } else { $failed = true; }
                } else {
                    $routes[] = $result;
                    add_post_meta($entryId, '_fa_support_route_key', hash('sha256', implode(':', [$result['provider'], $result['bot_id'], $result['chat_id'], $result['message_id']])));
                    update_post_meta($entryId, '_fa_support_routes', $routes);
                }
            }
            update_post_meta($entryId, '_fa_support_delivery', $remaining ? 'pending' : ($failed ? 'failed' : 'sent'));
            if (!$remaining && !$failed) { update_post_meta($entryId, '_fa_support_last_error', ''); }
            if ($remaining) { self::schedule($entryId, 60); }
        } finally {
            delete_option($key);
        }
    }

    private static function text(int $entryId, string $kind, array $payload): string
    {
        $lines = ['Fandoogh / ' . $kind . ' #' . $entryId, 'جزئیات درخواست: ' . admin_url('post.php?post=' . $entryId . '&action=edit')];
        foreach (self::flatten($payload) as $key => $value) {
            if (preg_match('/token|secret|password|nonce|authorization/i', (string) $key)) { continue; }
            if (is_array($value)) {
                $value = implode(', ', array_map(static function ($item): string { return is_scalar($item) ? (string) $item : ''; }, $value));
            }
            if (is_scalar($value)) { $lines[] = wp_strip_all_tags((string) $key . ': ' . (string) $value); }
        }
        return implode("\n", $lines);
    }
    private static function flatten(array $payload, string $prefix = '', int $depth = 0): array
    {
        $out = [];
        if ($depth > 4) { return $out; }
        foreach ($payload as $key => $value) {
            if (preg_match('/token|secret|password|nonce|authorization/i', (string) $key)) { continue; }
            $label = $prefix === '' ? (string) $key : $prefix . ' / ' . $key;
            if (is_array($value)) { $out += self::flatten($value, $label, $depth + 1); }
            elseif (is_scalar($value)) { $out[$label] = (string) $value; }
        }
        return $out;
    }
}
