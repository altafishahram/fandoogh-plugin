<?php

declare(strict_types=1);

namespace {
    define('ABSPATH', __DIR__);

    final class FakeWpdb
    {
        public string $posts = 'wp_posts';
        public int $calls = 0;

        /** @param array<int,int> $ids */
        public function __construct(private array $ids)
        {
        }

        public function prepare(string $query, string $postType, int $lastId): array
        {
            return [$query, $postType, $lastId];
        }

        /** @return array<int,int> */
        public function get_col(array $prepared): array
        {
            ++$this->calls;
            [, $postType, $lastId] = $prepared;

            if ($postType !== 'fa_customer') {
                throw new RuntimeException('Unexpected post type in cleanup query.');
            }

            $remaining = array_values(array_filter(
                $this->ids,
                static fn (int $id): bool => $id > $lastId
            ));

            return array_slice($remaining, 0, 100);
        }
    }

    function absint(mixed $value): int
    {
        return abs((int) $value);
    }

    $GLOBALS['wpdb'] = new FakeWpdb(range(1, 205));
}

namespace {
    require dirname(__DIR__) . '/app/Core/CleanupManager.php';

    use Fandoogh\Core\CleanupManager;

    $checks = 0;
    $check = static function (bool $condition, string $message) use (&$checks): void {
        ++$checks;
        if (! $condition) {
            throw new RuntimeException($message);
        }
    };

    $method = new ReflectionMethod(CleanupManager::class, 'postIds');
    $method->setAccessible(true);
    $generator = $method->invoke(new CleanupManager(), 'fa_customer');

    $check($generator instanceof Generator, 'Cleanup IDs must be streamed through a generator.');

    $ids = iterator_to_array($generator, false);
    $check(count($ids) === 205, 'All post IDs must be returned.');
    $check($ids[0] === 1 && $ids[204] === 205, 'IDs must remain ordered and complete.');
    $check($GLOBALS['wpdb']->calls === 3, 'The query must fetch 100 IDs per batch.');
    $check(count(array_unique($ids)) === 205, 'Batched pagination must not duplicate IDs.');

    echo "Cleanup manager: {$checks} checks passed.\n";
}
