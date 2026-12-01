<?php

declare(strict_types=1);

namespace Fandoogh\Modules\MegaMenu;

defined('ABSPATH') || exit;

final class SharedData
{
    /** @var array<string, string> */
    private static array $payloadIds = [];

    /** @var array<string, bool> */
    private static array $emitted = [];

    /**
     * @return array{id: string, script: string}
     */
    public static function register(array $categoryIds, bool $showImages, array $settings): array
    {
        $categoryIds = array_values(array_unique(array_filter(array_map('absint', $categoryIds))));
        sort($categoryIds);

        $cacheKey = hash('sha256', serialize([
            $categoryIds,
            $showImages,
            $settings['banners'] ?? [],
        ]));
        if (isset(self::$payloadIds[$cacheKey])) {
            return ['id' => self::$payloadIds[$cacheKey], 'script' => ''];
        }

        $terms = Repository::parentCategories(true, $categoryIds);
        if ($terms === []) {
            return ['id' => '', 'script' => ''];
        }

        $items = self::buildItems($terms, $showImages, $settings, true, 0);
        if ($items === []) {
            return ['id' => '', 'script' => ''];
        }

        $json = wp_json_encode($items, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        if (! is_string($json)) {
            return ['id' => '', 'script' => ''];
        }

        $id = 'fa-menu-data-' . substr(hash('sha256', $json), 0, 16);
        self::$payloadIds[$cacheKey] = $id;
        if (isset(self::$emitted[$id])) {
            return ['id' => $id, 'script' => ''];
        }

        self::$emitted[$id] = true;
        $script = '<script id="' . esc_attr($id) . '" type="application/json" class="fa-menu-shared-data">' . $json . '</script>';

        return ['id' => $id, 'script' => $script];
    }

    /**
     * @param array<int, \WP_Term> $terms
     * @return array<int, array<string, mixed>>
     */
    private static function buildItems(array $terms, bool $showImages, array $settings, bool $topLevel = false, int $depth = 0): array
    {
        $items = [];

        foreach ($terms as $term) {
            $link = get_term_link($term);
            $url = is_wp_error($link) ? '' : esc_url_raw((string) $link);
            $children = self::buildItems(Repository::children($term->term_id), $showImages, $settings, false, $depth + 1);

            if ($children === [] && $url === '') {
                continue;
            }

            $item = [
                'id' => (string) $term->term_id,
                'label' => (string) $term->name,
                'url' => $url,
            ];

            if ($depth === 1) {
                $item['count_label'] = sprintf(
                    _n('%s محصول', '%s محصول', (int) $term->count, 'fandoogh'),
                    number_format_i18n((int) $term->count)
                );
            }

            if ($children !== []) {
                $item['children'] = $children;
            }

            if ($showImages) {
                $image = esc_url_raw(Repository::imageUrl($term->term_id));
                if ($image !== '') {
                    $item['image'] = $image;
                }
            }

            if ($topLevel) {
                $banner = self::banner($term, $url, $settings);
                if ($banner !== '') {
                    $item['banner_html'] = $banner;
                }
            }

            $items[] = $item;
        }

        return $items;
    }

    private static function banner(\WP_Term $term, string $fallbackUrl, array $settings): string
    {
        $banner = $settings['banners'][$term->term_id] ?? [];
        if (empty($banner['enabled'])) {
            return '';
        }

        if (($banner['type'] ?? '') === 'image' && ! empty($banner['image_id'])) {
            $image = wp_get_attachment_image((int) $banner['image_id'], 'medium_large', false, ['loading' => 'lazy']);
            if ($image) {
                return '<div class="fa-mega-banner fa-mega-banner-image">' . $image . '</div>';
            }
        }

        if (($banner['type'] ?? '') === 'html' && ! empty($banner['html'])) {
            return '<div class="fa-mega-banner fa-mega-banner-html">' . wp_kses_post($banner['html']) . '</div>';
        }

        $title = $banner['title'] ?? sprintf(__('پیشنهاد ویژه %s', 'fandoogh'), $term->name);
        $text = $banner['text'] ?? __('محصولات منتخب این دسته را ببینید.', 'fandoogh');
        $button = $banner['button_text'] ?? __('مشاهده پیشنهادات', 'fandoogh');
        $url = $banner['button_url'] ?? $fallbackUrl;
        $html = '<div class="fa-mega-banner"><div><h4>' . esc_html((string) $title) . '</h4><p>' . esc_html((string) $text) . '</p></div>';

        return $html . ($url !== '' && $button !== ''
            ? '<a class="fa-mega-banner-btn" href="' . esc_url((string) $url) . '">' . esc_html((string) $button) . '</a>'
            : '') . '</div>';
    }
}
