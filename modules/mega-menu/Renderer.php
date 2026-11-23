<?php

declare(strict_types=1);

namespace Fandoogh\Modules\MegaMenu;

defined('ABSPATH') || exit;

final class Renderer
{
    private const INSTANCE_TOKEN = '{{FA_INSTANCE}}';

    public static function render(array $args = []): string
    {
        if (! taxonomy_exists('product_cat')) {
            return '';
        }

        Frontend::enqueue();

        $settings = Service::settings();
        $key = 'fa_mm_' . md5((string) wp_json_encode(['v4', $args, $settings, get_option(Repository::GEN_KEY, '0'), get_locale()]));
        $html = get_transient($key);
        if (! is_string($html)) {
            $html = self::build($args, $settings);
            if ($html !== '') {
                set_transient($key, $html, 12 * (defined('HOUR_IN_SECONDS') ? HOUR_IN_SECONDS : 3600));
            }
        }
        return str_replace(self::INSTANCE_TOKEN, wp_unique_id('fa-mega-'), $html);
    }

    private static function build(array $args, array $settings): string
    {
        $categories = Repository::tree(self::categoryIds($settings, $args));
        if ($categories === []) {
            return '';
        }

        $button = ($args['button_text'] ?? '') !== '' ? $args['button_text'] : $settings['button_text'];
        $icon = $args['button_icon'] ?? $settings['button_icon'];
        $icon = array_key_exists($icon, Service::buttonIcons()) ? $icon : $settings['button_icon'];
        $interaction = in_array($args['interaction_mode'] ?? '', ['hover', 'click'], true) ? $args['interaction_mode'] : ($settings['interaction_mode'] ?? 'hover');

        $instance = self::INSTANCE_TOKEN;
        $class = trim('fa-mega-wrapper ' . ($args['class'] ?? ''));

        $html = '<div class="' . esc_attr($class) . '" data-fa-mega-menu data-interaction-mode="' . esc_attr($interaction) . '" style="' . Service::cssVariables($settings, (array) ($args['styles'] ?? [])) . '">';
        $html .= '<button type="button" class="fa-mega-trigger" aria-expanded="false" aria-controls="' . $instance . '-dropdown">' . self::buttonIcon($icon) . '<span>' . esc_html((string) $button) . '</span>' . self::icon('down') . '</button>';
        $html .= '<div id="' . $instance . '-dropdown" class="fa-mega-dropdown" aria-hidden="true">';
        $html .= '<button type="button" class="fa-mega-close" aria-label="' . esc_attr__('بستن مگا منو', 'fandoogh') . '">' . self::icon('close') . '</button>';
        $html .= '<div class="fa-mega-sidebar" role="tablist" aria-label="' . esc_attr__('دسته‌بندی محصولات', 'fandoogh') . '">';
        foreach ($categories as $index => $category) {
            $html .= self::categoryTab($category, $index === 0, $instance);
        }
        $html .= '</div><div class="fa-mega-content">';
        foreach ($categories as $index => $category) {
            $panelHtml = self::panel($category, $index === 0, $instance, $settings);
            if ($index === 0) {
                $html .= $panelHtml;
            } else {
                $html .= '<template id="' . $instance . '-tpl-' . $category['id'] . '">' . $panelHtml . '</template>';
            }
        }
        return $html . '</div></div></div>';
    }

    /** Inline SVG icons – zero Dashicons dependency. */
    public static function icon(string $name): string
    {
        static $paths = [
            'grid'     => '<path d="M4 8h4V4H4v4zm6 12h4v-4h-4v4zm-6 0h4v-4H4v4zm0-6h4v-4H4v4zm6 0h4v-4h-4v4zm6-10v4h4V4h-4zm-6 4h4V4h-4v4zm6 6h4v-4h-4v4zm0 6h4v-4h-4v4z"/>',
            'menu'     => '<path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/>',
            'list'     => '<path d="M3 13h2v-2H3v2zm0 4h2v-2H3v2zm0-8h2V7H3v2zm4 4h14v-2H7v2zm0 4h14v-2H7v2zM7 7v2h14V7H7z"/>',
            'down'     => '<path d="M16.59 8.59 12 13.17 7.41 8.59 6 10l6 6 6-6z"/>',
            'left'     => '<path d="M15.41 16.59 10.83 12l4.58-4.59L14 6l-6 6 6 6z"/>',
            'right'    => '<path d="M8.59 16.59 13.17 12 8.59 7.41 10 6l6 6-6 6z"/>',
            'close'    => '<path d="M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/>',
            'back'     => '<path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/>',
            'category' => '<path d="m12 2-5.5 9h11z"/><circle cx="17.5" cy="17.5" r="4.5"/><path d="M3 13.5h8v8H3z"/>',
            'tag'      => '<path d="M17.63 5.84C17.27 5.33 16.67 5 16 5L5 5.01C3.9 5.01 3 5.9 3 7v10c0 1.1.9 1.99 2 1.99L16 19c.67 0 1.27-.33 1.63-.84L22 12l-4.37-6.16z"/>',
            'products' => '<path d="M18 6h-2c0-2.21-1.79-4-4-4S8 3.79 8 6H6c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm-6-2c1.1 0 2 .9 2 2h-4c0-1.1.9-2 2-2zm6 16H6V8h2v2c0 .55.45 1 1 1s1-.45 1-1V8h4v2c0 .55.45 1 1 1s1-.45 1-1V8h2v12z"/>',
            'cart'     => '<path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zM1 2v2h2l3.6 7.59-1.35 2.45c-.16.28-.25.61-.25.96 0 1.1.9 2 2 2h12v-2H7.42c-.14 0-.25-.11-.25-.25l.03-.12.9-1.63h7.45c.75 0 1.41-.41 1.75-1.03l3.58-6.49A1.003 1.003 0 0 0 20 4H5.21l-.94-2H1zm16 16c-1.1 0-1.99.9-1.99 2s.89 2 1.99 2 2-.9 2-2-.9-2-2-2z"/>',
            'store'    => '<path d="M20 4H4v2h16V4zm1 10v-2l-1-5H4l-1 5v2h1v6h10v-6h4v6h2v-6h1zm-9 4H6v-4h6v4z"/>',
        ];
        return '<svg class="fa-mega-ico" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ($paths[$name] ?? $paths['grid']) . '</svg>';
    }

