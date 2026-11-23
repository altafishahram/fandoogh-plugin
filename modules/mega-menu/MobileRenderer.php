<?php

declare(strict_types=1);

namespace Fandoogh\Modules\MegaMenu;

defined('ABSPATH') || exit;

final class MobileRenderer
{
    private const INSTANCE_TOKEN = '{{FA_MOB_INSTANCE}}';

    public static function render(array $args = []): string
    {
        if (! taxonomy_exists('product_cat')) {
            return '';
        }

        Frontend::enqueueMobile();

        $settings = Service::settings();
        $key = 'fa_mob_mm_' . md5((string) wp_json_encode(['v2', $args, $settings, get_option(Repository::GEN_KEY, '0'), get_locale()]));
        $html = get_transient($key);

        if (! is_string($html)) {
            $html = self::build($args, $settings);
            if ($html !== '') {
                set_transient($key, $html, 12 * (defined('HOUR_IN_SECONDS') ? HOUR_IN_SECONDS : 3600));
            }
        }

        return str_replace(self::INSTANCE_TOKEN, wp_unique_id('fa-mobile-nav-'), $html);
    }

    private static function build(array $args, array $settings): string
    {
        $categoryIds = is_array($args['category_ids'] ?? null) && $args['category_ids'] !== []
            ? array_values(array_filter(array_map('absint', $args['category_ids'])))
            : (($settings['category_display_mode'] ?? 'all') === 'selected' ? (array) ($settings['visible_category_ids'] ?? []) : []);

        $tree = Repository::tree($categoryIds);
        if ($tree === []) {
            return '';
        }

        $instance = self::INSTANCE_TOKEN;
        $home = ($args['home_label'] ?? '') !== '' ? $args['home_label'] : __('خانه', 'fandoogh');
        $class = trim('fa-mobile-nav ' . ($args['class'] ?? ''));

        $html = '<nav id="' . esc_attr($instance) . '" class="' . esc_attr($class) . '" data-fa-mobile-nav data-home-label="' . esc_attr($home) . '" aria-label="' . esc_attr__('دسته‌بندی محصولات', 'fandoogh') . '" style="' . Service::cssVariables($settings, (array) ($args['styles'] ?? [])) . '">';
        $html .= '<header class="fa-mobile-nav-header"><button class="fa-mobile-nav-back" type="button" hidden>' . Renderer::icon('right') . '<span>' . esc_html__('بازگشت', 'fandoogh') . '</span></button><p class="fa-mobile-nav-crumb">' . esc_html($home) . '</p></header>';
        $html .= self::level('root', $tree, false);

        foreach ($tree as $parent) {
            if (! empty($parent['children'])) {
                $html .= self::level((string) $parent['id'], $parent['children'], true);
            }
        }

        return $html . '</nav>';
    }

    /** @param array<int, array<string, mixed>> $items */
    private static function level(string $id, array $items, bool $hidden): string
    {
        $html = '<ul class="fa-mobile-nav-level" data-level="' . esc_attr($id) . '"' . ($hidden ? ' hidden' : '') . '>';
        foreach ($items as $item) {
            $hasChildren = ! empty($item['children']);
            $img = $item['image'] !== ''
                ? '<span class="fa-mobile-nav-image-wrap"><img src="' . esc_url($item['image']) . '" alt="" class="fa-mobile-nav-image" loading="lazy" decoding="async"></span>'
                : '';
            $content = $img . '<span class="fa-mobile-nav-label">' . esc_html($item['name']) . '</span>';

            if ($hasChildren) {
                $html .= '<li><button type="button" class="fa-mobile-nav-item" data-target="' . esc_attr((string) $item['id']) . '" data-label="' . esc_attr($item['name']) . '"><span class="fa-mobile-nav-item-content">' . $content . '</span>' . Renderer::icon('left') . '</button></li>';
            } elseif ($item['url'] !== '') {
                $html .= '<li><a class="fa-mobile-nav-item" href="' . esc_url($item['url']) . '"><span class="fa-mobile-nav-item-content">' . $content . '</span>' . Renderer::icon('left') . '</a></li>';
            }
        }
        return $html . '</ul>';
    }
}
