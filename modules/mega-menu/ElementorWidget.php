<?php

declare(strict_types=1);

namespace Fandoogh\Modules\MegaMenu;

use Elementor\Controls_Manager;
use Fandoogh\Elementor\Widget;

defined('ABSPATH') || exit;

final class ElementorWidget extends Widget
{
    public function get_name(): string { return 'fa-mega-menu'; }
    public function get_title(): string { return __('مگا منو فندق', 'fandoogh'); }
    public function get_icon(): string { return 'eicon-nav-menu'; }
    public function get_style_depends(): array { return ['fa-mega-menu']; }

    protected function registerWidgetControls(): void
    {
        $this->registerContentControls();
        $this->registerLegacyCompatibilityControls();
        $this->registerTriggerStyle();
        $this->registerDropdownStyle();
        $this->registerSidebarStyle();
        $this->registerContentStyle();
        $this->registerCategoryCardStyle();
        $this->registerBannerStyle();
        $this->registerCloseButtonStyle();
    }

    private function registerContentControls(): void
    {
        $this->start_controls_section('content', ['label' => __('محتوا', 'fandoogh')]);
        $this->add_control('button_text', ['label' => __('متن دکمه', 'fandoogh'), 'type' => Controls_Manager::TEXT, 'default' => __('دسته‌بندی محصولات', 'fandoogh')]);
        $this->add_control('button_icon', ['label' => __('آیکون دکمه', 'fandoogh'), 'type' => Controls_Manager::SELECT, 'options' => ['' => __('پیش‌فرض ماژول', 'fandoogh')] + Service::buttonIcons()]);
        $this->add_control('interaction_mode', ['label' => __('نحوه بازشدن منو', 'fandoogh'), 'type' => Controls_Manager::SELECT, 'options' => ['' => __('پیش‌فرض ماژول', 'fandoogh'), 'hover' => __('هاور', 'fandoogh'), 'click' => __('کلیک', 'fandoogh')], 'selectors' => ['{{WRAPPER}} .fa-mega-wrapper' => '--fa-mega-interaction-mode: {{VALUE}} !important;']]);
        $this->add_control('show_category_images', ['label' => __('نمایش تصاویر دسته‌بندی', 'fandoogh'), 'type' => Controls_Manager::SWITCHER, 'label_on' => __('نمایش', 'fandoogh'), 'label_off' => __('عدم نمایش', 'fandoogh'), 'return_value' => 'yes', 'default' => '']);
        $this->add_control('category_ids', ['label' => __('دسته‌های اصلی نمایشی', 'fandoogh'), 'type' => Controls_Manager::SELECT2, 'multiple' => true, 'options' => self::categoryOptions(), 'description' => __('خالی بگذارید تا انتخاب پنل افزونه استفاده شود.', 'fandoogh')]);
        $this->end_controls_section();
    }

