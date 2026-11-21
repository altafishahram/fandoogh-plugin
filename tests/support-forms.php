<?php
declare(strict_types=1);
define('ABSPATH',__DIR__);
class WP_Error { public function __construct(public string $code,public string $message) {} public function get_error_message() { return $this->message; } }
function sanitize_key($value) { return preg_replace('/[^a-z0-9_\-]/','',strtolower($value)); }
function sanitize_text_field($value) { return trim(strip_tags($value)); }
function sanitize_textarea_field($value) { return trim(strip_tags($value)); }
function is_email($value) { return filter_var($value,FILTER_VALIDATE_EMAIL); }
require dirname(__DIR__).'/app/Support/Forms/Schema.php';
use Fandoogh\Support\Forms\Schema;
function check($condition,$message) { if (!$condition) throw new RuntimeException($message); }
$schema=Schema::defaults();
$valid=['name'=>'Ali','email'=>'ali@example.com','message'=>'Hello'];
check(is_array(Schema::validate($schema,$valid)),'Valid form rejected');
check(Schema::validate($schema,$valid+['admin'=>'1']) instanceof WP_Error,'Forged field accepted');
check(Schema::validate($schema,array_merge($valid,['name'=>['nested']])) instanceof WP_Error,'Nested value accepted');
check(Schema::validate($schema,array_merge($valid,['email'=>'bad'])) instanceof WP_Error,'Bad email accepted');
check(Schema::validate($schema,array_merge($valid,['message'=>str_repeat('x',5001)])) instanceof WP_Error,'Oversized message accepted');
check(is_array(Schema::validate($schema,array_merge($valid,['name'=>str_repeat('ف',400)]))),'Valid Persian short field rejected');
check(Schema::validate($schema,array_merge($valid,['name'=>str_repeat('ف',501)])) instanceof WP_Error,'Oversized Persian short field accepted');
check(is_array(Schema::validate($schema,array_merge($valid,['message'=>str_repeat('ف',4000)]))),'Valid Persian textarea rejected');
check(Schema::validate($schema,array_merge($valid,['message'=>"\xff\xfe"])) instanceof WP_Error,'Malformed UTF-8 accepted');
check(Schema::validate($schema,array_merge($valid,['name'=>''])) instanceof WP_Error,'Required field accepted');
$clean=Schema::clean([['key'=>'x','label'=>'X','type'=>'select','options'=>['A','B']],['key'=>'x','label'=>'duplicate','type'=>'text'],['key'=>'evil','label'=>'Evil','type'=>'upload']]);
check(count($clean)===1,'Invalid or duplicate schema accepted');
check(Schema::validate($clean,['x'=>'C']) instanceof WP_Error,'Forged select value accepted');
check(Schema::validate($clean,['x'=>'A'])===['X'=>'A'],'Valid select rejected');
check(count(Schema::clean(array_fill(0,40,['key'=>'x','label'=>'X','type'=>'text'])))===1,'Duplicate keys not removed');
check(Schema::validate($schema,array_merge($valid,['message'=>'<script>alert(1)</script>Text']))['پیام']==='alert(1)Text','Unsafe markup retained');
$checkbox=Schema::clean([['key'=>'agree','label'=>'Accept','type'=>'checkbox','required'=>true]]);
check(Schema::validate($checkbox,[]) instanceof WP_Error,'Required unchecked checkbox accepted');
check(Schema::validate($checkbox,['agree'=>'on']) instanceof WP_Error,'Forged checkbox accepted');
check(Schema::validate($checkbox,['agree'=>'1'])===['Accept'=>'1'],'Checked checkbox rejected');
$number=Schema::clean([['key'=>'n','label'=>'Number','type'=>'number']]);
check(Schema::validate($number,['n'=>'1e300']) instanceof WP_Error,'Exponential numeric payload accepted');
check(Schema::validate($number,['n'=>'-2.5'])===['Number'=>'-2.5'],'Valid decimal rejected');
$collision=Schema::clean([['key'=>'a','label'=>'Same','type'=>'text'],['key'=>'b','label'=>'Same','type'=>'text'],['key'=>'c','label'=>'Same (#b-1)','type'=>'text']]);
check(count(Schema::validate($collision,['a'=>'1','b'=>'2','c'=>'3']))===3,'Label collision lost submitted data');
$rows=[]; for ($i=0;$i<40;$i++) $rows[]=['key'=>'field'.$i,'label'=>'Field '.$i,'type'=>'text'];
check(count(Schema::clean($rows))===30,'Schema field count limit ignored');
echo "Support form schema security checks passed.\n";

