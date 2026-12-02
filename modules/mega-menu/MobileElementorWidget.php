<?php

declare(strict_types=1);

namespace Fandoogh\Modules\MegaMenu;

use Elementor\Controls_Manager;
use Fandoogh\Elementor\Widget;

defined('ABSPATH') || exit;

final class MobileElementorWidget extends Widget
{
    public function get_name(): string { return 'fa-mobile-category-menu'; }
    public function get_title(): string { return __('منوی دسته‌بندی موبایل فندق', 'fandoogh'); }
    public function get_icon(): string { return 'eicon-menu-bar'; }
    public function get_style_depends(): array { return ['fa-mobile-category-menu']; }
    public function get_script_depends(): array { return ['fa-mobile-category-menu']; }

    protected function registerWidgetControls(): void
    {
        $this->start_controls_section('content', ['label' => __('محتوا', 'fandoogh')]);
        $this->add_control('home_label', ['label' => __('عنوان خانه در مسیر', 'fandoogh'), 'type' => Controls_Manager::TEXT, 'default' => __('خانه', 'fandoogh')]);
        $this->add_control('show_category_images', ['label' => __('نمایش تصاویر دسته‌بندی', 'fandoogh'), 'type' => Controls_Manager::SWITCHER, 'label_on' => __('نمایش', 'fandoogh'), 'label_off' => __('عدم نمایش', 'fandoogh'), 'return_value' => 'yes', 'default' => '']);
        $this->add_control('category_ids', ['label' => __('دسته‌های اصلی نمایشی', 'fandoogh'), 'type' => Controls_Manager::SELECT2, 'multiple' => true, 'options' => self::categoryOptions(), 'description' => __('خالی بگذارید تا انتخاب پنل افزونه استفاده شود.', 'fandoogh')]);
        $this->end_controls_section();

        $this->registerLegacyCompatibilityControls();

        $this->start_controls_section('style_mobile_container', ['label' => __('ظرف اصلی منو', 'fandoogh'), 'tab' => Controls_Manager::TAB_STYLE]);
        StyleControls::background($this, 'mobile_container_background', 'پس‌زمینه', '{{WRAPPER}} .fa-mobile-nav');
        StyleControls::color($this, 'mobile_container_text', 'رنگ متن پیش‌فرض', '{{WRAPPER}} .fa-mobile-nav');
        StyleControls::dimensions($this, 'mobile_container_padding', 'پدینگ ظرف', '{{WRAPPER}} .fa-mobile-nav', 'padding');
        StyleControls::dimensions($this, 'mobile_container_margin', 'مارجین ظرف', '{{WRAPPER}} .fa-mobile-nav', 'margin');
        StyleControls::slider($this, 'mobile_container_width', 'عرض ظرف', '{{WRAPPER}} .fa-mobile-nav', 'width');
        StyleControls::slider($this, 'mobile_container_min_height', 'حداقل ارتفاع ظرف', '{{WRAPPER}} .fa-mobile-nav', 'min-height');
        $this->end_controls_section();

        $this->start_controls_section('style_mobile_header', ['label' => __('سربرگ و مسیر دسته‌ها', 'fandoogh'), 'tab' => Controls_Manager::TAB_STYLE]);
        StyleControls::dimensions($this, 'mobile_header_padding', 'پدینگ سربرگ', '{{WRAPPER}} .fa-mobile-nav-header', 'padding');
        StyleControls::border($this, 'mobile_header_border', 'حاشیه سربرگ', '{{WRAPPER}} .fa-mobile-nav-header');
        StyleControls::typography($this, 'mobile_crumb_typography', 'تایپوگرافی مسیر', '{{WRAPPER}} .fa-mobile-nav-crumb');
        StyleControls::color($this, 'mobile_crumb_color', 'رنگ مسیر', '{{WRAPPER}} .fa-mobile-nav-crumb');
        StyleControls::color($this, 'mobile_back_color', 'رنگ دکمه بازگشت', '{{WRAPPER}} .fa-mobile-nav-back');
        StyleControls::typography($this, 'mobile_back_typography', 'تایپوگرافی دکمه بازگشت', '{{WRAPPER}} .fa-mobile-nav-back');
        $this->end_controls_section();

        $this->start_controls_section('style_mobile_items', ['label' => __('آیتم‌های دسته‌بندی', 'fandoogh'), 'tab' => Controls_Manager::TAB_STYLE]);
        StyleControls::background($this, 'mobile_item_background', 'پس‌زمینه آیتم', '{{WRAPPER}} .fa-mobile-nav-item');
        StyleControls::color($this, 'mobile_item_text_color', 'رنگ متن', '{{WRAPPER}} .fa-mobile-nav-item');
        StyleControls::typography($this, 'mobile_item_typography', 'تایپوگرافی', '{{WRAPPER}} .fa-mobile-nav-item');
        StyleControls::dimensions($this, 'mobile_item_padding_control', 'پدینگ آیتم', '{{WRAPPER}} .fa-mobile-nav-item', 'padding');
        StyleControls::dimensions($this, 'mobile_item_margin_control', 'مارجین آیتم', '{{WRAPPER}} .fa-mobile-nav-item', 'margin');
        StyleControls::slider($this, 'mobile_item_width', 'عرض آیتم', '{{WRAPPER}} .fa-mobile-nav-item', 'width');
        StyleControls::slider($this, 'mobile_item_min_height', 'حداقل ارتفاع آیتم', '{{WRAPPER}} .fa-mobile-nav-item', 'min-height');
        StyleControls::gap($this, 'mobile_item_gap_control', 'فاصله تصویر و متن', '{{WRAPPER}} .fa-mobile-nav-item');
        StyleControls::border($this, 'mobile_item_border', 'حاشیه آیتم', '{{WRAPPER}} .fa-mobile-nav-item');
        $this->add_control('mobile_item_hover_heading', ['label' => __('حالت هاور و انتخاب‌شده', 'fandoogh'), 'type' => Controls_Manager::HEADING, 'separator' => 'before']);
        StyleControls::background($this, 'mobile_item_hover_background', 'پس‌زمینه هاور', '{{WRAPPER}} .fa-mobile-nav-item:hover');
        StyleControls::color($this, 'mobile_item_hover_color_control', 'رنگ متن هاور', '{{WRAPPER}} .fa-mobile-nav-item:hover');
        StyleControls::background($this, 'mobile_item_active_background', 'پس‌زمینه انتخاب‌شده', '{{WRAPPER}} .fa-mobile-nav-item.is-selected');
        StyleControls::color($this, 'mobile_item_active_color_control', 'رنگ متن انتخاب‌شده', '{{WRAPPER}} .fa-mobile-nav-item.is-selected');
        $this->end_controls_section();

        $this->start_controls_section('style_mobile_images', ['label' => __('تصاویر و آیکون‌ها', 'fandoogh'), 'tab' => Controls_Manager::TAB_STYLE]);
        StyleControls::slider($this, 'mobile_image_width', 'عرض تصویر', '{{WRAPPER}} .fa-mobile-nav-image', 'width');
        StyleControls::slider($this, 'mobile_image_height', 'ارتفاع تصویر', '{{WRAPPER}} .fa-mobile-nav-image', 'height');
        StyleControls::slider($this, 'mobile_image_radius_control', 'گردی تصویر', '{{WRAPPER}} .fa-mobile-nav-image', 'border-radius');
        StyleControls::select($this, 'mobile_image_fit', 'نحوه نمایش تصویر', '{{WRAPPER}} .fa-mobile-nav-image', 'object-fit', ['cover' => 'پر کردن کادر', 'contain' => 'نمایش کامل']);
        StyleControls::color($this, 'mobile_icon_color_control', 'رنگ آیکون و فلش', '{{WRAPPER}} .fa-mobile-nav-item > .dashicons');
        StyleControls::slider($this, 'mobile_icon_size', 'اندازه آیکون', '{{WRAPPER}} .fa-mobile-nav-item > .dashicons', 'font-size');
        $this->end_controls_section();
    }

