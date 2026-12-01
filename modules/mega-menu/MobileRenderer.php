<?php

declare(strict_types=1);

namespace Fandoogh\Modules\MegaMenu;

defined('ABSPATH') || exit;

final class MobileRenderer
{
    public static function render(array $args = []): string
    {
        if (! taxonomy_exists('product_cat')) {
            return '';
        }

        $settings = Service::settings();
        $categoryIds = is_array($args['category_ids'] ?? null) && $args['category_ids'] !== []
            ? array_values(array_filter(array_map('absint', $args['category_ids'])))
            : (($settings['category_display_mode'] ?? 'all') === 'selected' ? (array) ($settings['visible_category_ids'] ?? []) : []);
        $showImages = ! empty($args['show_category_images']);
        $data = SharedData::register($categoryIds, $showImages, $settings);
        if ($data['id'] === '') {
            return '';
        }

        Frontend::enqueueMobile();
        $instance = wp_unique_id('fa-mobile-nav-');
        $home = ($args['home_label'] ?? '') !== '' ? $args['home_label'] : __('خانه', 'fandoogh');
        $class = trim('fa-mobile-nav ' . ($args['class'] ?? ''));

        $html = '<nav id="' . esc_attr($instance) . '" class="' . esc_attr($class) . '" data-fa-mobile-nav data-fa-menu-data-id="' . esc_attr($data['id']) . '" data-home-label="' . esc_attr($home) . '" aria-label="' . esc_attr__('دسته‌بندی محصولات', 'fandoogh') . '">';
        $html .= '<header class="fa-mobile-nav-header"><button class="fa-mobile-nav-back" type="button" hidden><span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span><span>' . esc_html__('بازگشت', 'fandoogh') . '</span></button><p class="fa-mobile-nav-crumb">' . esc_html($home) . '</p></header>';
        $html .= '<ul class="fa-mobile-nav-level" data-level="root"></ul>';
        return $html . $data['script'] . '</nav>';
    }
}