    /** Keep saved settings from older versions active without exposing duplicate controls. */
    private function registerLegacyCompatibilityControls(): void
    {
        $legacy = [
            'button_bg' => '--fa-mega-button-bg', 'button_color' => '--fa-mega-button-color', 'button_hover' => '--fa-mega-button-hover', 'button_active' => '--fa-mega-button-active',
            'button_radius' => '--fa-mega-button-radius', 'button_padding' => '--fa-mega-button-padding', 'button_font_size' => '--fa-mega-button-font-size', 'button_shadow' => '--fa-mega-button-shadow',
            'menu_width' => '--fa-mega-width', 'sidebar_width' => '--fa-mega-sidebar-width', 'menu_radius' => '--fa-mega-radius', 'menu_shadow' => '--fa-mega-shadow', 'menu_bg' => '--fa-mega-menu-bg',
            'sidebar_bg' => '--fa-mega-sidebar-bg', 'sidebar_color' => '--fa-mega-sidebar-color', 'sidebar_hover' => '--fa-mega-sidebar-hover', 'sidebar_hover_bg' => '--fa-mega-sidebar-hover-bg', 'sidebar_active' => '--fa-mega-sidebar-active', 'sidebar_active_bg' => '--fa-mega-sidebar-active-bg', 'sidebar_font_size' => '--fa-mega-sidebar-font-size', 'sidebar_padding' => '--fa-mega-sidebar-padding',
            'grid_columns' => '--fa-mega-grid-columns', 'card_border' => '--fa-mega-card-border', 'card_hover_border' => '--fa-mega-card-hover-border', 'card_radius' => '--fa-mega-card-radius', 'card_hover_shadow' => '--fa-mega-card-hover-shadow', 'card_icon_bg' => '--fa-mega-card-icon-bg', 'card_title_size' => '--fa-mega-card-title-size', 'card_count_size' => '--fa-mega-card-count-size',
            'banner_height' => '--fa-mega-banner-height', 'banner_radius' => '--fa-mega-banner-radius', 'banner_gradient' => '--fa-mega-banner-bg',
            'image_width' => '--fa-mega-image-width', 'image_height' => '--fa-mega-image-height', 'image_radius' => '--fa-mega-image-radius', 'image_fit' => '--fa-mega-image-fit',
        ];
        foreach ($legacy as $name => $variable) {
            $this->add_control($name, [
                'type' => Controls_Manager::HIDDEN,
                'selectors' => ['{{WRAPPER}} .fa-mega-wrapper' => $variable . ': {{VALUE}}' . (in_array($name, ['button_radius', 'button_padding', 'button_font_size', 'menu_width', 'sidebar_width', 'menu_radius', 'sidebar_font_size', 'sidebar_padding', 'card_radius', 'card_title_size', 'card_count_size', 'banner_height', 'banner_radius', 'image_width', 'image_height', 'image_radius'], true) ? 'px' : '') . ' !important;'],
            ]);
        }
    }

    private function registerTriggerStyle(): void
    {
        $this->start_controls_section('style_trigger', ['label' => __('دکمه بازکننده', 'fandoogh'), 'tab' => Controls_Manager::TAB_STYLE]);
        StyleControls::color($this, 'trigger_text_color', 'رنگ متن', '{{WRAPPER}} .fa-mega-trigger');
        StyleControls::background($this, 'trigger_background', 'پس‌زمینه', '{{WRAPPER}} .fa-mega-trigger');
        StyleControls::typography($this, 'trigger_typography', 'تایپوگرافی', '{{WRAPPER}} .fa-mega-trigger');
        StyleControls::border($this, 'trigger_border', 'حاشیه', '{{WRAPPER}} .fa-mega-trigger');
        StyleControls::shadow($this, 'trigger_shadow', 'سایه', '{{WRAPPER}} .fa-mega-trigger');
        StyleControls::dimensions($this, 'trigger_padding', 'پدینگ', '{{WRAPPER}} .fa-mega-trigger', 'padding');
        StyleControls::dimensions($this, 'trigger_margin', 'مارجین', '{{WRAPPER}} .fa-mega-trigger', 'margin');
        StyleControls::gap($this, 'trigger_gap', 'فاصله آیکون و متن', '{{WRAPPER}} .fa-mega-trigger');
        StyleControls::slider($this, 'trigger_width', 'عرض دکمه', '{{WRAPPER}} .fa-mega-trigger', 'width');
        StyleControls::slider($this, 'trigger_min_height', 'حداقل ارتفاع دکمه', '{{WRAPPER}} .fa-mega-trigger', 'min-height');
        StyleControls::slider($this, 'trigger_icon_size', 'اندازه آیکون', '{{WRAPPER}} .fa-mega-trigger .dashicons', 'font-size');
        $this->add_control('trigger_hover_heading', ['label' => __('حالت هاور و فعال', 'fandoogh'), 'type' => Controls_Manager::HEADING, 'separator' => 'before']);
        StyleControls::color($this, 'trigger_hover_text', 'رنگ متن هاور', '{{WRAPPER}} .fa-mega-trigger:hover, {{WRAPPER}} .fa-mega-trigger:focus-visible');
        StyleControls::background($this, 'trigger_hover_background', 'پس‌زمینه هاور', '{{WRAPPER}} .fa-mega-trigger:hover, {{WRAPPER}} .fa-mega-trigger:focus-visible');
        StyleControls::color($this, 'trigger_active_text', 'رنگ متن هنگام باز بودن', '{{WRAPPER}} .fa-mega-wrapper.is-open .fa-mega-trigger');
        StyleControls::background($this, 'trigger_active_background', 'پس‌زمینه هنگام باز بودن', '{{WRAPPER}} .fa-mega-wrapper.is-open .fa-mega-trigger');
        $this->end_controls_section();
    }