    /** Keep settings saved by earlier versions available to Elementor. */
    private function registerLegacyCompatibilityControls(): void
    {
        $legacy = [
            'mobile_bg' => '--fa-mobile-nav-bg', 'mobile_text_color' => '--fa-mobile-nav-color', 'mobile_border_color' => '--fa-mobile-nav-border',
            'mobile_item_bg' => '--fa-mobile-nav-item-bg', 'mobile_item_hover_bg' => '--fa-mobile-nav-item-hover-bg', 'mobile_item_hover_color' => '--fa-mobile-nav-item-hover-color',
            'mobile_item_active_bg' => '--fa-mobile-nav-item-active-bg', 'mobile_item_active_color' => '--fa-mobile-nav-item-active-color', 'mobile_icon_color' => '--fa-mobile-nav-icon-color',
            'mobile_image_size' => '--fa-mobile-nav-image-size', 'mobile_image_radius' => '--fa-mobile-nav-image-radius', 'mobile_item_radius' => '--fa-mobile-nav-item-radius',
            'mobile_item_padding' => '--fa-mobile-nav-item-padding', 'mobile_item_gap' => '--fa-mobile-nav-item-gap', 'mobile_font_size' => '--fa-mobile-nav-font-size',
        ];
        foreach ($legacy as $name => $variable) {
            $this->add_control($name, [
                'type' => Controls_Manager::HIDDEN,
                'selectors' => ['{{WRAPPER}} .fa-mobile-nav' => $variable . ': {{VALUE}}' . (in_array($name, ['mobile_image_size', 'mobile_image_radius', 'mobile_item_radius', 'mobile_item_padding', 'mobile_item_gap', 'mobile_font_size'], true) ? 'px' : '') . ' !important;'],
            ]);
        }
    }

    protected function renderWidget(): void
    {
        $settings = $this->get_settings_for_display();
        echo MobileRenderer::render([
            'home_label' => sanitize_text_field((string) ($settings['home_label'] ?? '')),
            'category_ids' => array_values(array_filter(array_map('absint', (array) ($settings['category_ids'] ?? [])))),
            'show_category_images' => ($settings['show_category_images'] ?? '') === 'yes',
        ]);
    }

    /** @return array<int, string> */
    private static function categoryOptions(): array
    {
        $options = [];
        foreach (Repository::parentCategories(false) as $category) {
            $options[$category->term_id] = $category->name;
        }
        return $options;
    }
}
