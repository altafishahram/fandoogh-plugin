<?php
declare(strict_types=1);
namespace Fandoogh\Support;
defined('ABSPATH') || exit;

final class Settings
{
    public static function get(): array
    {
        $raw = get_option('fa_support_settings', []);
        $raw = is_array($raw) ? $raw : [];
        $settings = self::normalize($raw);
        if ($settings['webhook_secret'] === '') {
            $settings['webhook_secret'] = wp_generate_password(48, false, false);
            update_option('fa_support_settings', array_merge($raw, ['webhook_secret' => $settings['webhook_secret']]), false);
        }
        return $settings;
    }

    public static function sanitize(array $input): array
    {
        $old = self::get();
        if (trim(self::scalar($input['token'] ?? '')) === '') {
            $input['token'] = $old['token'];
        }
        $input['webhook_secret'] = $old['webhook_secret'];
        $clean = self::normalize($input);
        if ($clean['provider'] !== $old['provider'] || $clean['token'] !== $old['token']) {
            $clean['webhook_secret'] = wp_generate_password(48, false, false);
        }
        return $clean;
    }

    private static function ids($value): array
    {
        $values = is_array($value) ? $value : preg_split('/[\s,;]+/', (is_scalar($value) ? (string) $value : ''));
        return array_values(array_unique(array_filter(array_map(static function ($value): string { return is_scalar($value) ? trim((string) $value) : ''; }, $values ?: []), static function ($id): bool {
            return (bool) preg_match('/^-?[1-9][0-9]{0,19}$/', (string) $id);
        })));
    }

    private static function normalize(array $raw): array
    {
        $admins = array_slice(self::ids($raw['admin_ids'] ?? []), 0, 10);
        $users = array_key_exists('admin_user_ids', $raw) ? self::ids($raw['admin_user_ids']) : array_values(array_filter($admins, static function ($id): bool { return strpos($id, '-') !== 0; }));
        return [
            'provider' => ($raw['provider'] ?? '') === 'telegram' ? 'telegram' : 'bale',
            'enabled' => !empty($raw['enabled']),
            'token' => preg_replace('/[^a-zA-Z0-9:_-]/', '', trim(self::scalar($raw['token'] ?? ''))),
            'admin_ids' => $admins,
            'admin_user_ids' => array_slice(array_values(array_filter($users, static function ($id): bool { return strpos($id, '-') !== 0; })), 0, 20),
            'webhook_secret' => preg_match('/^[a-zA-Z0-9]{32,128}$/', self::scalar($raw['webhook_secret'] ?? '')) ? self::scalar($raw['webhook_secret']) : '',
            'email' => sanitize_email(self::scalar($raw['email'] ?? '')),
            'order_notifications' => !empty($raw['order_notifications']),
            'bot_order_tracking' => !empty($raw['bot_order_tracking']),
        ];
    }
    private static function scalar($value): string { return is_scalar($value) ? (string) $value : ''; }
}
