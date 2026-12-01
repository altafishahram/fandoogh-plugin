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
function get_option(string $key, mixed $default = false): mixed { return $GLOBALS['fa_test_settings'] ?? $default; }
function get_terms(array $args): array|WP_Error
{
    $parent = new WP_Term(10, 0, 'دسته اصلی');
    $child = new WP_Term(11, 10, 'زیر دسته', 7);
    $grandchild = new WP_Term(12, 11, 'زیر دسته عمیق', 5);
    $unsafe = new WP_Term(13, 11, 'لینک نامعتبر', 1);
    return ($args['parent'] ?? null) === 0 ? [$parent] : [$child, $grandchild, $unsafe];
}
function is_wp_error(mixed $value): bool { return $value instanceof WP_Error; }
$GLOBALS['fa_test_term_link_calls'] = 0;
function get_term_link(WP_Term $term): string
{
    $GLOBALS['fa_test_term_link_calls']++;
    return $term->term_id === 13 ? 'javascript:alert(1)' : 'https://example.test/category/' . $term->term_id;
}
function get_term_meta(int $termId, string $key, bool $single = false): int { return $termId === 11 ? 101 : 0; }
function wp_get_attachment_image_url(int $attachmentId, string $size): string { return 'https://example.test/image.jpg'; }
function wp_unique_id(string $prefix = ''): string { static $id = 0; return $prefix . ++$id; }
function esc_attr(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function esc_html(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function esc_url(string $value): string { return $value; }
function esc_url_raw(string $value): string { return preg_match('#^https?://#i', $value) ? $value : ''; }
function esc_attr__(string $value, string $domain = ''): string { return $value; }
function esc_html__(string $value, string $domain = ''): string { return $value; }
function __(string $value, string $domain = ''): string { return $value; }
function _n(string $single, string $plural, int $number, string $domain = ''): string { return $number === 1 ? $single : $plural; }
function number_format_i18n(int $number): string { return (string) $number; }
$GLOBALS['fa_test_json_encode_calls'] = 0;
function wp_json_encode(mixed $value, int $flags = 0): string|false
{
    $GLOBALS['fa_test_json_encode_calls']++;
    return json_encode($value, $flags);
}
function wp_style_is(string $handle, string $status = 'enqueued'): bool { return true; }
function wp_enqueue_style(string $handle): void {}
function wp_enqueue_script(string $handle): void {}

require dirname(__DIR__) . '/modules/mega-menu/Repository.php';
require dirname(__DIR__) . '/modules/mega-menu/Service.php';
require dirname(__DIR__) . '/modules/mega-menu/Frontend.php';
require dirname(__DIR__) . '/modules/mega-menu/SharedData.php';
require dirname(__DIR__) . '/modules/mega-menu/Renderer.php';
require dirname(__DIR__) . '/modules/mega-menu/MobileRenderer.php';

// Mobile output shares the core tree but must not carry desktop-only presentation data.
$GLOBALS['fa_test_settings'] = [
    'banners' => [
        10 => [
            'enabled' => true,
            'type' => 'text',
            'title' => 'پیشنهاد ویژه',
            'text' => 'متن بنر',
            'button_text' => 'مشاهده',
            'button_url' => 'https://example.test/deal',
        ],
    ],
];

$mobile = \\Fandoogh\\Modules\\MegaMenu\\MobileRenderer::render(['show_category_images' => true]);
$desktop = \\Fandoogh\\Modules\\MegaMenu\\Renderer::render(['show_category_images' => true]);
preg_match('/data-fa-mega-data-id="([^"]+)"/', $desktop, $desktopId);
preg_match('/data-fa-menu-data-id="([^"]+)"/', $mobile, $mobileId);
if (empty($desktopId[1]) || ($desktopId[1] ?? '') !== ($mobileId[1] ?? '')) {
    throw new RuntimeException('Desktop and mobile renderers with matching settings should reference the same payload.');
}
if (($GLOBALS['fa_test_term_link_calls'] ?? 0) !== 4 || ($GLOBALS['fa_test_json_encode_calls'] ?? 0) !== 2) {
    throw new RuntimeException('Matching widgets should reuse the built payload without repeating category URL or JSON work.');
}
if (substr_count($desktop . $mobile, 'class="fa-menu-shared-data"') !== 1) {
    throw new RuntimeException('Matching desktop and mobile widgets should emit their shared category payload only once.');
}
if (substr_count($desktop . $mobile, 'class="fa-menu-desktop-metadata"') !== 1 || str_contains($mobile, 'fa-menu-desktop-metadata')) {
    throw new RuntimeException('Desktop-only counts and banners should not be serialized into the mobile output.');
}
if (str_contains($desktop, 'fa-mega-panels-data') || str_contains($mobile, 'fa-mobile-nav-tree-data')) {
    throw new RuntimeException('Legacy renderer-specific category payloads should no longer be emitted.');
}
if (str_contains($desktop, 'fa-mega-cat') || str_contains($desktop, 'fa-mega-panel')) {
    throw new RuntimeException('Desktop category tabs and panels should be created from the shared payload on demand.');
}

preg_match('/<script[^>]*class="fa-menu-shared-data"[^>]*>(.*?)<\/script>/s', $desktop . $mobile, $payloadMatch);
$payload = json_decode($payloadMatch[1] ?? '', true);
if (! is_array($payload) || ($payload[0]['label'] ?? '') !== 'دسته اصلی') {
    throw new RuntimeException('The shared payload should contain the selected root category.');
}
if (($payload[0]['children'][0]['label'] ?? '') !== 'زیر دسته' || isset($payload[0]['children'][0]['count_label'])) {
    throw new RuntimeException('The shared category payload should contain hierarchy without desktop-only count labels.');
}
if (isset($payload[0]['banner_html'])) {
    throw new RuntimeException('Promotional banner HTML should not be included in the shared mobile category tree.');
}
preg_match('/<script[^>]*class="fa-menu-desktop-metadata"[^>]*>(.*?)<\\/script>/s', $desktop, $metadataMatch);
$metadata = json_decode($metadataMatch[1] ?? '', true);
if (($metadata[10]['counts'][11] ?? '') !== '7 محصول' || ! str_contains((string) ($metadata[10]['banner_html'] ?? ''), 'پیشنهاد ویژه')) {
    throw new RuntimeException('Desktop-only metadata should preserve category counts and configured banners.');
}
if (isset($payload[0]['children'][0]['children'][0]['count_label'])) {
    throw new RuntimeException('Product count labels should not be duplicated for deeper mobile-only levels.');
}
if (isset($payload[0]['children'][0]['children'][1])) {
    throw new RuntimeException('Unsafe category URLs should be rejected before entering the shared payload.');
}
if (($payload[0]['children'][0]['image'] ?? '') !== 'https://example.test/image.jpg') {
    throw new RuntimeException('The shared payload should preserve category image URLs when images are enabled.');
}

$withoutImage = \Fandoogh\Modules\MegaMenu\Renderer::render(['show_category_images' => false]);
preg_match('/<script[^>]*class="fa-menu-shared-data"[^>]*>(.*?)<\/script>/s', $withoutImage, $withoutImageMatch);
$withoutImagePayload = json_decode($withoutImageMatch[1] ?? '', true);
if (($GLOBALS['fa_test_term_link_calls'] ?? 0) !== 4 || ($GLOBALS['fa_test_json_encode_calls'] ?? 0) !== 3) {
    throw new RuntimeException('A different image setting should build and encode its own payload once.');
}
if (isset($withoutImagePayload[0]['children'][0]['image'])) {
    throw new RuntimeException('Image URLs should be omitted from the shared payload when images are disabled.');
}

echo "Mega menu renderer tests passed.\n";
