<?php
declare(strict_types=1);
define('ABSPATH', __DIR__);
$options = ['fa_support_settings' => ['enabled' => true, 'token' => '123:test', 'admin_ids' => ['11', '-22'], 'provider' => 'telegram']];
$meta = [];
$scheduled = [];
$requests = [];
$apiFail = false;
class WP_Error { public $code; public function __construct($code, $message) { $this->code = $code; } }
function is_wp_error($value) { return $value instanceof WP_Error; }
function get_option($key, $default = false) { return $GLOBALS['options'][$key] ?? $default; }
function update_option($key, $value, $autoload = null) { $GLOBALS['options'][$key] = $value; return true; }
function add_option($key, $value, $unused = '', $autoload = null) { if (isset($GLOBALS['options'][$key])) return false; $GLOBALS['options'][$key] = $value; return true; }
function delete_option($key) { unset($GLOBALS['options'][$key]); }
function wp_generate_password($length, $special = true, $extra = false) { static $i=0; return str_repeat(chr(97 + $i++), $length); }
function sanitize_email($value) { return filter_var($value, FILTER_VALIDATE_EMAIL) ? $value : ''; }
function wp_strip_all_tags($value) { return strip_tags($value); }
function rest_url($path) { return 'https://example.test/wp-json/' . $path; }
function admin_url($path) { return 'https://example.test/wp-admin/' . $path; }
function add_query_arg($key, $value, $url) { return $url . '?' . $key . '=' . urlencode($value); }
function wp_remote_post($url, $args) { $GLOBALS['requests'][] = [$url, $args]; return ['code' => 200, 'body' => json_encode(['ok' => !$GLOBALS['apiFail'] && (($GLOBALS['failChat'] ?? '') !== ($args['body']['chat_id'] ?? null)), 'result' => !empty($GLOBALS['invalidResult']) ? true : (strpos($url, 'setWebhook') !== false ? true : ['message_id' => count($GLOBALS['requests'])])])]; }
function wp_remote_retrieve_body($response) { return $response['body']; }
function wp_remote_retrieve_response_code($response) { return $response['code']; }
function get_post_type($id) { return 'fa_support_entry'; }
function get_post_meta($id, $key, $single = false) { return $GLOBALS['meta'][$id][$key] ?? ''; }
function update_post_meta($id, $key, $value) { $GLOBALS['meta'][$id][$key] = $value; }
function add_post_meta($id, $key, $value) { $GLOBALS['meta'][$id][$key][] = $value; }
function wp_next_scheduled($hook, $args) { return $GLOBALS['scheduled'][$args[0]] ?? false; }
function wp_schedule_single_event($time, $hook, $args, $wpError = false) { if (!empty($GLOBALS['scheduleFail'])) return new WP_Error('cron','Scheduling failed'); $GLOBALS['scheduled'][$args[0]] = $time; return true; }
function get_posts($args) { return $GLOBALS['recoverIds'] ?? []; }
function add_action($hook, $callback, $priority = 10, $argc = 1) {}
require __DIR__ . '/../app/Support/Settings.php';
require __DIR__ . '/../app/Support/Forms/Schema.php';
require __DIR__ . '/../app/Support/Messaging.php';
require __DIR__ . '/../app/Support/Queue.php';
function check($condition, $message) { if (!$condition) { throw new RuntimeException($message); } }
use Fandoogh\Support\Settings;
use Fandoogh\Support\Messaging;
use Fandoogh\Support\Queue;
$settings = Settings::get();
check($settings['admin_user_ids'] === ['11'], 'Group destinations must not become sender authorization.');
check(strlen($settings['webhook_secret']) === 48, 'Independent webhook secret generated.');
check(Settings::sanitize(['token' => ''])['token'] === '123:test', 'Blank token preserves stored credential.');
check(Settings::sanitize(['provider'=>'telegram','token'=>''])['webhook_secret'] === $settings['webhook_secret'], 'Unchanged credentials preserve webhook.');
check(Settings::sanitize(['provider'=>'telegram','token'=>'456:changed'])['webhook_secret'] !== $settings['webhook_secret'], 'Changed credentials rotate webhook.');
check(Settings::sanitize(['token' => [], 'admin_ids' => [['invalid'], new stdClass()], 'email' => []])['admin_ids'] === [], 'Malformed settings safely rejected.');
check(Messaging::send('<b>hello</b>', '11') === true, 'Valid API response accepted.');
check($requests[0][1]['sslverify'] === true && $requests[0][1]['body']['text'] === 'hello', 'TLS and plaintext required.');
check(Messaging::registerWebhook() === true, 'Confirmed webhook registration.');
check(isset($requests[1][1]['body']['secret_token']) && strpos($requests[1][1]['body']['url'], '?') === false, 'Telegram secret sent using header registration.');
$meta[1] = ['_fa_support_kind' => 'form', '_fa_support_payload' => ['name' => 'Example', 'token' => 'never-send']];
Queue::enqueue(1);
Queue::run(1);
check(count($meta[1]['_fa_support_routes']) === 1, 'One destination per worker.');
unset($scheduled[1]);
Queue::run(1);
check($meta[1]['_fa_support_delivery'] === 'sent' && count($meta[1]['_fa_support_routes']) === 2, 'All destinations persisted.');
check(count($meta[1]['_fa_support_route_key']) === 2, 'Exact route indexes stored.');
$count = count($requests);
Queue::run(1);
check(count($requests) === $count, 'Delivered entry is not sent again.');
$meta[2] = ['_fa_support_kind' => 'chat', '_fa_support_payload' => ['message' => 'Hello']];
$apiFail = true;
Queue::enqueue(2);
for ($i = 0; $i < 7; ++$i) { unset($scheduled[2]); Queue::run(2); }
check($meta[2]['_fa_support_delivery'] === 'failed' && count($requests) === $count + 6, 'Three attempts per destination maximum.');
$options['fa_support_settings']['enabled'] = false;
Queue::enqueue(3);
Queue::run(3);
check($meta[3]['_fa_support_delivery'] === 'disabled', 'Email-only configuration is not a failure.');
$options['fa_support_settings']['enabled'] = true;
$apiFail = false;
$GLOBALS['invalidResult'] = true;
check(is_wp_error(Messaging::deliver('Test', '11')), 'Malformed successful response rejected.');
$GLOBALS['invalidResult'] = false;
$GLOBALS['failChat'] = '-22';
Queue::enqueue(4);
Queue::run(4);
unset($scheduled[4]);
Queue::run(4);
check(count($meta[4]['_fa_support_routes']) === 1 && $meta[4]['_fa_support_delivery'] === 'pending', 'Partial delivery persists successful destination.');
$GLOBALS['failChat'] = '';
$count = count($requests);
unset($scheduled[4]);
Queue::run(4);
check(count($requests) === $count + 1 && $meta[4]['_fa_support_delivery'] === 'sent', 'Only failed destination retried.');
$GLOBALS['scheduleFail'] = true;
Queue::enqueue(5);
check($meta[5]['_fa_support_delivery'] === 'failed', 'Scheduling errors recorded.');
$GLOBALS['scheduleFail'] = false;
$meta[6] = ['_fa_support_delivery'=>'pending'];
$GLOBALS['recoverIds'] = [6];
Queue::recover();
check(isset($scheduled[6]), 'Stale pending requests rescheduled.');
Messaging::deliver(str_repeat('سلام',1200), '11');
$last=end($requests);
check(preg_match('//u',$last[1]['body']['text'])===1 && preg_match_all('/./us',$last[1]['body']['text'])===4000, 'Persian truncation stays valid UTF8.');
echo "Support messaging checks passed.\n";
