<?php

declare(strict_types=1);

namespace Fandoogh\Modules\MegaMenu;

defined('ABSPATH') || exit;

final class Repository
{
    public const OPTION_KEY = 'fa_mega_menu_settings';

    /** @var array<int, array<int, \\WP_Term>>|null */
    private static ?array $childrenByParent = null;

    /** @var array<int, string> */
    private static array $imageUrls = [];

    public static function settings(): array
    {
        $settings = get_option(self::OPTION_KEY, []);
        return is_array($settings) ? $settings : [];
    }

    public static function save(array $settings): void
    {
        update_option(self::OPTION_KEY, $settings);
    }

    /** @return array<int, \\WP_Term> */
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

    /** @return array<int, \\WP_Term> */
    public static function children(int $termId): array
    {
        if (self::$childrenByParent === null) {
            self::$childrenByParent = [];
            $terms = get_terms([
                'taxonomy' => 'product_cat',
                'hide_empty' => true,
                'orderby' => 'menu_order',
                'order' => 'ASC',
            ]);

            if (is_wp_error($terms)) {
                return [];
            }

            foreach ($terms as $term) {
                if ($term instanceof \\WP_Term) {
                    self::$childrenByParent[(int) $term->parent][] = $term;
                }
            }
        }

        return self::$childrenByParent[$termId] ?? [];
    }

    public static function imageUrl(int $termId): string
    {
        if (array_key_exists($termId, self::$imageUrls)) {
            return self::$imageUrls[$termId];
        }

        $attachmentId = absint(get_term_meta($termId, 'thumbnail_id', true));
        self::$imageUrls[$termId] = $attachmentId
            ? (string) wp_get_attachment_image_url($attachmentId, 'thumbnail')
            : '';

        return self::$imageUrls[$termId];
    }
}
