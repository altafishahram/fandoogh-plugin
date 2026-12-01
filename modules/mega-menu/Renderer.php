<?php

declare(strict_types=1);

namespace Fandoogh\Modules\MegaMenu;

defined('ABSPATH') || exit;

final class Renderer
{
    public static function render(array $args = []): string
    {
        if (! taxonomy_exists('product_cat')) {
            return '';
        }

        $settings = Service::settings();
        $showImages = ! empty($args['show_category_images']);
        $categoryIds = self::categoryIds($settings, $args);
        $data = SharedData::register($categoryIds, $showImages);
        $metadata = SharedData::registerDesktopMetadata($categoryIds, $settings);
        if ($data['id'] === '') {
            return '';
        }

        Frontend::enqueue();
        $button = ($args['button_text'] ?? '') !== '' ? $args['button_text'] : $settings['button_text'];
        $icon = $args['button_icon'] ?? $settings['button_icon'];
        $icon = array_key_exists($icon, Service::buttonIcons()) ? $icon : $settings['button_icon'];
        $interaction = in_array($args['interaction_mode'] ?? '', ['hover', 'click'], true)
            ? $args['interaction_mode']
            : $settings['interaction_mode'];
        $instance = wp_unique_id('fa-mega-');
        $dropdownId = $instance . '-dropdown';
        $class = trim('fa-mega-wrapper ' . ($args['class'] ?? ''));

        $html = '<div class="' . esc_attr($class) . '" data-fa-mega-menu data-fa-mega-data-id="' . esc_attr($data['id']) . '" data-fa-mega-meta-id="' . esc_attr($metadata['id']) . '" data-fa-mega-instance="' . esc_attr($instance) . '" data-interaction-mode="' . esc_attr($interaction) . '">';
        $html .= '<button type="button" class="fa-mega-trigger" aria-expanded="false" aria-controls="' . esc_attr($dropdownId) . '"><span class="dashicons ' . esc_attr($icon) . '" aria-hidden="true"></span><span>' . esc_html((string) $button) . '</span><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button>';
        $html .= '<div id="' . esc_attr($dropdownId) . '" class="fa-mega-dropdown" aria-hidden="true">';
        $html .= '<button type="button" class="fa-mega-close" aria-label="' . esc_attr__('بستن مگا منو', 'fandoogh') . '"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>';
        $html .= '<div class="fa-mega-sidebar" role="tablist" aria-orientation="vertical" aria-label="' . esc_attr__('دسته‌بندی محصولات', 'fandoogh') . '"></div>';
        $html .= '<div class="fa-mega-content"></div></div>' . $data['script'] . $metadata['script'] . '</div>';

        return $html;
    }

    /** @return array<int, int> */
    private static function categoryIds(array $settings, array $args): array
    {
        if (is_array($args['category_ids'] ?? null) && $args['category_ids'] !== []) {
            return array_values(array_filter(array_map('absint', $args['category_ids'])));
        }

        return ($settings['category_display_mode'] ?? 'all') === 'selected'
            ? (array) ($settings['visible_category_ids'] ?? [])
            : [];
    }
}
