<?php
declare(strict_types=1);
namespace Fandoogh\Support;
defined('ABSPATH') || exit;

final class Messaging
{
    public static function send(string $text, ?string $chatId = null)
    {
        $settings = Settings::get();
        $destinations = $chatId === null ? $settings['admin_ids'] : [$chatId];
        if (!$destinations) { return new \WP_Error('fa_support_destination', 'No messaging destination configured.'); }
        foreach ($destinations as $destination) {
            $result = self::deliver($text, (string) $destination);
            if (is_wp_error($result)) { return $result; }
        }
        return true;
    }

    public static function deliver(string $text, string $chatId)
    {
        if (!preg_match('/^-?[1-9][0-9]{0,19}$/', $chatId) || trim($text) === '') {
            return new \WP_Error('fa_support_message', 'Invalid message or destination.');
        }
        if (strlen($text) > 200000 || !preg_match('//u', $text)) { return new \WP_Error('fa_support_message', 'Invalid or oversized message.'); }
        $text = Forms\Schema::truncate(wp_strip_all_tags($text), 0, 4000);
        $result = self::request('sendMessage', ['chat_id' => $chatId, 'text' => $text]);
        if (is_wp_error($result)) { return $result; }
        if (!is_array($result) || empty($result['message_id']) || !is_numeric($result['message_id'])) {
            return new \WP_Error('fa_support_response', 'Messaging service returned an invalid message identifier.');
        }
        return ['provider' => Settings::get()['provider'], 'bot_id' => hash('sha256', Settings::get()['token']), 'chat_id' => $chatId, 'message_id' => (string) $result['message_id']];
    }

    public static function registerWebhook()
    {
        $settings = Settings::get();
        $url = rest_url('fa-support/v1/webhook');
        $body = [];
        if ($settings['provider'] === 'telegram') { $body['secret_token'] = $settings['webhook_secret']; }
        else { $url = add_query_arg('secret', $settings['webhook_secret'], $url); }
        if (strpos($url, 'https://') !== 0) { return new \WP_Error('fa_support_https', 'Webhook requires HTTPS.'); }
        $result = self::request('setWebhook', array_merge($body, ['url' => $url]));
        return is_wp_error($result) ? $result : ($result === true ? true : new \WP_Error('fa_support_webhook', 'Webhook registration was not confirmed.'));
    }

    private static function request(string $method, array $body)
    {
        $settings = Settings::get();
        if (!$settings['enabled'] || $settings['token'] === '') { return new \WP_Error('fa_support_disabled', 'Messaging is not configured or enabled.'); }
        $host = $settings['provider'] === 'telegram' ? 'https://api.telegram.org' : 'https://tapi.bale.ai';
        $response = wp_remote_post($host . '/bot' . $settings['token'] . '/' . $method, ['timeout' => 15, 'blocking' => true, 'sslverify' => true, 'redirection' => 0, 'body' => $body]);
        if (is_wp_error($response)) { return new \WP_Error('fa_support_network', 'Messaging service could not be reached.'); }
        $data = json_decode(wp_remote_retrieve_body($response), true);
        if (wp_remote_retrieve_response_code($response) !== 200 || !is_array($data) || ($data['ok'] ?? false) !== true || !array_key_exists('result', $data)) {
            return new \WP_Error('fa_support_api', 'Messaging service rejected the request.');
        }
        return $data['result'];
    }
}
