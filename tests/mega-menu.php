<?php

declare(strict_types=1);

namespace {
    define('ABSPATH', __DIR__);

    $options = [];
    $transients = [];
    $terms = [];
    $termMeta = [];

    function taxonomy_exists(string $tax): bool { return $tax === 'product_cat'; }
    function get_option(string $key, $default = false) { return $GLOBALS['options'][$key] ?? $default; }
    function update_option(string $key, $value, $autoload = null): bool { $GLOBALS['options'][$key] = $value; return true; }
    function get_transient(string $key) { return $GLOBALS['transients'][$key] ?? false; }
    function set_transient(string $key, $value, int $expiration = 0): bool { $GLOBALS['transients'][$key] = $value; return true; }
    function wp_json_encode($data, int $options = 0, int $depth = 512): string { return json_encode($data, $options); }
    function get_locale(): string { return 'fa_IR'; }
    function esc_attr(string $text): string { return htmlspecialchars($text, ENT_QUOTES); }
    function esc_html(string $text): string { return htmlspecialchars($text, ENT_QUOTES); }
    function esc_url(string $url): string { return htmlspecialchars($url, ENT_QUOTES); }
    function wp_kses_post(string $data): string { return $data; }
    function absint($val): int { return abs((int) $val); }
    function wp_unique_id(string $prefix = ''): string { static $i = 0; return $prefix . (++$i); }
    function is_wp_error($thing): bool { return false; }
    function number_format_i18n($number, int $decimals = 0): string { return (string) $number; }
    function _n(string $single, string $plural, $number, string $domain = 'default'): string { return $single; }
    function __(string $text, string $domain = 'default'): string { return $text; }
    function esc_attr__(string $text, string $domain = 'default'): string { return htmlspecialchars($text, ENT_QUOTES); }
    function esc_html__(string $text, string $domain = 'default'): string { return htmlspecialchars($text, ENT_QUOTES); }
    function sanitize_hex_color(string $color): string { return $color; }
    function sanitize_text_field(string $str): string { return trim($str); }
    function sanitize_textarea_field(string $str): string { return trim($str); }
    function sanitize_key(string $key): string { return preg_replace('/[^a-z0-9_\-]/', '', strtolower($key)); }
    function term_exists($term, string $taxonomy = '', ?int $parent = null) { return true; }
    function get_term($term, string $taxonomy = '') {
        $id = absint($term);
        return $GLOBALS['terms'][$id] ?? null;
    }
    function _prime_post_caches(array $ids, bool $update_meta = true, bool $update_term = true): void {}
    function wp_get_attachment_image_url(int $id, $size = 'thumbnail') { return "https://example.com/img/{$id}.jpg"; }
    function get_term_meta(int $term_id, string $key = '', bool $single = false) { return $GLOBALS['termMeta'][$term_id][$key] ?? ''; }
    function get_term_link($term, string $taxonomy = '') {
        $id = is_object($term) ? $term->term_id : $term;
        return "https://example.com/cat/{$id}";
    }
    function get_terms(array $args) {
        return array_values($GLOBALS['terms']);
    }

    class TermMock {
        public int $term_id;
        public string $name;
        public int $parent;
        public int $count;
        public function __construct(int $id, string $name, int $parent = 0, int $count = 5) {
            $this->term_id = $id;
            $this->name = $name;
            $this->parent = $parent;
            $this->count = $count;
        }
    }

    // Register dummy terms: 2 parents, 2 children
    $terms[1] = new TermMock(1, 'دیجیتال', 0, 10);
    $terms[2] = new TermMock(2, 'پوشاک', 0, 8);
    $terms[10] = new TermMock(10, 'موبایل', 1, 6);
    $terms[11] = new TermMock(11, 'لپ‌تاپ', 1, 4);
    $terms[20] = new TermMock(20, 'پیراهن', 2, 8);

    $termMeta[10]['thumbnail_id'] = '101';
}

namespace Fandoogh\Modules\MegaMenu {
    class Frontend {
        public static function enqueue(): void {}
        public static function enqueueMobile(): void {}
    }
}

namespace {
    require_once dirname(__DIR__) . '/modules/mega-menu/Repository.php';
    require_once dirname(__DIR__) . '/modules/mega-menu/Service.php';
    require_once dirname(__DIR__) . '/modules/mega-menu/Renderer.php';
    require_once dirname(__DIR__) . '/modules/mega-menu/MobileRenderer.php';

    use Fandoogh\Modules\MegaMenu\Repository;
    use Fandoogh\Modules\MegaMenu\Renderer;
    use Fandoogh\Modules\MegaMenu\MobileRenderer;

    function check(bool $cond, string $msg): void {
        if (! $cond) {
            throw new RuntimeException("Assertion failed: {$msg}");
        }
    }

    // Test 1: tree() loads full hierarchy with children
    $tree = Repository::tree();
    check(count($tree) === 2, 'Tree returns 2 root parents');
    check($tree[0]['name'] === 'دیجیتال', 'First root is digital');
    check(count($tree[0]['children']) === 2, 'Digital has 2 children');
    check($tree[0]['children'][0]['name'] === 'موبایل', 'First child is mobile');
    check($tree[0]['children'][0]['image'] === 'https://example.com/img/101.jpg', 'Thumbnail resolved for child');
    check(count($tree[1]['children']) === 1, 'Clothing has 1 child');

    // Test 2: tree() with includedParentIds filters parents
    $filteredTree = Repository::tree([2]);
    check(count($filteredTree) === 1, 'Filtered tree has 1 parent');
    check($filteredTree[0]['id'] === 2, 'Filtered parent is clothing');

    // Test 3: flush() updates GEN_KEY
    check(empty(get_option(Repository::GEN_KEY)), 'Initial gen key empty');
    Repository::flush();
    $gen1 = get_option(Repository::GEN_KEY);
    check(! empty($gen1), 'Gen key populated on flush');

    // Test 4: render() outputs markup, uses template for lazy DOM, and caches in transient
    $html1 = Renderer::render(['interaction_mode' => 'hover']);
    check(str_contains($html1, 'data-fa-mega-menu'), 'Output contains wrapper attribute');
    check(str_contains($html1, 'data-interaction-mode="hover"'), 'Interaction mode included');
    check(str_contains($html1, '<svg class="fa-mega-ico"'), 'SVG icon rendered');
    check(str_contains($html1, 'data-fa-src="https://example.com/img/101.jpg"'), 'Lazy loading image attribute present');
    check(! str_contains($html1, '{{FA_INSTANCE}}'), 'Token replaced with unique id');

    // Check DOM reduction: panel 1 is in DOM, panel 2 is in <template>
    check(str_contains($html1, 'role="tabpanel"'), 'First panel rendered directly');
    check(str_contains($html1, '<template id="'), 'Subsequent panels wrapped in template tags');

    // Verify transient cache was written
    check(count($GLOBALS['transients']) > 0, 'Transient cache created');

    // Test 5: MobileRenderer uses tree() and caches
    $mobHtml = MobileRenderer::render();
    check(str_contains($mobHtml, 'data-fa-mobile-nav'), 'Mobile nav rendered');
    check(str_contains($mobHtml, 'data-level="root"'), 'Mobile nav root level present');

    // Test 6: flush invalidates cache key
    Repository::flush();
    $gen2 = get_option(Repository::GEN_KEY);
    check($gen1 !== $gen2, 'Gen key changed after second flush');

    echo "Mega menu: all checks passed successfully (DOM optimization & caching verified).\n";
}