    private function registerDropdownStyle(): void
    {
        $this->start_controls_section('style_dropdown', ['label' => __('پنل اصلی مگامنو', 'fandoogh'), 'tab' => Controls_Manager::TAB_STYLE]);
        StyleControls::slider($this, 'dropdown_width', 'عرض پنل', '{{WRAPPER}} .fa-mega-dropdown', 'width', ['px', '%', 'vw']);
        StyleControls::slider($this, 'dropdown_min_height', 'حداقل ارتفاع', '{{WRAPPER}} .fa-mega-dropdown', 'min-height');
        StyleControls::slider($this, 'dropdown_max_width', 'حداکثر عرض پنل', '{{WRAPPER}} .fa-mega-dropdown', 'max-width', ['px', '%', 'vw']);
        StyleControls::slider($this, 'dropdown_max_height', 'حداکثر ارتفاع پنل', '{{WRAPPER}} .fa-mega-dropdown', 'max-height');
        StyleControls::dimensions($this, 'dropdown_padding', 'پدینگ پنل', '{{WRAPPER}} .fa-mega-dropdown', 'padding');
        StyleControls::dimensions($this, 'dropdown_margin', 'مارجین پنل', '{{WRAPPER}} .fa-mega-dropdown', 'margin');
        StyleControls::background($this, 'dropdown_background', 'پس‌زمینه پنل', '{{WRAPPER}} .fa-mega-dropdown');
        StyleControls::border($this, 'dropdown_border', 'حاشیه پنل', '{{WRAPPER}} .fa-mega-dropdown');
        StyleControls::shadow($this, 'dropdown_shadow', 'سایه پنل', '{{WRAPPER}} .fa-mega-dropdown');
        $this->end_controls_section();
    }

