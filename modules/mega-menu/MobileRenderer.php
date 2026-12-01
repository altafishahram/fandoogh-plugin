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
        $terms = Repository::parentCategories(true, $categoryIds);
        if ($terms === []) {
            return '';
        }

        Frontend::enqueueMobile();
        $instance = wp_unique_id('fa-mobile-nav-');
        $home = ($args['home_label'] ?? '') !== '' ? $args['home_label'] : __('خانه', 'fandoogh');
        $class = trim('fa-mobile-nav ' . ($args['class'] ?? ''));
        $showImages = ! empty($args['show_category_images']);
        $tree = self::tree($terms, $showImages);
        $json = wp_json_encode($tree, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        if (! is_string($json)) {
            return '';
        }

        $html = '<nav id="' . esc_attr($instance) . '" class="' . esc_attr($class) . '" data-fa-mobile-nav data-home-label="' . esc_attr($home) . '" aria-label="' . esc_attr__('دسته‌بندی محصولات', 'fandoogh') . '">';
        $html .= '<script type="application/json" class="fa-mobile-nav-tree-data">' . $json . '</script>';
        $html .= '<header class="fa-mobile-nav-header"><button class="fa-mobile-nav-back" type="button" hidden><span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span><span>' . esc_html__('بازگشت', 'fandoogh') . '</span></button><p class="fa-mobile-nav-crumb">' . esc_html($home) . '</p></header>';
        $html .= '<ul class="fa-mobile-nav-level" data-level="root"></ul>';
        return $html . '</nav>';
    }

    /**
     * @param array<int, \WP_Term> $terms
     * @return array<int, array<string, mixed>>
     */
    private static function tree(array $terms, bool $showImages): array
    {
        $items = [];
        foreach ($terms as $term) {
            $children = Repository::children($term->term_id);
            $link = get_term_link($term);
            if ($children === [] && is_wp_error($link)) {
                continue;
            }
            $item = [
                'id' => (string) $term->term_id,
                'label' => $term->name,
            ];

            $nested = $children !== [] ? self::tree($children, $showImages) : [];
            if ($nested !== []) {
                $item['children'] = $nested;
            } else {
                if (is_wp_error($link)) {
                    continue;
                }
                $item['url'] = (string) $link;
            }

            if ($showImages) {
                $image = Repository::imageUrl($term->term_id);
                if ($image !== '') {
                    $item['image'] = $image;
                }
            }

            $items[] = $item;
        }
        return $items;
    }
}
