<?php

declare(strict_types=1);

define('ABSPATH', __DIR__ . DIRECTORY_SEPARATOR);

final class WP_Error
{
    public function __construct(public string $code, public string $message)
    {
    }
}

$transients = [];
$options = [];
$denyNextLock = false;

function get_transient(string $key): int
{
    global $transients;
    return $transients[$key] ?? 0;
}

function set_transient(string $key, int $value, int $expiration): bool
{
    global $transients;
    $transients[$key] = $value;
    return true;
}

function add_option(string $key, mixed $value = '', string $deprecated = '', mixed $autoload = 'yes'): bool
{
    global $options, $denyNextLock;
    if ($denyNextLock) {
        $denyNextLock = false;
        return false;
    }
    if (array_key_exists($key, $options)) {
        return false;
    }
    $options[$key] = $value;
    return true;
}

function get_option(string $key, mixed $default = false): mixed
{
    global $options;
    return $options[$key] ?? $default;
}

function delete_option(string $key): bool
{
    global $options;
    unset($options[$key]);
    return true;
}

function apply_filters(string $hook, int $value, int $termId): int
{
    return $value;
}

function __(string $text, string $domain): string
{
    return $text;
}

function sanitize_text_field(string $value): string
{
    return trim($value);
}

function wp_salt(string $scheme): string
{
    return 'test-salt';
}

$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

require_once dirname(__DIR__) . '/modules/reviews/RateLimiter.php';

$limiter = new \Fandoogh\Modules\Reviews\RateLimiter();

for ($attempt = 0; $attempt < 3; $attempt++) {
    if ($limiter->consume(42, 'test@example.com') !== true) {
        fwrite(STDERR, "Rate limiter rejected an allowed request." . PHP_EOL);
        exit(1);
    }
}

if (! $limiter->consume(42, 'test@example.com') instanceof WP_Error) {
    fwrite(STDERR, "Rate limiter did not block the fourth request for one email." . PHP_EOL);
    exit(1);
}

// Changing email addresses must not bypass the per-IP bucket.
for ($attempt = 0; $attempt < 7; $attempt++) {
    if ($limiter->consume(42, 'rotated-' . $attempt . '@example.com') !== true) {
        fwrite(STDERR, "Rate limiter rejected an allowed per-IP request." . PHP_EOL);
        exit(1);
    }
}

if (! $limiter->consume(42, 'another@example.com') instanceof WP_Error) {
    fwrite(STDERR, "Rate limiter did not block the eleventh request from one IP." . PHP_EOL);
    exit(1);
}

// The IP bucket is global across product categories.
if (! $limiter->consume(43, 'another-category@example.com') instanceof WP_Error) {
    fwrite(STDERR, "Rate limiter allowed the same IP to bypass the global limit through another category." . PHP_EOL);
    exit(1);
}

// A different source IP has its own bucket.
$_SERVER['REMOTE_ADDR'] = '192.0.2.10';
if ($limiter->consume(42, 'test@example.com') !== true) {
    fwrite(STDERR, "Rate limiter incorrectly blocked a different IP." . PHP_EOL);
    exit(1);
}

// A lock contention must reject the concurrent request without incrementing counters.
$GLOBALS['denyNextLock'] = true;
if (! $limiter->consume(43, 'lock@example.com') instanceof WP_Error) {
    fwrite(STDERR, "Rate limiter did not reject a request when its atomic lock was unavailable." . PHP_EOL);
    exit(1);
}

echo "Reviews rate-limiter test passed." . PHP_EOL;