    private function registerSidebarStyle(): void
    {
        $this->start_controls_section('style_sidebar', ['label' => __('ستون دسته‌بندی‌ها', 'fandoogh'), 'tab' => Controls_Manager::TAB_STYLE]);
        $this->add_responsive_control('sidebar_column_width', [
            'label' => __('عرض ستون', 'fandoogh'),
            'type' => Controls_Manager::SLIDER,
            'size_units' => ['px', '%', 'vw'],
            'range' => ['px' => ['min' => 120, 'max' => 600], '%' => ['min' => 10, 'max' => 60], 'vw' => ['min' => 10, 'max' => 60]],
            'selectors' => ['{{WRAPPER}} .fa-mega-dropdown' => 'grid-template-columns: {{SIZE}}{{UNIT}} minmax(0, 1fr);'],
        ]);
        StyleControls::background($this, 'sidebar_background', 'پس‌زمینه ستون', '{{WRAPPER}} .fa-mega-sidebar');
        StyleControls::dimensions($this, 'sidebar_padding_box', 'پدینگ ستون', '{{WRAPPER}} .fa-mega-sidebar', 'padding');
        StyleControls::dimensions($this, 'sidebar_item_padding', 'پدینگ هر دسته', '{{WRAPPER}} .fa-mega-cat', 'padding');
        StyleControls::dimensions($this, 'sidebar_item_margin', 'مارجین هر دسته', '{{WRAPPER}} .fa-mega-cat', 'margin');
        StyleControls::typography($this, 'sidebar_typography', 'تایپوگرافی دسته‌ها', '{{WRAPPER}} .fa-mega-cat');
        StyleControls::color($this, 'sidebar_text_color', 'رنگ متن', '{{WRAPPER}} .fa-mega-cat');
        StyleControls::color($this, 'sidebar_icon_color', 'رنگ آیکون', '{{WRAPPER}} .fa-mega-cat .dashicons');
        $this->add_control('sidebar_hover_heading', ['label' => __('حالت هاور', 'fandoogh'), 'type' => Controls_Manager::HEADING, 'separator' => 'before']);
        StyleControls::color($this, 'sidebar_hover_color', 'رنگ متن هاور', '{{WRAPPER}} .fa-mega-cat:hover');
        StyleControls::background($this, 'sidebar_hover_background', 'پس‌زمینه هاور', '{{WRAPPER}} .fa-mega-cat:hover');
        $this->add_control('sidebar_active_heading', ['label' => __('حالت انتخاب‌شده', 'fandoogh'), 'type' => Controls_Manager::HEADING, 'separator' => 'before']);
        StyleControls::color($this, 'sidebar_active_color', 'رنگ متن فعال', '{{WRAPPER}} .fa-mega-cat.is-active');
        StyleControls::background($this, 'sidebar_active_background', 'پس‌زمینه فعال', '{{WRAPPER}} .fa-mega-cat.is-active');
        StyleControls::slider($this, 'sidebar_active_indicator_width', 'عرض نشانگر فعال', '{{WRAPPER}} .fa-mega-cat.is-active:before', 'width');
        $this->end_controls_section();
    }

    private function registerContentStyle(): void
    {
        $this->start_controls_section('style_content_area', ['label' => __('محتوای دسته‌بندی', 'fandoogh'), 'tab' => Controls_Manager::TAB_STYLE]);
        StyleControls::background($this, 'content_background', 'پس‌زمینه محتوا', '{{WRAPPER}} .fa-mega-content');
        StyleControls::dimensions($this, 'content_padding', 'پدینگ محتوا', '{{WRAPPER}} .fa-mega-content', 'padding');
        StyleControls::dimensions($this, 'content_margin', 'مارجین محتوا', '{{WRAPPER}} .fa-mega-content', 'margin');
        StyleControls::dimensions($this, 'panel_padding', 'پدینگ پنل داخلی', '{{WRAPPER}} .fa-mega-panel', 'padding');
        StyleControls::typography($this, 'panel_heading_typography', 'تایپوگرافی عنوان دسته', '{{WRAPPER}} .fa-mega-panel-header h3');
        StyleControls::color($this, 'panel_heading_color', 'رنگ عنوان دسته', '{{WRAPPER}} .fa-mega-panel-header h3');
        StyleControls::color($this, 'panel_link_color', 'رنگ لینک مشاهده همه', '{{WRAPPER}} .fa-mega-panel-header a');
        StyleControls::gap($this, 'content_grid_gap', 'فاصله بین کارت‌ها', '{{WRAPPER}} .fa-mega-subcat-grid');
        $this->end_controls_section();
    }

