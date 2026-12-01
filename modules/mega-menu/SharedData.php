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

    /** @var array<string, string> */
    private static array $metadataIds = [];

    /** @var array<string, bool> */
    private static array $metadataEmitted = [];

    /** @var array<string, array<int, \\WP_Term>> */
    private static array $rootTerms = [];

    /** @var array<int, string> */
    private static array $termUrls = [];

    /**
     * @return array{id: string, script: string}
     */
    public static function register(array $categoryIds, bool $showImages): array
    {
        $categoryIds = self::normalizeIds($categoryIds);
        $cacheKey = hash('sha256', serialize([$categoryIds, $showImages]));

        if (isset(self::$payloadIds[$cacheKey])) {
            return ['id' => self::$payloadIds[$cacheKey], 'script' => ''];
        }

        $terms = self::rootTerms($categoryIds);
        if ($terms === []) {
            return ['id' => '', 'script' => ''];
        }

        $items = self::buildItems($terms, $showImages);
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
     * Desktop-only data: card counts and promotional banners are not sent to mobile menus.
     *
     * @return array{id: string, script: string}
     */
    public static function registerDesktopMetadata(array $categoryIds, array $settings): array
    {
        $categoryIds = self::normalizeIds($categoryIds);
        $cacheKey = hash('sha256', serialize([$categoryIds, $settings['banners'] ?? []]));

        if (isset(self::$metadataIds[$cacheKey])) {
            return ['id' => self::$metadataIds[$cacheKey], 'script' => ''];
        }

        $metadata = [];
        foreach (self::rootTerms($categoryIds) as $term) {
            $counts = [];
            foreach (Repository::children($term->term_id) as $child) {
                if (self::termUrl($child) === '') {
                    continue;
                }

                $counts[(string) $child->term_id] = sprintf(
                    _n('%s محصول', '%s محصول', (int) $child->count, 'fandoogh'),
                    number_format_i18n((int) $child->count)
                );
            }

            $banner = self::banner($term, self::termUrl($term), $settings);
            if ($counts !== [] || $banner !== '') {
                $metadata[(string) $term->term_id] = [
                    'counts' => $counts,
                    'banner_html' => $banner,
                ];
            }
        }

        if ($metadata === []) {
            return ['id' => '', 'script' => ''];
        }

        $json = wp_json_encode($metadata, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        if (! is_string($json)) {
            return ['id' => '', 'script' => ''];
        }

        $id = 'fa-menu-meta-' . substr(hash('sha256', $json), 0, 16);
        self::$metadataIds[$cacheKey] = $id;
        if (isset(self::$metadataEmitted[$id])) {
            return ['id' => $id, 'script' => ''];
        }

        self::$metadataEmitted[$id] = true;
        $script = '<script id="' . esc_attr($id) . '" type="application/json" class="fa-menu-desktop-metadata">' . $json . '</script>';

        return ['id' => $id, 'script' => $script];
    }

    /** @return array<int, int> */
    private static function normalizeIds(array $categoryIds): array
    {
        $categoryIds = array_values(array_unique(array_filter(array_map('absint', $categoryIds))));
        sort($categoryIds);

        return $categoryIds;
    }

    /** @return array<int, \\WP_Term> */
    private static function rootTerms(array $categoryIds): array
    {
        $key = hash('sha256', serialize($categoryIds));
        if (! array_key_exists($key, self::$rootTerms)) {
            self::$rootTerms[$key] = Repository::parentCategories(true, $categoryIds);
        }

        return self::$rootTerms[$key];
    }

    private static function termUrl(\\WP_Term $term): string
    {
        $termId = (int) $term->term_id;
        if (! array_key_exists($termId, self::$termUrls)) {
            $link = get_term_link($term);
            self::$termUrls[$termId] = is_wp_error($link) ? '' : esc_url_raw((string) $link);
        }

        return self::$termUrls[$termId];
    }

    /**
     * @param array<int, \\WP_Term> $terms
     * @return array<int, array<string, mixed>>
     */
    private static function buildItems(array $terms, bool $showImages): array
    {
        $items = [];

        foreach ($terms as $term) {
            $url = self::termUrl($term);
            $children = self::buildItems(Repository::children($term->term_id), $showImages);

            if ($children === [] && $url === '') {
                continue;
            }

            $item = [
                'id' => (string) $term->term_id,
                'label' => (string) $term->name,
                'url' => $url,
            ];

            if ($children !== []) {
                $item['children'] = $children;
            }

            if ($showImages) {
                $image = esc_url_raw(Repository::imageUrl($term->term_id));
                if ($image !== '') {
                    $item['image'] = $image;
                }
            }

            $items[] = $item;
        }

        return $items;
    }

    private static function banner(\\WP_Term $term, string $fallbackUrl, array $settings): string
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
