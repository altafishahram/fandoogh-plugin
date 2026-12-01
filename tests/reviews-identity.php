<?php

declare(strict_types=1);

namespace {
    define('ABSPATH', __DIR__);

    final class WP_Error
    {
        public function __construct(
            private string $code,
            private string $message
        ) {
        }

        public function get_error_code(): string
        {
            return $this->code;
        }
    }

    final class WP_User
    {
        public function __construct(
            public int $ID,
            public string $display_name,
            public string $user_login,
            public string $user_email
        ) {
        }

        public function exists(): bool
        {
            return $this->ID > 0;
        }
    }

    $currentUserId = 0;
    $commentRegistration = false;
    $currentUser = new WP_User(0, '', '', '');

    function get_current_user_id(): int
    {
        return $GLOBALS['currentUserId'];
    }

    function wp_get_current_user(): WP_User
    {
        return $GLOBALS['currentUser'];
    }

    function get_option(string $key, mixed $default = false): mixed
    {
        return $key === 'comment_registration'
            ? $GLOBALS['commentRegistration']
            : $default;
    }

    function wp_unslash(mixed $value): mixed
    {
        return is_string($value) ? stripslashes($value) : $value;
    }

    function sanitize_text_field(string $value): string
    {
        return trim(strip_tags($value));
    }

    function sanitize_email(string $value): string
    {
        return filter_var(trim($value), FILTER_SANITIZE_EMAIL) ?: '';
    }

    function is_email(string $value): bool
    {
        return (bool) filter_var($value, FILTER_VALIDATE_EMAIL);
    }

    function wp_html_excerpt(string $text, int $length, string $more = ''): string
    {
        return substr($text, 0, $length) . (strlen($text) > $length ? $more : '');
    }

    function __(string $text, string $domain = ''): string
    {
        return $text;
    }

    function is_wp_error(mixed $value): bool
    {
        return $value instanceof WP_Error;
    }
}

namespace {
    require dirname(__DIR__) . '/modules/reviews/Identity.php';

    use Fandoogh\Modules\Reviews\Identity;

    $checks = 0;
    $check = static function (bool $condition, string $message) use (&$checks): void {
        ++$checks;
        if (! $condition) {
            throw new RuntimeException($message);
        }
    };

    // Guests may submit their own identity when registration is not required.
    $GLOBALS['currentUserId'] = 0;
    $GLOBALS['commentRegistration'] = false;
    $guest = Identity::resolve([
        'author' => 'Guest Reviewer',
        'email' => 'guest@example.com',
    ]);
    $check(is_array($guest), 'Guest identity should be accepted when registration is disabled.');
    $check($guest['author'] === 'Guest Reviewer' && $guest['email'] === 'guest@example.com', 'Guest-supplied identity should be sanitized.');
    $check($guest['user_id'] === 0, 'Guest review should use user ID zero.');

    $longEmail = Identity::resolve([
        'author' => 'Guest Reviewer',
        'email' => str_repeat('a', 90) . '@example.com',
    ]);
    $check($longEmail instanceof WP_Error, 'Email longer than the WordPress comment column limit must be rejected.');

    // The global WordPress registration requirement must be respected.
    $GLOBALS['commentRegistration'] = true;
    $blocked = Identity::resolve([
        'author' => 'Guest Reviewer',
        'email' => 'guest@example.com',
    ]);
    $check($blocked instanceof WP_Error && $blocked->get_error_code() === 'review_login_required', 'Guests must be blocked when comment registration is enabled.');

    // Logged-in users cannot impersonate another author through POST fields.
    $GLOBALS['currentUserId'] = 17;
    $GLOBALS['currentUser'] = new WP_User(17, 'Account Owner', 'account-login', 'owner@example.com');
    $loggedIn = Identity::resolve([
        'author' => 'Forged Name',
        'email' => 'forged@example.com',
    ]);
    $check(is_array($loggedIn), 'Logged-in identity should be accepted.');
    $check($loggedIn['author'] === 'Account Owner', 'Logged-in display name must override submitted author.');
    $check($loggedIn['email'] === 'owner@example.com', 'Logged-in email must override submitted email.');
    $check($loggedIn['user_id'] === 17, 'Logged-in user ID must be retained.');

    // Empty display names fall back to the WordPress login.
    $GLOBALS['currentUser'] = new WP_User(17, '', 'account-login', 'owner@example.com');
    $fallback = Identity::resolve([]);
    $check(is_array($fallback) && $fallback['author'] === 'account-login', 'Empty display name must fall back to user login.');

    // Invalid account email cannot be used to create an attributed comment.
    $GLOBALS['currentUser'] = new WP_User(17, 'Account Owner', 'account-login', 'invalid-email');
    $invalid = Identity::resolve([]);
    $check($invalid instanceof WP_Error && $invalid->get_error_code() === 'invalid_review_identity', 'Invalid account email must be rejected.');

    echo "Reviews identity: {$checks} checks passed.\n";
}