    private function registerCategoryCardStyle(): void
    {
        $this->start_controls_section('style_category_cards', ['label' => __('کارت‌های زیر دسته‌بندی', 'fandoogh'), 'tab' => Controls_Manager::TAB_STYLE]);
        $this->add_responsive_control('cards_columns', [
            'label' => __('تعداد ستون‌ها', 'fandoogh'),
            'type' => Controls_Manager::SELECT,
            'options' => ['1' => '۱ ستون', '2' => '۲ ستون', '3' => '۳ ستون', '4' => '۴ ستون', '5' => '۵ ستون'],
            'selectors' => ['{{WRAPPER}} .fa-mega-subcat-grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));'],
        ]);
        StyleControls::background($this, 'card_background', 'پس‌زمینه کارت', '{{WRAPPER}} .fa-mega-subcat-item');
        StyleControls::typography($this, 'card_title_typography', 'تایپوگرافی عنوان', '{{WRAPPER}} .fa-mega-subcat-item > strong');
        StyleControls::color($this, 'card_title_color', 'رنگ عنوان', '{{WRAPPER}} .fa-mega-subcat-item > strong');
        StyleControls::typography($this, 'card_count_typography', 'تایپوگرافی تعداد محصولات', '{{WRAPPER}} .fa-mega-subcat-item > small');
        StyleControls::color($this, 'card_count_color', 'رنگ تعداد محصولات', '{{WRAPPER}} .fa-mega-subcat-item > small');
        StyleControls::dimensions($this, 'card_padding', 'پدینگ کارت', '{{WRAPPER}} .fa-mega-subcat-item', 'padding');
        StyleControls::dimensions($this, 'card_margin', 'مارجین کارت', '{{WRAPPER}} .fa-mega-subcat-item', 'margin');
        StyleControls::slider($this, 'card_width', 'عرض کارت', '{{WRAPPER}} .fa-mega-subcat-item', 'width');
        StyleControls::slider($this, 'card_min_width', 'حداقل عرض کارت', '{{WRAPPER}} .fa-mega-subcat-item', 'min-width');
        StyleControls::slider($this, 'card_max_width', 'حداکثر عرض کارت', '{{WRAPPER}} .fa-mega-subcat-item', 'max-width');
        StyleControls::slider($this, 'card_height', 'ارتفاع کارت', '{{WRAPPER}} .fa-mega-subcat-item', 'height');
        StyleControls::slider($this, 'card_min_height', 'حداقل ارتفاع کارت', '{{WRAPPER}} .fa-mega-subcat-item', 'min-height');
        StyleControls::border($this, 'card_border_control', 'حاشیه کارت', '{{WRAPPER}} .fa-mega-subcat-item');
        StyleControls::shadow($this, 'card_shadow_control', 'سایه کارت', '{{WRAPPER}} .fa-mega-subcat-item');
        $this->add_control('card_hover_heading', ['label' => __('حالت هاور کارت', 'fandoogh'), 'type' => Controls_Manager::HEADING, 'separator' => 'before']);
        StyleControls::background($this, 'card_hover_background', 'پس‌زمینه هاور کارت', '{{WRAPPER}} .fa-mega-subcat-item:hover');
        StyleControls::border($this, 'card_hover_border_control', 'حاشیه هاور کارت', '{{WRAPPER}} .fa-mega-subcat-item:hover');
        StyleControls::shadow($this, 'card_hover_shadow_control', 'سایه هاور کارت', '{{WRAPPER}} .fa-mega-subcat-item:hover');
        $this->add_control('card_image_heading', ['label' => __('تصویر کارت', 'fandoogh'), 'type' => Controls_Manager::HEADING, 'separator' => 'before']);
        $this->add_responsive_control('card_image_width', [
            'label' => __('عرض تصویر', 'fandoogh'),
            'type' => Controls_Manager::SLIDER,
            'size_units' => ['px', '%'],
            'range' => ['px' => ['min' => 20, 'max' => 240], '%' => ['min' => 10, 'max' => 50]],
            'selectors' => ['{{WRAPPER}} .fa-mega-subcat-item.has-image' => 'grid-template-columns: {{SIZE}}{{UNIT}} minmax(0, 1fr);'],
        ]);
        StyleControls::slider($this, 'card_image_height', 'ارتفاع تصویر', '{{WRAPPER}} .fa-mega-subcat-item > img.fa-mega-subcat-icon', 'height');
        StyleControls::slider($this, 'card_image_radius', 'گردی تصویر', '{{WRAPPER}} .fa-mega-subcat-item > img.fa-mega-subcat-icon', 'border-radius');
        StyleControls::select($this, 'card_image_fit', 'نحوه نمایش تصویر', '{{WRAPPER}} .fa-mega-subcat-item > img.fa-mega-subcat-icon', 'object-fit', ['cover' => 'پر کردن کادر', 'contain' => 'نمایش کامل']);
        $this->end_controls_section();
    }