    private static function buttonIcon(string $icon): string
    {
        $svgMap = [
            'dashicons-screenoptions' => 'grid',
            'dashicons-menu-alt3'     => 'menu',
            'dashicons-category'      => 'category',
            'dashicons-products'      => 'products',
            'dashicons-cart'          => 'cart',
            'dashicons-store'         => 'store',
            'dashicons-list-view'     => 'list',
            'dashicons-tag'           => 'tag',
        ];
        return self::icon($svgMap[$icon] ?? 'grid');
    }

    private static function img(string $url, string $class, int $size): string
    {
        return '<img data-fa-src="' . esc_url($url) . '" alt="" class="' . esc_attr($class) . '" width="' . $size . '" height="' . $size . '" decoding="async">';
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

    private static function categoryTab(array $cat, bool $active, string $instance): string
    {
        $panelId = $instance . '-panel-' . $cat['id'];
        $tplId = $instance . '-tpl-' . $cat['id'];
        $image = $cat['image'] !== '' ? self::img($cat['image'], 'fa-mega-cat-icon', 24) : self::icon('category');
        return '<button type="button" class="fa-mega-cat' . ($active ? ' is-active' : '') . '" role="tab" aria-selected="' . ($active ? 'true' : 'false') . '" aria-controls="' . $panelId . '" data-panel="' . $panelId . '" data-template="' . $tplId . '">' . $image . '<span>' . esc_html($cat['name']) . '</span></button>';
    }

    private static function panel(array $cat, bool $active, string $instance, array $settings): string
    {
        $url = $cat['url'];
        $html = '<section id="' . $instance . '-panel-' . $cat['id'] . '" class="fa-mega-panel' . ($active ? ' is-active' : '') . '" role="tabpanel"' . ($active ? '' : ' hidden') . '>';
        $html .= '<header class="fa-mega-panel-header"><h3>' . esc_html($cat['name']) . '</h3>' . ($url !== '' ? '<a href="' . esc_url($url) . '">' . esc_html__('مشاهده همه', 'fandoogh') . self::icon('back') . '</a>' : '') . '</header>';
        if ($cat['children'] === []) {
            $html .= '<p class="fa-mega-empty">' . esc_html__('این دسته‌بندی زیر‌دسته‌ای ندارد.', 'fandoogh') . '</p>';
        } else {
            $html .= '<div class="fa-mega-subcat-grid">';
            foreach ($cat['children'] as $child) {
                $html .= self::childCard($child, (int) ($settings['styles']['image_size'] ?? 42));
            }
            $html .= '</div>';
        }
        return $html . self::banner($cat, $url, $settings) . '</section>';
    }

    private static function childCard(array $child, int $imageSize): string
    {
        if ($child['url'] === '') {
            return '';
        }
        $media = $child['image'] !== '' ? self::img($child['image'], '', $imageSize) : self::icon('tag');
        return '<a href="' . esc_url($child['url']) . '" class="fa-mega-subcat-item"><span class="fa-mega-subcat-icon">' . $media . '</span><span class="fa-mega-subcat-text"><strong>' . esc_html($child['name']) . '</strong><small>' . esc_html(sprintf(_n('%s محصول', '%s محصول', $child['count'], 'fandoogh'), number_format_i18n($child['count']))) . '</small></span></a>';
    }

    private static function banner(array $cat, string $fallbackUrl, array $settings): string
    {
        $banner = $settings['banners'][$cat['id']] ?? [];
        if (($banner['type'] ?? '') === 'image' && ! empty($banner['image_id'])) {
            $src = wp_get_attachment_image_url((int) $banner['image_id'], 'medium_large');
            if ($src) {
                return '<div class="fa-mega-banner fa-mega-banner-image"><img data-fa-src="' . esc_url($src) . '" alt="" decoding="async" width="768" height="200"></div>';
            }
        }
        if (($banner['type'] ?? '') === 'html' && ! empty($banner['html'])) {
            return '<div class="fa-mega-banner fa-mega-banner-html">' . wp_kses_post($banner['html']) . '</div>';
        }
        $title = $banner['title'] ?? sprintf(__('پیشنهاد ویژه %s', 'fandoogh'), $cat['name']);
        $text = $banner['text'] ?? __('محصولات منتخب این دسته را ببینید.', 'fandoogh');
        $button = $banner['button_text'] ?? __('مشاهده پیشنهادات', 'fandoogh');
        $url = $banner['button_url'] ?? $fallbackUrl;
        $html = '<div class="fa-mega-banner"><div><h4>' . esc_html((string) $title) . '</h4><p>' . esc_html((string) $text) . '</p></div>';
        return $html . ($url !== '' && $button !== '' ? '<a class="fa-mega-banner-btn" href="' . esc_url((string) $url) . '">' . esc_html((string) $button) . '</a>' : '') . '</div>';
    }
}
