<?php
declare(strict_types=1);
namespace Fandoogh\Support\Forms;
use Fandoogh\Support\Entries;
defined('ABSPATH') || exit;

final class ElementorAction extends \ElementorPro\Modules\Forms\Classes\Action_Base
{
    public function get_name() { return 'fandoogh_support'; }
    public function get_label() { return 'ثبت و اعلان فندق'; }
    public function register_settings_section($widget) {}
    public function on_export($element) { return $element; }
    public function run($record,$ajax_handler)
    {
        $raw=$record->get('fields');
        if (!is_array($raw) || count($raw)>30) {
            $ajax_handler->add_error_message('فرم فندق حداکثر ۳۰ فیلد را پشتیبانی می‌کند.');
            return;
        }
        $fields=[];
        foreach ($raw as $key=>$field) {
            if (is_array($field) && in_array($field['type']??'',['upload','password'],true)) continue;
            if (!is_array($field) || (!is_scalar($field['value']??null) && !is_array($field['value']??null))) {
                $ajax_handler->add_error_message('نوع فیلد فرم برای ثبت در فندق پشتیبانی نمی‌شود.');
                return;
            }
            // Attachment payloads are deliberately not persisted or delivered.
            $rawValue=$field['value'];
            if (is_array($rawValue)) {
                if (count($rawValue)>50 || array_filter($rawValue,static fn($value)=>!is_scalar($value))) {
                    $ajax_handler->add_error_message('مقدار گزینه‌های فرم معتبر نیست.');
                    return;
                }
                $value=implode(', ',array_map(static fn($value)=>(string)$value,$rawValue));
            } else $value=(string)$rawValue;
            if (!Schema::validLength($value,5000)) {
                $ajax_handler->add_error_message('مقدار فیلد بیش از حد طولانی است.');
                return;
            }
            if (($field['type']??'')==='email' && $value!=='' && !is_email($value)) {
                $ajax_handler->add_error_message('ایمیل معتبر وارد کنید.');
                return;
            }
            $label=is_scalar($field['title']??null)?Schema::truncate(sanitize_text_field((string)$field['title']),0,150):sanitize_key((string)$key);
            $original=$label; $suffix=0;
            while (array_key_exists($label,$fields)) $label=$original.' (#'.sanitize_key((string)$key).'-'.++$suffix.')';
            $fields[$label]=sanitize_textarea_field($value);
        }
        if (!$fields) { $ajax_handler->add_error_message('فرم فیلد قابل ثبت ندارد.'); return; }
        $name=$record->get_form_settings('form_name');
        $source=esc_url_raw(wp_get_referer()?:'');
        if (wp_parse_url($source,PHP_URL_HOST)!==wp_parse_url(home_url(),PHP_URL_HOST)) $source='';
        $settings=$record->get('form_settings');
        $formId=is_array($settings) && is_scalar($settings['id']??null)?sanitize_text_field((string)$settings['id']):'';
        $entry=Entries::create('form',['source'=>'elementor_pro','form_id'=>$formId,'form_name'=>is_scalar($name)?Schema::truncate(sanitize_text_field((string)$name),0,200):'فرم المنتور','fields'=>$fields,'source_url'=>$source],get_current_user_id());
        if (is_wp_error($entry) || !$entry) { $ajax_handler->add_error_message('ذخیره درخواست در فندق انجام نشد؛ دوباره تلاش کنید.'); return; }
        Entries::notify($entry);
    }
}

