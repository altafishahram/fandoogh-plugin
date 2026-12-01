<?php

declare(strict_types=1);

namespace {
    define('ABSPATH', __DIR__);

    final class WP_Error
    {
    }

    final class WP_Post
    {
        public function __construct(
            public int $ID,
            public string $post_type,
            public string $comment_status
        ) {
        }
    }

    final class WP_Term
    {
        public function __construct(
            public string $name = 'Test category'
        ) {
        }
    }

    $termMeta = [42 => 77];
    $posts = [77 => new WP_Post(77, 'fa_review_proxy', 'closed')];
    $updates = [];
    $inserted = [];
    $postMeta = [];
    $nextPostId = 90;

    function get_term_meta(int $termId, string $key, bool $single = true): mixed
    {
        return $GLOBALS['termMeta'][$termId] ?? 0;
    }

    function get_post(int $postId): WP_Post|false
    {
        return $GLOBALS['posts'][$postId] ?? false;
    }

    function wp_update_post(array $data): int
    {
        $GLOBALS['updates'][] = $data;
        $post = $GLOBALS['posts'][$data['ID']];
        $post->comment_status = $data['comment_status'];
        return $post->ID;
    }

    function get_term(int $termId): WP_Term|false
    {
        return new WP_Term();
    }

    function wp_insert_post(array $data, bool $wpError = false): int|WP_Error
    {
        $GLOBALS['inserted'][] = $data;
        $id = $GLOBALS['nextPostId']++;
        $GLOBALS['posts'][$id] = new WP_Post($id, $data['post_type'], $data['comment_status']);
        return $id;
    }

    function is_wp_error(mixed $value): bool
    {
        return $value instanceof WP_Error;
    }

    function update_post_meta(int $postId, string $key, mixed $value): bool
    {
        $GLOBALS['postMeta'][$postId][$key] = $value;
        return true;
    }

    function update_term_meta(int $termId, string $key, mixed $value): bool
    {
        $GLOBALS['termMeta'][$termId] = $value;
        return true;
    }

    function wp_delete_post(int $postId, bool $forceDelete = false): bool
    {
        unset($GLOBALS['posts'][$postId]);
        return true;
    }

    function delete_term_meta(int $termId, string $key): bool
    {
        unset($GLOBALS['termMeta'][$termId]);
        return true;
    }
}

namespace Fandoogh\Core\Constants {
    final class ContentTypes
    {
        public const REVIEW_PROXY = 'fa_review_proxy';
    }

    final class Taxonomies
    {
        public const PRODUCT_CATEGORY = 'product_cat';
    }
}

namespace Fandoogh\Core\Constants\Meta {
    final class ReviewMeta
    {
        public const PROXY_ID = 'fa_review_proxy_id';
        public const PROXY_OBJECT_TYPE = 'fa_review_object_type';
        public const PROXY_OBJECT_ID = 'fa_review_object_id';
    }
}

namespace {
    require dirname(__DIR__) . '/app/Core/Managers/ReviewProxyManager.php';

    use Fandoogh\Core\Managers\ReviewProxyManager;

    $checks = 0;
    $check = static function (bool $condition, string $message) use (&$checks): void {
        ++$checks;
        if (! $condition) {
            throw new RuntimeException($message);
        }
    };

    // Existing closed proxy posts remain closed.
    $id = ReviewProxyManager::get(42);
    $check($id === 77, 'An existing proxy ID must be reused.');
    $check($GLOBALS['posts'][77]->comment_status === 'closed', 'An existing proxy must remain closed to native comment endpoints.');
    $check($GLOBALS['updates'] === [], 'An already-closed proxy must not be written again.');

    // Proxies opened by an earlier build are closed again.
    $GLOBALS['posts'][77]->comment_status = 'open';
    $GLOBALS['updates'] = [];
    $id = ReviewProxyManager::get(42);
    $check($id === 77, 'An existing open proxy must be reused.');
    $check($GLOBALS['posts'][77]->comment_status === 'closed', 'An existing open proxy must be closed again.');
    $check(count($GLOBALS['updates']) === 1, 'An open proxy must be updated once.');

    // New proxy posts must explicitly allow comments regardless of global defaults.
    $GLOBALS['termMeta'][43] = 0;
    $id = ReviewProxyManager::get(43);
    $check($id === 90, 'A missing proxy must be created.');
    $check(($GLOBALS['inserted'][0]['comment_status'] ?? '') === 'closed', 'A new proxy must be created with native comments closed.');
    $check(($GLOBALS['termMeta'][43] ?? 0) === 90, 'The new proxy ID must be stored on the category.');

    // A stale term-meta reference to a different post type must not be reused.
    $GLOBALS['termMeta'][44] = 88;
    $GLOBALS['posts'][88] = new WP_Post(88, 'product', 'open');
    $id = ReviewProxyManager::get(44);
    $check($id === 91, 'A proxy reference to an unrelated post type must be replaced.');
    $check(($GLOBALS['termMeta'][44] ?? 0) === 91, 'The replacement proxy ID must be stored.');

    echo "Reviews proxy manager: {$checks} checks passed.\n";
}