// Exercise the real shared persistence API, including its accepted kind list.
if (!function_exists('mb_substr')) { function mb_substr($text,$start,$length) { return Schema::truncate($text,$start,$length); } }
function is_wp_error($value) { return $value instanceof WP_Error; }
$persisted=[]; $posts=[]; $failInsert=false;
function wp_insert_post($post,$error=false) { global $posts,$failInsert; if ($failInsert) return new WP_Error('failed','Failed'); $posts[123]=$post; return 123; }
function update_post_meta($id,$key,$value) { global $persisted; $persisted[$id][$key]=$value; return true; }
function wp_delete_post($id,$force) {}
function get_post_type($id) { return ''; } // Avoid remote queue execution in this persistence test.
function esc_url_raw($value) { return $value; }
function wp_get_referer() { return 'https://external.example/form'; }
function wp_parse_url($url,$component) { return parse_url($url,$component); }
function home_url() { return 'https://site.example'; }
function get_current_user_id() { return 0; }
function absint($value) { return abs((int)$value); }
function wp_unslash($value) { return $value; }
function wp_verify_nonce($nonce,$action) { return $nonce==='valid'; }
function get_post($id) { return $id===7?(object)['ID'=>7,'post_type'=>'fa_support_form','post_status'=>'publish','post_title'=>'Native']:null; }
function get_post_meta($id,$key,$single=true) { global $persisted; return $id===7 && $key==='_fa_support_form'?Schema::defaults():($persisted[$id][$key]??''); }
$rateCount=0;
function get_transient($key) { global $rateCount; return $rateCount; }
function set_transient($key,$value,$ttl) { global $rateCount; $rateCount=$value; return true; }
function wp_salt($scheme) { return 'test-salt'; }
define('MINUTE_IN_SECONDS',60);
class JsonResult extends RuntimeException { public function __construct(public bool $success,public array $data,public int $status) { parent::__construct('JSON response'); } }
function wp_send_json_error($data,$status=200) { throw new JsonResult(false,$data,$status); }
function wp_send_json_success($data,$status=200) { throw new JsonResult(true,$data,$status); }
eval('namespace ElementorPro\\Modules\\Forms\\Classes; abstract class Action_Base {}');
require dirname(__DIR__).'/app/Support/Entries.php';
require dirname(__DIR__).'/app/Support/Forms/ElementorAction.php';
$record=new class {
    public array $fields=['name'=>['title'=>'Name','value'=>'Ali','type'=>'text'],'choices'=>['title'=>'Choices','value'=>['A','B'],'type'=>'checkbox'],'password'=>['title'=>'Secret','value'=>'secret','type'=>'password'],'upload'=>['title'=>'Upload','value'=>['private.pdf'],'type'=>'upload']];
    public function get($key) { return $key==='fields'?$this->fields:['id'=>'widget123']; }
    public function get_form_settings($key) { return 'Contact'; }
};
$handler=new class { public array $errors=[]; public function add_error_message($message) { $this->errors[]=$message; } };
$action=new \Fandoogh\Support\Forms\ElementorAction();
$action->run($record,$handler);
check(!$handler->errors,'Pro action failed real Entries accepted-kind validation');
check($persisted[123]['_fa_support_kind']==='form','Wrong persisted kind');
check($persisted[123]['_fa_support_payload']['source']==='elementor_pro','Source marker missing');
check($persisted[123]['_fa_support_payload']['fields']===['Name'=>'Ali','Choices'=>'A, B'],'Flat multiple choices lost or sensitive field persisted');
check($persisted[123]['_fa_support_payload']['source_url']==='','External referer retained');
check($posts[123]['post_status']==='private','Entry not private');
$failInsert=true; $action->run($record,$handler);
check(count($handler->errors)===1,'Persistence failure not reported by action');
$failInsert=false; $record->fields=['x'=>['type'=>'checkbox','value'=>[['nested']]]];
$action->run($record,$handler);
check(count($handler->errors)===2,'Nested choice payload accepted');
echo "Elementor Pro action real persistence checks passed.\n";

require dirname(__DIR__).'/app/Support/Forms/Application.php';
$application=new \Fandoogh\Support\Forms\Application();
$native=['form_id'=>'7','nonce'=>'valid','website'=>'','fields'=>$valid,'source_url'=>'https://site.example/contact'];
function submitCase($post): JsonResult {
    global $application;
    $_POST=$post;
    try { $application->submit(); } catch (JsonResult $result) { return $result; }
    throw new RuntimeException('Submit did not terminate via JSON');
}
$persisted=[];
check(submitCase(array_merge($native,['nonce'=>'bad']))->status===403,'Bad nonce accepted');
check(!$persisted,'Invalid nonce persisted data');
check(submitCase(array_merge($native,['website'=>'spam']))->status===400,'Honeypot accepted');
check(submitCase(array_merge($native,['form_id'=>'8']))->status===404,'Unknown form accepted');
$rateCount=10;
check(submitCase($native)->status===429,'Rate limit ignored');
$rateCount=0;
check(submitCase(array_merge($native,['fields'=>$valid+['forged'=>'1']]))->status===422,'Forged field accepted at endpoint');
check(submitCase(array_merge($native,['fields'=>array_merge($valid,['name'=>['nested']])]))->status===422,'Nested field accepted at endpoint');
check(!$persisted,'Rejected endpoint request persisted data');
$result=submitCase($native);
check($result->success,'Valid guest submission failed');
check($posts[123]['post_author']===0 && $posts[123]['post_status']==='private','Guest submission not private');
check($persisted[123]['_fa_support_payload']['fields']===['نام'=>'Ali','ایمیل'=>'ali@example.com','پیام'=>'Hello'],'Native payload not persisted');
$failInsert=true;
check(submitCase($native)->status===500,'Native persistence failure not reported');
echo "Native AJAX endpoint security and real persistence checks passed.\n";
