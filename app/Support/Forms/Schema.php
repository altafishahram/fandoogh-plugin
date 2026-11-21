<?php
declare(strict_types=1);
namespace Fandoogh\Support\Forms;
defined('ABSPATH') || exit;

final class Schema
{
    public const TYPES = ['text','email','tel','textarea','select','checkbox','number'];
    public static function truncate(string $value,int $start,int $length): string
    {
        $characters=preg_split('//u',$value,-1,PREG_SPLIT_NO_EMPTY);
        return is_array($characters)?implode('',array_slice($characters,$start,$length)):substr($value,$start,$length);
    }
    public static function validLength(string $value,int $limit): bool
    {
        // Bound bytes before UTF-8 inspection, then count characters like HTML maxlength.
        if (strlen($value)>$limit*4) return false;
        $count=preg_match_all('/./us',$value);
        return $count!==false && $count<=$limit;
    }
    public static function defaults(): array
    {
        return [['key'=>'name','label'=>'نام','type'=>'text','required'=>true,'options'=>[]],['key'=>'email','label'=>'ایمیل','type'=>'email','required'=>true,'options'=>[]],['key'=>'message','label'=>'پیام','type'=>'textarea','required'=>true,'options'=>[]]];
    }
    public static function clean($rows): array
    {
        if (!is_array($rows)) return [];
        $result=[];
        foreach (array_slice($rows,0,30) as $row) {
            if (!is_array($row)) continue;
            $key=is_scalar($row['key']??null)?substr(sanitize_key((string)$row['key']),0,60):'';
            $label=is_scalar($row['label']??null)?Schema::truncate(sanitize_text_field((string)$row['label']),0,150):'';
            $type=is_string($row['type']??null)?$row['type']:'';
            if (!$key || !$label || isset($result[$key]) || !in_array($type,self::TYPES,true)) continue;
            $raw=$row['options']??[];
            if (is_string($raw)) $raw=explode("\n",$raw);
            $options=[];
            foreach (is_array($raw)?array_slice($raw,0,50):[] as $option) {
                if (!is_scalar($option)) continue;
                $option=Schema::truncate(sanitize_text_field((string)$option),0,150);
                if ($option!=='') $options[]=$option;
            }
            $result[$key]=['key'=>$key,'label'=>$label,'type'=>$type,'required'=>!empty($row['required']),'options'=>array_values(array_unique($options))];
        }
        return array_values($result);
    }
    /** Reject unknown keys and non-scalar values; validate only the saved schema. */
    public static function validate(array $schema, $values)
    {
        if (!is_array($values) || count($values)>30) return new \WP_Error('fields','ساختار اطلاعات فرم معتبر نیست.');
        $allowed=array_column($schema,'key');
        foreach ($values as $key=>$value) if (!in_array($key,$allowed,true) || !is_string($value)) return new \WP_Error('fields','اطلاعات فرم معتبر نیست.');
        $fields=[];
        foreach ($schema as $field) {
            $raw=trim($values[$field['key']]??'');
            $limit=$field['type']==='textarea'?5000:500;
            if (!self::validLength($raw,$limit)) return new \WP_Error('length','مقدار «'.$field['label'].'» طولانی است یا نویسه نامعتبر دارد.');
            $value=$field['type']==='textarea'?sanitize_textarea_field($raw):sanitize_text_field($raw);
            if ($field['required'] && $value==='') return new \WP_Error('required','فیلد «'.$field['label'].'» الزامی است.');
            if ($value!=='') {
                if ($field['type']==='email' && !is_email($value)) return new \WP_Error('email','ایمیل معتبر وارد کنید.');
                if ($field['type']==='number' && !preg_match('/^-?\d+(?:\.\d+)?$/D',$value)) return new \WP_Error('number','عدد معتبر وارد کنید.');
                if ($field['type']==='checkbox' && $value!=='1') return new \WP_Error('checkbox','مقدار گزینه معتبر نیست.');
                if ($field['type']==='select' && !in_array($value,$field['options'],true)) return new \WP_Error('select','گزینه انتخاب‌شده معتبر نیست.');
            }
            // Keep duplicate labels distinct in the associative payload.
            $label=$field['label'];
            $suffix=0;
            while (array_key_exists($label,$fields)) $label=$field['label'].' (#'.$field['key'].'-'.++$suffix.')';
            $fields[$label]=$value;
        }
        return $fields;
    }
}

