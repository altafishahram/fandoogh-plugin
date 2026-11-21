<?php
declare(strict_types=1);
define('ABSPATH', __DIR__);
require __DIR__ . '/../app/Support/Webhook.php';
require __DIR__ . '/../app/Support/Orders.php';
use Fandoogh\Support\Webhook;
use Fandoogh\Support\Orders;
function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); }
$route = [['provider' => 'bale', 'chat_id' => '-123', 'message_id' => '88']];
check(Webhook::matches($route, 'bale', '-123', '88'), 'Expected route rejected');
check(!Webhook::matches($route, 'telegram', '-123', '88'), 'Cross-provider collision accepted');
check(!Webhook::matches($route, 'bale', '-456', '88'), 'Cross-chat collision accepted');
check(!Webhook::matches($route, 'bale', '-123', '88', 'different_bot'), 'Bot token rotation collision accepted');
$settings = ['admin_ids' => ['-123'], 'admin_user_ids' => ['7']];
check(Webhook::allowed(['chat' => ['id' => -123], 'from' => ['id' => 7]], $settings), 'Allowed group sender rejected');
check(!Webhook::allowed(['chat' => ['id' => -123], 'from' => ['id' => 8]], $settings), 'Unauthorized group member accepted');
check(!Webhook::allowed(['chat' => ['id' => -456], 'from' => ['id' => 7]], $settings), 'Unauthorized destination accepted');
check(!Webhook::allowed(['chat' => ['id' => []], 'from' => ['id' => 7]], $settings), 'Malformed chat accepted');
$order = new class { public function get_order_key() { return 'wc_order_secret'; } public function get_billing_email() { return 'buyer@example.com'; } };
check(Orders::credentialsMatch($order, 'wc_order_secret', 'BUYER@example.com'), 'Valid ownership rejected');
check(!Orders::credentialsMatch($order, 'wrong', 'buyer@example.com'), 'Wrong order key accepted');
check(!Orders::credentialsMatch($order, 'wc_order_secret', 'other@example.com'), 'Wrong billing email accepted');
// Isolated integration doubles for actual webhook handling, without a live site/API.
eval('namespace Fandoogh\\Support; class Settings { public static array $value=[]; public static function get(): array { return self::$value; } } class Entries { public static array $created=[]; public static array $notified=[]; public static bool $fail=false; public static function create(string $kind,array $payload,int $user=0): int|\\WP_Error { if(self::$fail)return new \\WP_Error(); $id=100+count(self::$created);self::$created[]=compact("id","kind","payload","user");return $id; } public static function notify(int $id):void { self::$notified[]=$id; } } class Messaging { public static array $sent=[]; public static function send(string $text,string $chat) { self::$sent[]=compact("text","chat");return true; } }');
define('DAY_IN_SECONDS', 86400);
class WP_Error {}
class WP_REST_Request {
    public function __construct(public mixed $body=[], public mixed $secret=null, public mixed $header='') {}
    public function get_json_params() { return $this->body; }
    public function get_param($key) { return $this->secret; }
    public function get_header($key) { return $this->header; }
}
class WP_REST_Response { public function __construct(public array $data, public int $status=200) {} }
$options=[]; $transients=[]; $meta=[]; $queries=[]; $routeIds=[];
function get_transient($key) { return $GLOBALS['transients'][$key] ?? false; }
function set_transient($key,$value,$ttl) { $GLOBALS['transients'][$key]=$value; }
function add_option($key,$value,$unused='',$autoload=false) { if(isset($GLOBALS['options'][$key]))return false; $GLOBALS['options'][$key]=$value;return true; }
function get_option($key) { return $GLOBALS['options'][$key] ?? false; }
function delete_option($key) { unset($GLOBALS['options'][$key]); }
function get_posts($query) { $GLOBALS['queries'][]=$query; return $GLOBALS['routeIds'][$query['meta_value']] ?? []; }
function get_post_meta($id,$key,$single=true) { return $GLOBALS['meta'][$id][$key] ?? ''; }
function update_post_meta($id,$key,$value) { $GLOBALS['meta'][$id][$key]=$value;return true; }
function add_post_meta($id,$key,$value) { $GLOBALS['meta'][$id][$key][]=$value;return 1; }
function sanitize_textarea_field($text) { return strip_tags($text); }
function __($text,$domain='') { return $text; }
function is_wp_error($value) { return $value instanceof WP_Error; }
function is_email($value) { return filter_var($value,FILTER_VALIDATE_EMAIL); }
use Fandoogh\Support\{Settings, Entries};
Settings::$value=['enabled'=>true,'webhook_secret'=>str_repeat('a',48),'provider'=>'bale','token'=>'token','admin_ids'=>['-123'],'admin_user_ids'=>['7'],'bot_order_tracking'=>true];
$webhook=new Webhook();
check($webhook->authorize(new WP_REST_Request([],str_repeat('a',48))), 'Valid secret rejected');
check($webhook->authorize(new WP_REST_Request([],null,str_repeat('a',48))), 'Header secret rejected');
check(!$webhook->authorize(new WP_REST_Request([],'wrong')), 'Wrong secret accepted');
check(!$webhook->authorize(new WP_REST_Request([],['bad'])), 'Malformed secret accepted');
Settings::$value['enabled']=false;
check(!$webhook->authorize(new WP_REST_Request([],str_repeat('a',48))), 'Disabled webhook accepted');
Settings::$value['enabled']=true;
$bot=hash('sha256','token');
$routeKey=hash('sha256','bale:'.$bot.':-123:88');
$routeIds[$routeKey]=[10];
$meta[10]=['_fa_support_routes'=>[['provider'=>'bale','bot_id'=>$bot,'chat_id'=>'-123','message_id'=>'88']], '_fa_support_kind'=>'chat','_fa_support_user'=>42];
function updateRequest(int $id,array $changes=[]):WP_REST_Request { return new WP_REST_Request(['update_id'=>$id,'message'=>array_replace_recursive(['text'=>'<b>Hello</b>','chat'=>['id'=>-123,'type'=>'group'],'from'=>['id'=>7],'reply_to_message'=>['message_id'=>88]],$changes)]); }
$webhook->receive(updateRequest(1,['from'=>['id'=>8]]));
$webhook->receive(updateRequest(2,['chat'=>['id'=>-456]]));
check(Entries::$created===[] && $queries===[], 'Unauthorized reply queried or persisted');
$webhook->receive(updateRequest(3));
check(count(Entries::$created)===1 && Entries::$created[0]['user']===42 && Entries::$created[0]['payload']['message']==='Hello', 'Reply wrong identity or unsafe text');
check($queries[0]['post_status']==='private' && $queries[0]['meta_value']===$routeKey, 'Private exact route missing');
check($meta[100]['_fa_support_sender']==='admin' && $meta[100]['_fa_support_delivery']==='not_required', 'Reply requeued');
$webhook->receive(updateRequest(3));
check(count(Entries::$created)===1, 'Replay duplicated reply');
Entries::$fail=true;
check($webhook->receive(updateRequest(4))->status===503, 'Failed storage acknowledged');
Entries::$fail=false;
check($webhook->receive(updateRequest(4))->status===200 && count(Entries::$created)===2, 'Failed update cannot retry');
check($options===[], 'Atomic locks retained');
foreach([5=>'/order 123 secret buyer@example.com',6=>'/order@my_bot 123 secret buyer@example.com',7=>'/order'] as $id=>$command) $webhook->receive(updateRequest($id,['text'=>$command,'chat'=>['id'=>55,'type'=>'private'],'from'=>['id'=>55],'reply_to_message'=>[]]));
check(count(Entries::$created)===2, 'Order credentials persisted');
$webhook->receive(updateRequest(8,['text'=>'Need help','chat'=>['id'=>56,'type'=>'private'],'from'=>['id'=>56],'reply_to_message'=>[]]));
check(Entries::$created[2]['user']===0 && Entries::$created[2]['payload']['bot_chat_id']==='56' && count(Entries::$notified)===1, 'Bot origin identity or dispatch incorrect');
$webhook->receive(new WP_REST_Request(['update_id'=>9,'message'=>['chat'=>['id'=>[]],'from'=>['id'=>7]]]));
check(count(Entries::$created)===3,'Malformed update persisted');
$meta[10]['_fa_support_user']=0;
$meta[10]['_fa_support_payload']=['bot_provider'=>'bale','bot_id'=>$bot,'bot_chat_id'=>'56'];
$sentBefore=count(Fandoogh\Support\Messaging::$sent);
$webhook->receive(updateRequest(10));
$botResponse=Fandoogh\Support\Messaging::$sent[$sentBefore];
check($botResponse===['text'=>'Hello','chat'=>'56'], 'Bot reply forwarded to wrong origin or unsafe text');
$meta[10]['_fa_support_payload']['bot_id']='other_bot';
$webhook->receive(updateRequest(11));
check(count(Fandoogh\Support\Messaging::$sent)===$sentBefore+1, 'Reply leaked across bot token rotation');
require __DIR__.'/../app/Support/Chat.php';
$wpdb=new class { public string $posts='posts';public string $postmeta='postmeta';public string $sql='';public array $args=[];public function prepare($sql,...$args){$this->sql=$sql;$this->args=$args;return $sql;}public function get_col($sql){return [100];} };
$meta[100]['_fa_support_payload']=['message'=>'Hello'];
$messages=Fandoogh\Support\Chat::messages(42,99);
check(str_contains($wpdb->sql,"post_status = 'private'") && str_contains($wpdb->sql,"meta_key='_fa_support_user'") && str_contains($wpdb->sql,'ORDER BY p.ID ASC LIMIT 50'),'Private bounded chat query absent');
check($wpdb->args===[99,'42'],'Chat user or cursor ignored');
check($messages[0]===['id'=>100,'sender'=>'admin','message'=>'Hello'],'Chat response malformed');
echo "Support webhook authorization, routing, replay, retries, commands, ownership and chat privacy tests passed.\n";