    private function registerBannerStyle(): void
    {
        $this->start_controls_section('style_banner', ['label' => __('بنر اختصاصی', 'fandoogh'), 'tab' => Controls_Manager::TAB_STYLE]);
        StyleControls::background($this, 'banner_background_control', 'پس‌زمینه بنر', '{{WRAPPER}} .fa-mega-banner');
        StyleControls::dimensions($this, 'banner_padding', 'پدینگ بنر', '{{WRAPPER}} .fa-mega-banner', 'padding');
        StyleControls::slider($this, 'banner_min_height', 'حداقل ارتفاع بنر', '{{WRAPPER}} .fa-mega-banner', 'min-height');
        StyleControls::gap($this, 'banner_gap', 'فاصله اجزای بنر', '{{WRAPPER}} .fa-mega-banner');
        StyleControls::color($this, 'banner_text_color', 'رنگ متن بنر', '{{WRAPPER}} .fa-mega-banner');
        StyleControls::typography($this, 'banner_title_typography', 'تایپوگرافی عنوان بنر', '{{WRAPPER}} .fa-mega-banner h4');
        StyleControls::typography($this, 'banner_text_typography', 'تایپوگرافی متن بنر', '{{WRAPPER}} .fa-mega-banner p');
        StyleControls::background($this, 'banner_button_background', 'پس‌زمینه دکمه بنر', '{{WRAPPER}} .fa-mega-banner-btn');
        StyleControls::color($this, 'banner_button_color', 'رنگ متن دکمه بنر', '{{WRAPPER}} .fa-mega-banner-btn');
        StyleControls::typography($this, 'banner_button_typography', 'تایپوگرافی دکمه بنر', '{{WRAPPER}} .fa-mega-banner-btn');
        StyleControls::border($this, 'banner_button_border', 'حاشیه دکمه بنر', '{{WRAPPER}} .fa-mega-banner-btn');
        $this->end_controls_section();
    }

    private function registerCloseButtonStyle(): void
    {
        $this->start_controls_section('style_close_button', ['label' => __('دکمه بستن', 'fandoogh'), 'tab' => Controls_Manager::TAB_STYLE]);
        StyleControls::color($this, 'close_button_color', 'رنگ آیکون', '{{WRAPPER}} .fa-mega-close');
        StyleControls::background($this, 'close_button_background', 'پس‌زمینه', '{{WRAPPER}} .fa-mega-close');
        StyleControls::slider($this, 'close_button_size', 'اندازه آیکون', '{{WRAPPER}} .fa-mega-close', 'font-size');
        StyleControls::dimensions($this, 'close_button_padding', 'پدینگ', '{{WRAPPER}} .fa-mega-close', 'padding');
        $this->end_controls_section();
    }

    protected function renderWidget(): void
    {
        $settings = $this->get_settings_for_display();
        $html = Renderer::render([
            'button_text' => sanitize_text_field((string) ($settings['button_text'] ?? '')),
            'button_icon' => sanitize_key((string) ($settings['button_icon'] ?? '')),
            'interaction_mode' => sanitize_key((string) ($settings['interaction_mode'] ?? '')),
            'category_ids' => array_values(array_filter(array_map('absint', (array) ($settings['category_ids'] ?? [])))),
            'show_category_images' => ($settings['show_category_images'] ?? '') === 'yes',
        ]);
        // Renderer escapes its dynamic values itself; retain scoped CSS custom properties.
        echo $html;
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
