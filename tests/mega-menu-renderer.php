<?php

declare(strict_types=1);

define('ABSPATH', __DIR__ . '/');

final class WP_Term
{
    public int $term_id;
    public int $parent;
    public string $name;
    public int $count;

    public function __construct(int $id, int $parent, string $name, int $count = 0)
    {
        $this->term_id = $id;
        $this->parent = $parent;
        $this->name = $name;
        $this->count = $count;
    }
}

final class WP_Error
{
}

function absint(mixed $value): int { return abs((int) $value); }
function taxonomy_exists(string $taxonomy): bool { return $taxonomy === 'product_cat'; }
function get_option(string $key, mixed $default = false): mixed { return $default; }
function get_terms(array $args): array|WP_Error
{
    $parent = new WP_Term(10, 0, 'دسته اصلی');
    $child = new WP_Term(11, 10, 'زیر دسته', 7);
    return ($args['parent'] ?? null) === 0 ? [$parent] : [$child];
}
function is_wp_error(mixed $value): bool { return $value instanceof WP_Error; }
function get_term_link(WP_Term $term): string { return 'https://example.test/category/' . $term->term_id; }
function get_term_meta(int $termId, string $key, bool $single = false): int { return $termId === 11 ? 101 : 0; }
function wp_get_attachment_image_url(int $attachmentId, string $size): string { return 'https://example.test/image.jpg'; }
function wp_unique_id(string $prefix = ''): string { static $id = 0; return $prefix . ++$id; }
function esc_attr(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function esc_html(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function esc_url(string $value): string { return $value; }
function esc_attr__(string $value, string $domain = ''): string { return $value; }
function esc_html__(string $value, string $domain = ''): string { return $value; }
function __(string $value, string $domain = ''): string { return $value; }
function _n(string $single, string $plural, int $number, string $domain = ''): string { return $number === 1 ? $single : $plural; }
function number_format_i18n(int $number): string { return (string) $number; }
function wp_json_encode(mixed $value, int $flags = 0): string|false { return json_encode($value, $flags); }
function wp_style_is(string $handle, string $status = 'enqueued'): bool { return true; }
function wp_enqueue_style(string $handle): void {}
function wp_enqueue_script(string $handle): void {}

require dirname(__DIR__) . '/modules/mega-menu/Repository.php';
require dirname(__DIR__) . '/modules/mega-menu/Service.php';
require dirname(__DIR__) . '/modules/mega-menu/Frontend.php';
require dirname(__DIR__) . '/modules/mega-menu/Renderer.php';

$withImage = \Fandoogh\Modules\MegaMenu\Renderer::render(['show_category_images' => true]);
if (! str_contains($withImage, 'class="fa-mega-subcat-item has-image"')) {
    throw new RuntimeException('Subcategory cards with an image should expose the image layout class.');
}
if (! preg_match('/<a[^>]*class="fa-mega-subcat-item has-image"><img[^>]*class="fa-mega-subcat-icon"[^>]*><strong>زیر دسته<\/strong><small>7 محصول<\/small><\/a>/', $withImage)) {
    throw new RuntimeException('Image, title and count should be direct children of the subcategory link.');
}
if (str_contains($withImage, 'fa-mega-subcat-icon"><img') || str_contains($withImage, 'fa-mega-subcat-text')) {
    throw new RuntimeException('Legacy nested subcategory wrappers should not be rendered.');
}

$withoutImage = \Fandoogh\Modules\MegaMenu\Renderer::render(['show_category_images' => false]);
if (! str_contains($withoutImage, 'class="fa-mega-subcat-item"><strong>زیر دسته</strong><small>7 محصول</small></a>')) {
    throw new RuntimeException('Subcategory cards without images should keep a compact two-node content structure.');
}
if (str_contains($withoutImage, 'fa-mega-subcat-text') || str_contains($withoutImage, 'fa-mega-subcat-icon')) {
    throw new RuntimeException('Image-free cards should not include image or text wrapper markup.');
}

echo "Mega menu renderer tests passed.\n";
