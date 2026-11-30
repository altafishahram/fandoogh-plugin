<?php

declare(strict_types=1);

define('ABSPATH', __DIR__ . '/');

final class WP_Term
{
    public int $term_id;
    public int $parent;

    public function __construct(int $termId, int $parent)
    {
        $this->term_id = $termId;
        $this->parent = $parent;
    }
}

final class WP_Error
{
}

$GLOBALS['fa_test_get_terms_calls'] = 0;

function get_terms(array $args): array|WP_Error
{
    $GLOBALS['fa_test_get_terms_calls']++;

    return [
        new WP_Term(11, 10),
        new WP_Term(12, 10),
        new WP_Term(21, 20),
    ];
}

function is_wp_error(mixed $value): bool
{
    return $value instanceof WP_Error;
}

require dirname(__DIR__) . '/modules/mega-menu/Repository.php';

use Fandoogh\Modules\MegaMenu\Repository;

$firstParentChildren = Repository::children(10);
$secondParentChildren = Repository::children(20);
$emptyParentChildren = Repository::children(30);

if (count($firstParentChildren) !== 2 || $firstParentChildren[0]->term_id !== 11) {
    throw new RuntimeException('Children should be grouped by their direct parent.');
}

if (count($secondParentChildren) !== 1 || $secondParentChildren[0]->term_id !== 21) {
    throw new RuntimeException('A different parent should receive only its own children.');
}

if ($emptyParentChildren !== []) {
    throw new RuntimeException('Parents without children should return an empty array.');
}

if ($GLOBALS['fa_test_get_terms_calls'] !== 1) {
    throw new RuntimeException('Product categories should be loaded once per request, not once per parent.');
}

echo "Mega menu repository tests passed.\n";
