<?php
declare(strict_types=1);
namespace Fandoogh\Support\Forms;
defined('ABSPATH') || exit;

final class Widget extends \Elementor\Widget_Base
{
    public function get_name(): string { return 'fandoogh_support_form'; }
    public function get_title(): string { return 'فرم فندق'; }
    public function get_icon(): string { return 'eicon-form-horizontal'; }
    public function get_categories(): array { return ['general']; }
    protected function register_controls(): void
    {
        $this->start_controls_section('form',['label'=>'فرم']);
        $this->add_control('form_id',['label'=>'شناسه فرم منتشرشده','type'=>\Elementor\Controls_Manager::NUMBER,'min'=>1]);
        $this->end_controls_section();
    }
    protected function render(): void
    {
        $settings=$this->get_settings_for_display();
        echo (new Application())->render(['id'=>$settings['form_id']??0]);
    }
}
