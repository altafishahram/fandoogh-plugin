<?php
declare(strict_types=1);
namespace Fandoogh\Support\Forms;
use Fandoogh\Support\Entries;
defined('ABSPATH') || exit;

final class Application
{
    public function boot(): void
    {
        $this->register();
        add_action('add_meta_boxes_fa_support_form',[$this,'boxes']);
        add_action('save_post_fa_support_form',[$this,'save']);
        add_shortcode('fa_form',[$this,'render']);
        add_action('wp_ajax_fa_support_form_submit',[$this,'submit']);
        add_action('wp_ajax_nopriv_fa_support_form_submit',[$this,'submit']);
        add_action('elementor/widgets/register',function($manager){
            if (class_exists('Elementor\\Widget_Base')) $manager->register(new Widget());
        });
        add_action('elementor_pro/forms/actions/register',function($registrar){
            if (class_exists('ElementorPro\\Modules\\Forms\\Classes\\Action_Base')) $registrar->register(new ElementorAction());
        });
    }
    public function register(): void
    {
        register_post_type('fa_support_form',['labels'=>['name'=>'فرم‌های فندق','singular_name'=>'فرم','add_new_item'=>'افزودن فرم'],'public'=>false,'show_ui'=>true,'show_in_menu'=>'fa','supports'=>['title'],'capabilities'=>array_fill_keys(['edit_post','read_post','delete_post','edit_posts','edit_others_posts','publish_posts','read_private_posts','delete_posts','delete_private_posts','delete_published_posts','delete_others_posts','edit_private_posts','edit_published_posts'],'manage_options'),'map_meta_cap'=>false]);
    }
    public function boxes(): void { add_meta_box('fa-form-fields','فیلدهای فرم',[$this,'editor'],'fa_support_form'); }
    public function editor($post): void
    {
        wp_nonce_field('fa_form_save','fa_form_nonce');
        $schema=get_post_meta($post->ID,'_fa_support_form',true);
        $schema=is_array($schema)?Schema::clean($schema):Schema::defaults();
        echo '<p>شورت‌کد: <code>'.esc_html('[fa_form id="'.$post->ID.'"]').'</code></p><p>حداکثر ۳۰ فیلد؛ گزینه‌های فیلد انتخابی را در خطوط جدا وارد کنید.</p><div id="fa-form-rows">';
        foreach ($schema as $i=>$field) $this->row($i,$field);
        echo '</div><button type="button" class="button" id="fa-form-add">افزودن فیلد</button><template id="fa-form-template">';
        $this->row('__INDEX__',['key'=>'','label'=>'','type'=>'text','required'=>false,'options'=>[]]);
        echo '</template><script>(function(){const rows=document.getElementById("fa-form-rows");let index='.count($schema).';document.getElementById("fa-form-add").onclick=function(){if(rows.children.length>=30)return;rows.insertAdjacentHTML("beforeend",document.getElementById("fa-form-template").innerHTML.replaceAll("__INDEX__",String(index++)));};rows.onclick=function(e){if(e.target.classList.contains("fa-remove-field"))e.target.closest("fieldset").remove();};})();</script>';
    }
    private function row($i,array $field): void
    {
        $prefix='fa_fields['.$i.']';
        echo '<fieldset style="border:1px solid #ccc;padding:12px;margin:8px 0"><label>شناسه انگلیسی <input required name="'.esc_attr($prefix.'[key]').'" value="'.esc_attr($field['key']).'"></label> <label>عنوان <input required name="'.esc_attr($prefix.'[label]').'" value="'.esc_attr($field['label']).'"></label> <label>نوع <select name="'.esc_attr($prefix.'[type]').'">';
        foreach (Schema::TYPES as $type) echo '<option value="'.esc_attr($type).'" '.selected($field['type'],$type,false).'>'.esc_html($type).'</option>';
        echo '</select></label> <label><input type="checkbox" name="'.esc_attr($prefix.'[required]').'" value="1" '.checked($field['required'],true,false).'> الزامی</label><p><label>گزینه‌ها <textarea name="'.esc_attr($prefix.'[options]').'">'.esc_textarea(implode("\n",$field['options'])).'</textarea></label></p><button type="button" class="button fa-remove-field">حذف فیلد</button></fieldset>';
    }
    public function save(int $id): void
    {
        if (!current_user_can('manage_options') || wp_is_post_revision($id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) return;
        $nonce=$_POST['fa_form_nonce']??null;
        if (!is_string($nonce) || !wp_verify_nonce($nonce,'fa_form_save')) return;
        update_post_meta($id,'_fa_support_form',Schema::clean(wp_unslash($_POST['fa_fields']??[])));
    }
    public function render($atts=[]): string
    {
        $atts=shortcode_atts(['id'=>0],is_array($atts)?$atts:[]);
        $id=is_scalar($atts['id'])?absint($atts['id']):0;
        $post=get_post($id);
        if (!$post || $post->post_type!=='fa_support_form' || $post->post_status!=='publish') return '';
        $schema=Schema::clean(get_post_meta($id,'_fa_support_form',true));
        if (!$schema) return '';
        wp_enqueue_script('fa-support-forms',FA_URL.'assets/frontend/js/support-forms.js',[],FA_VERSION,true);
        wp_enqueue_style('fa-support-forms',FA_URL.'assets/frontend/css/support-forms.css',[],FA_VERSION);
        $uid=wp_unique_id('fa-form-');
        $html='<form class="fa-support-form" method="post" action="'.esc_url(admin_url('admin-ajax.php')).'" dir="rtl"><input type="hidden" name="action" value="fa_support_form_submit"><input type="hidden" name="form_id" value="'.$id.'"><input type="hidden" name="nonce" value="'.esc_attr(wp_create_nonce('fa_form_'.$id)).'"><input type="hidden" name="source_url" value="'.esc_url(get_permalink()).'"><div class="fa-form-trap" aria-hidden="true"><label>این قسمت را خالی بگذارید<input name="website" tabindex="-1" autocomplete="off"></label></div>';
        foreach ($schema as $field) {
            $key=$field['key']; $type=$field['type']; $fid=$uid.$key;
            $attrs=' id="'.esc_attr($fid).'" name="fields['.esc_attr($key).']"'.($field['required']?' required':'');
            $html.='<div class="fa-form-field"><label for="'.esc_attr($fid).'">'.esc_html($field['label']).($field['required']?' *':'').'</label>';
            if ($type==='textarea') $html.='<textarea'.$attrs.' maxlength="5000" rows="5"></textarea>';
            elseif ($type==='select') {
                $html.='<select'.$attrs.'><option value="">انتخاب کنید</option>';
                foreach ($field['options'] as $option) $html.='<option value="'.esc_attr($option).'">'.esc_html($option).'</option>';
                $html.='</select>';
            } else $html.='<input type="'.esc_attr($type).'"'.$attrs.($type==='checkbox'?' value="1"':($type==='number'?' step="any"':' maxlength="500"')).'>';
            $html.='</div>';
        }
        return $html.'<button type="submit">ارسال درخواست</button><p class="fa-form-status" role="status" aria-live="polite"></p></form>';
    }
    public function submit(): void
    {
        $raw=wp_unslash($_POST);
        $id=is_scalar($raw['form_id']??null)?absint($raw['form_id']):0;
        if (!is_string($raw['nonce']??null) || !wp_verify_nonce($raw['nonce'],'fa_form_'.$id)) wp_send_json_error(['message'=>'اعتبار فرم منقضی شده؛ صفحه را تازه‌سازی کنید.'],403);
        if (!is_string($raw['website']??'') || ($raw['website']??'')!=='') wp_send_json_error(['message'=>'ارسال فرم معتبر نیست.'],400);
        $post=get_post($id);
        if (!$post || $post->post_type!=='fa_support_form' || $post->post_status!=='publish') wp_send_json_error(['message'=>'فرم در دسترس نیست.'],404);
        $ip=is_string($_SERVER['REMOTE_ADDR']??null)?$_SERVER['REMOTE_ADDR']:'';
        $key='fa_form_rate_'.hash_hmac('sha256',$ip.'|'.get_current_user_id(),wp_salt('nonce'));
        $count=(int)get_transient($key);
        if ($count>=10) wp_send_json_error(['message'=>'تعداد درخواست‌ها زیاد است؛ چند دقیقه بعد تلاش کنید.'],429);
        set_transient($key,$count+1,10*MINUTE_IN_SECONDS);
        $schema=Schema::clean(get_post_meta($id,'_fa_support_form',true));
        if (!$schema) wp_send_json_error(['message'=>'فرم فیلد معتبری ندارد.'],400);
        $fields=Schema::validate($schema,$raw['fields']??[]);
        if (is_wp_error($fields)) wp_send_json_error(['message'=>$fields->get_error_message()],422);
        $source=is_string($raw['source_url']??null)?esc_url_raw(substr($raw['source_url'],0,2000)):'';
        if (wp_parse_url($source,PHP_URL_HOST)!==wp_parse_url(home_url(),PHP_URL_HOST)) $source='';
        $entry=Entries::create('form',['form_id'=>$id,'form_name'=>$post->post_title,'fields'=>$fields,'source_url'=>$source],get_current_user_id());
        if (is_wp_error($entry) || !$entry) wp_send_json_error(['message'=>'ذخیره درخواست انجام نشد؛ دوباره تلاش کنید.'],500);
        Entries::notify($entry);
        wp_send_json_success(['message'=>'درخواست شما ثبت شد.']);
    }
}

