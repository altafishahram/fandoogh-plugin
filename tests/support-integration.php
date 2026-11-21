<?php
declare(strict_types=1);
define('ABSPATH', __DIR__);
define('FA_PATH', dirname(__DIR__) . '/');
define('FA_APP', FA_PATH . 'app/');
$hooks = []; $posts = []; $meta = []; $options = []; $cpts = []; $events = []; $mail = []; $failKey = '';
class WP_Error { public function __construct(public string $code, public string $message) {} public function get_error_message(): string { return $this->message; } }
function is_wp_error($value): bool { return $value instanceof WP_Error; }
function add_action($name, $callback, ...$rest): void { global $hooks; $hooks[$name][] = $callback; }
function add_filter($name, $callback, ...$rest): void { add_action($name, $callback); }
function add_shortcode($name, $callback): void { add_action('shortcode:' . $name, $callback); }
function register_post_type($name, $args): void { global $cpts; $cpts[$name] = $args; }
function wp_insert_post($args, $error = false) { global $posts; $id = count($posts) + 1; $posts[$id] = $args; return $id; }
function wp_delete_post($id, $force): void { global $posts, $meta; unset($posts[$id], $meta[$id]); }
function get_post_type($id) { global $posts; return $posts[$id]['post_type'] ?? false; }
function update_post_meta($id, $key, $value) { global $meta, $failKey; if ($key === $failKey) return false; $meta[$id][$key] = [$value]; return true; }
function get_post_meta($id, $key, $single = false) { global $meta; return $single ? ($meta[$id][$key][0] ?? '') : ($meta[$id][$key] ?? []); }
function delete_post_meta($id, $key): void { global $meta; unset($meta[$id][$key]); }
function get_option($key, $default = false) { global $options; return $options[$key] ?? $default; }
function update_option($key, $value, ...$rest): void { global $options; $options[$key] = $value; }
function add_option($key, $value, ...$rest): bool { global $options; if (array_key_exists($key, $options)) return false; $options[$key] = $value; return true; }
function delete_option($key): void { global $options; unset($options[$key]); }
function sanitize_email($value): string { return filter_var($value, FILTER_VALIDATE_EMAIL) ? $value : ''; }
function sanitize_text_field($value): string { return trim(strip_tags($value)); }
function sanitize_textarea_field($value): string { return trim(strip_tags($value)); }
function wp_strip_all_tags($value): string { return strip_tags($value); }
function wp_generate_password(...$args): string { return str_repeat('A', 48); }
function wp_next_scheduled($hook, $args) { global $events; return $events[$hook . ':' . implode(',', $args)] ?? false; }
function wp_schedule_single_event($time, $hook, $args): void { global $events; $events[$hook . ':' . implode(',', $args)] = $time; }
function wp_mail($to, $subject, $body): bool { global $mail; $mail[] = [$to, $subject, $body]; return true; }
function admin_url($path): string { return 'https://example.test/wp-admin/' . $path; }
function check(bool $value, string $message): void { if (!$value) throw new RuntimeException($message); }
require FA_APP . 'Core/Autoloader.php';
Fandoogh\Core\Autoloader::register();
use Fandoogh\Support\Entries;
use Fandoogh\Support\Queue;
use Fandoogh\Support\Admin;

(new Fandoogh\Support\Module())->boot();
check(isset($hooks['shortcode:fa_form'], $hooks['shortcode:fa_support_chat'], $hooks['elementor_pro/forms/actions/register']), 'Module did not connect forms, chat and Pro hooks');
check(!class_exists('ElementorPro\Modules\Forms\Classes\Action_Base'), 'Test should run without Elementor Pro');
foreach ($hooks['elementor_pro/forms/actions/register'] as $callback) $callback(new stdClass());
(new Entries())->register();
check($cpts['fa_support_entry']['public'] === false && $cpts['fa_support_entry']['show_in_rest'] === false, 'Requests exposed publicly');
check($cpts['fa_support_entry']['capabilities']['read_post'] === 'manage_options', 'Entry access not admin-only');
check($cpts['fa_support_form']['capabilities']['edit_posts'] === 'manage_options', 'Form editing not admin-only');
$defaults = require FA_PATH . 'config/modules.php';
check($defaults['support_forms'] === false, 'New module must be opt-in');
$id = Entries::create('form', ['form_name' => 'Contact', 'fields' => ['نام' => '<b>Alice</b>', 'پیام' => '<img src=x onerror=alert(1)>hello']], 0);
check(is_int($id) && $posts[$id]['post_status'] === 'private', 'Request not durable/private');
check(get_post_meta($id, '_fa_support_payload', true)['fields']['نام'] === 'Alice', 'Stored HTML not sanitized');
$options['fa_support_settings'] = ['email' => 'admin@example.test', 'enabled' => false];
Entries::notify($id);
check(count($mail) === 1 && str_contains($mail[0][2], 'Alice'), 'Email route not connected to durable form');
check(!empty($events['fa_support_deliver_entry:' . $id]), 'Messaging not queued');
Entries::notify($id);
check(count($mail) === 1, 'Confirmed email resent on repeated notify');
Queue::run($id);
check(get_post_meta($id, '_fa_support_delivery', true) === 'disabled', 'Email-only configuration treated as messaging failure');
$failKey = '_fa_support_payload';
$failed = Entries::create('chat', ['message' => 'should not persist'], 1);
check(is_wp_error($failed) && count($posts) === 1, 'Partial persistence reported as success');
check(is_wp_error(Entries::create('unknown', [])), 'Unknown entry kind accepted');
foreach (['=HYPERLINK("x")', ' +SUM(A1)', '@formula', '-1'] as $cell) check(str_starts_with(Admin::csvCell($cell), "'"), 'CSV formula injection not neutralized');
check(Admin::csvCell('plain text') === 'plain text', 'CSV text unexpectedly changed');
echo "Support module integration tests passed.\n";
