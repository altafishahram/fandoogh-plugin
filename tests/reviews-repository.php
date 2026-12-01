<?php

declare(strict_types=1);

namespace {
    define('ABSPATH', __DIR__);

    final class WP_Error
    {
        public function __construct(
            public string $code,
            public string $message
        ) {
        }
    }

    final class WP_Term
    {
    }

    $reviewStatus = 'unapproved';
    $statusUpdates = [];
    $deletedComments = [];
    $savedCommentMeta = [];
    $forceStatusError = false;

    function absint(mixed $value): int
    {
        return abs((int) $value);
    }

    function get_term(int $termId, string $taxonomy): WP_Term
    {
        return new WP_Term();
    }

    function wp_new_comment(array $data, bool $wpError = false): int
    {
        return 100;
    }

    function wp_get_comment_status(int $commentId): string|false
    {
        return $GLOBALS['reviewStatus'];
    }

    function wp_set_comment_status(int $commentId, string $status, bool $wpError = false): bool|WP_Error
    {
        $GLOBALS['statusUpdates'][] = [$commentId, $status];

        if ($GLOBALS['forceStatusError']) {
            return new WP_Error('db_update_error', 'Simulated status update failure.');
        }

        $GLOBALS['reviewStatus'] = 'unapproved';
        return true;
    }

    function wp_delete_comment(int $commentId, bool $forceDelete = false): bool
    {
        $GLOBALS['deletedComments'][] = $commentId;
        return true;
    }

    function is_wp_error(mixed $value): bool
    {
        return $value instanceof WP_Error;
    }

    function __(string $text, string $domain = ''): string
    {
        return $text;
    }
}

namespace Fandoogh\Core\Constants {
    final class Taxonomies
    {
        public const PRODUCT_CATEGORY = 'product_cat';
    }
}

namespace Fandoogh\Core\Constants\Meta {
    final class ReviewMeta
    {
        public const RATING = 'fa_rating';
    }
}

namespace Fandoogh\Core\Managers {
    final class ReviewProxyManager
    {
        public static function get(int $termId): int
        {
            return 55;
        }
    }

    final class MetaManager
    {
        public static function updateComment(int $commentId, string $key, mixed $value): bool
        {
            $GLOBALS['savedCommentMeta'][$commentId][$key] = $value;
            return true;
        }
    }
}

namespace {
    require dirname(__DIR__) . '/modules/reviews/Repository.php';

    use Fandoogh\Modules\Reviews\Repository;

    $checks = 0;

    $check = static function (bool $condition, string $message) use (&$checks): void {
        ++$checks;
        if (! $condition) {
            throw new RuntimeException($message);
        }
    };

    $repository = new Repository();
    $data = [
        'author' => 'Reviewer',
        'email' => 'reviewer@example.com',
        'content' => 'A useful review.',
        'rating' => 5,
    ];

    // First-time comments are commonly already unapproved by wp_new_comment().
    $GLOBALS['reviewStatus'] = 'unapproved';
    $GLOBALS['statusUpdates'] = [];
    $GLOBALS['deletedComments'] = [];
    $result = $repository->insert(42, $data);
    $check($result === 100, 'An already-unapproved review must be retained.');
    $check($GLOBALS['statusUpdates'] === [], 'An already-unapproved review must not be updated again.');
    $check($GLOBALS['deletedComments'] === [], 'An already-unapproved review must not be deleted.');
    $check(($GLOBALS['savedCommentMeta'][100]['fa_rating'] ?? null) === 5, 'Rating metadata must be saved.');

    // Auto-approved comments must still be moved to moderation.
    $GLOBALS['reviewStatus'] = 'approved';
    $GLOBALS['statusUpdates'] = [];
    $GLOBALS['deletedComments'] = [];
    $result = $repository->insert(42, $data);
    $check($result === 100, 'An approved comment must be retained after it is held.');
    $check($GLOBALS['statusUpdates'] === [[100, 'hold']], 'An approved comment must be moved to hold.');
    $check($GLOBALS['deletedComments'] === [], 'A successfully held comment must not be deleted.');

    // Spam and trash states are left to WordPress moderation.
    foreach (['spam', 'trash'] as $status) {
        $GLOBALS['reviewStatus'] = $status;
        $GLOBALS['statusUpdates'] = [];
        $GLOBALS['deletedComments'] = [];
        $result = $repository->insert(42, $data);
        $check($result === 100, 'A ' . $status . ' comment should retain its moderation state.');
        $check($GLOBALS['statusUpdates'] === [], 'A ' . $status . ' comment must not be reclassified.');
        $check($GLOBALS['deletedComments'] === [], 'A ' . $status . ' comment must not be deleted.');
    }

    // Unknown states and failed approval transitions fail closed.
    $GLOBALS['reviewStatus'] = false;
    $GLOBALS['deletedComments'] = [];
    $result = $repository->insert(42, $data);
    $check($result instanceof WP_Error, 'An unknown comment status must return an error.');
    $check($GLOBALS['deletedComments'] === [100], 'A comment with an unknown status must be rolled back.');

    $GLOBALS['reviewStatus'] = 'approved';
    $GLOBALS['forceStatusError'] = true;
    $GLOBALS['deletedComments'] = [];
    $result = $repository->insert(42, $data);
    $check($result instanceof WP_Error, 'A failed hold transition must return an error.');
    $check($GLOBALS['deletedComments'] === [100], 'A comment that could remain public after a failed hold must be deleted.');

    echo "Reviews repository: {$checks} checks passed.\n";
}
