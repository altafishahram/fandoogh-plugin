<?php

declare(strict_types=1);

namespace Fandoogh\Modules\Reviews;

defined('ABSPATH') || exit;

final class RateLimiter
{
    private const WINDOW = 900;
    private const EMAIL_LIMIT = 3;
    private const IP_LIMIT = 10;
    private const LOCK_TTL = 5;

    public function consume(int $termId, string $email): bool|\WP_Error
    {
        $ip = sanitize_text_field((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        if ($ip === '') {
            $ip = 'unknown';
        }

        $lockKey = '_fa_review_rate_lock_' . $this->hash($termId . '|' . $ip);

        if (! $this->acquireLock($lockKey)) {
            return new \WP_Error(
                'review_rate_busy',
                __('درخواست دیگری در حال ثبت است؛ لطفاً چند لحظه بعد دوباره تلاش کنید.', 'fandoogh')
            );
        }

        try {
            $emailKey = $this->key('email', $termId, strtolower($email), $ip);
            $ipKey = $this->key('ip', $termId, $ip);

            $emailAttempts = (int) get_transient($emailKey);
            $ipAttempts = (int) get_transient($ipKey);

            $emailLimit = (int) apply_filters(
                'fandoogh_reviews_rate_limit',
                self::EMAIL_LIMIT,
                $termId
            );
            $ipLimit = (int) apply_filters(
                'fandoogh_reviews_ip_rate_limit',
                self::IP_LIMIT,
                $termId
            );

            if (
                ($emailLimit > 0 && $emailAttempts >= $emailLimit)
                || ($ipLimit > 0 && $ipAttempts >= $ipLimit)
            ) {
                return new \WP_Error(
                    'review_rate_limited',
                    __('تعداد ارسال‌های شما بیش از حد مجاز است؛ لطفاً کمی بعد دوباره تلاش کنید.', 'fandoogh')
                );
            }

            set_transient($emailKey, $emailAttempts + 1, self::WINDOW);
            set_transient($ipKey, $ipAttempts + 1, self::WINDOW);

            return true;
        } finally {
            delete_option($lockKey);
        }
    }

    private function acquireLock(string $lockKey): bool
    {
        if (add_option($lockKey, time(), '', false)) {
            return true;
        }

        $createdAt = (int) get_option($lockKey, 0);
        if ($createdAt <= 0 || (time() - $createdAt) <= self::LOCK_TTL) {
            return false;
        }

        delete_option($lockKey);

        return add_option($lockKey, time(), '', false);
    }

    private function key(string $scope, int $termId, string $identity, string $ip = ''): string
    {
        return 'fa_review_rate_' . $this->hash(
            $scope . '|' . $termId . '|' . $identity . '|' . $ip
        );
    }

    private function hash(string $value): string
    {
        return hash_hmac('sha256', $value, wp_salt('nonce'));
    }
}
