<?php

declare(strict_types=1);

namespace Fandoogh\Modules\MegaMenu;

defined('ABSPATH') || exit;

final class Repository
{
    public const OPTION_KEY = 'fa_mega_menu_settings';
    public const GEN_KEY = 'fa_mega_menu_gen';

    public static function settings(): array
    {
        $settings = get_option(self::OPTION_KEY, []);
        return is_array($settings) ? $settings : [];
    }

    public static function save(array $settings): void
    {
        update_option(self::OPTION_KEY, $settings);
        self::flush();
    }

    /** Invalidate every cached menu (the generation number is part of the cache key). */
    public static function flush(): void
    {
        update_option(self::GEN_KEY, (string) microtime(true));
    }

    /**
     * Whole category tree (parents + children) with ONE term query and
     * primed attachment caches, instead of one query per parent/child.
     *
     * @param array<int> $includedParentIds
     * @return array<int, array<string, mixed>>
     */
    public static function tree(array $includedParentIds = []): array
    {
        if (! taxonomy_exists('product_cat')) {
            return [];
        }

        $terms = get_terms([
            'taxonomy' => 'product_cat', 'hide_empty' => true,
            'orderby' => 'menu_order', 'order' => 'ASC',
        ]);
        if (is_wp_error($terms) || $terms === []) {
            return [];
        }

        $thumbs = [];
        foreach ($terms as $term) {
            $id = absint(get_term_meta($term->term_id, 'thumbnail_id', true));
            if ($id) {
                $thumbs[$term->term_id] = $id;
            }
        }
        if ($thumbs !== [] && function_exists('_prime_post_caches')) {
            _prime_post_caches(array_values($thumbs), false, true);
        }

        $byParent = [];
        foreach ($terms as $term) {
            $link = get_term_link($term);
            $byParent[(int) $term->parent][] = [
                'id' => (int) $term->term_id,
                'name' => $term->name,
                'count' => (int) $term->count,
                'url' => is_wp_error($link) ? '' : (string) $link,
                'image' => isset($thumbs[$term->term_id]) ? (string) wp_get_attachment_image_url($thumbs[$term->term_id], 'thumbnail') : '',
            ];
        }

        $included = array_values(array_filter(array_map('absint', $includedParentIds)));
        $tree = [];
        foreach ($byParent[0] ?? [] as $parent) {
            if ($included !== [] && ! in_array($parent['id'], $included, true)) {
                continue;
            }
            $parent['children'] = $byParent[$parent['id']] ?? [];
            $tree[] = $parent;
        }

        return $tree;
    }

    /** @return array<int, \WP_Term> */
    public static function parentCategories(bool $hideEmpty = true, array $includedIds = []): array
    {
        if (! taxonomy_exists('product_cat')) {
            return [];
        }

        $args = [
            'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => $hideEmpty,
            'orderby' => 'menu_order', 'order' => 'ASC',
        ];
        $includedIds = array_values(array_filter(array_map('absint', $includedIds)));
        if ($includedIds !== []) {
            $args['include'] = $includedIds;
        }
        $terms = get_terms($args);
        return is_wp_error($terms) ? [] : $terms;
    }

    /** @return array<int, \WP_Term> */
    public static function children(int $termId): array
    {
        $terms = get_terms([
            'taxonomy' => 'product_cat', 'parent' => $termId, 'hide_empty' => true,
            'orderby' => 'menu_order', 'order' => 'ASC',
        ]);
        return is_wp_error($terms) ? [] : $terms;
    }

    public static function imageUrl(int $termId): string
    {
        $id = absint(get_term_meta($termId, 'thumbnail_id', true));
        return $id ? (string) wp_get_attachment_image_url($id, 'thumbnail') : '';
    }
}
