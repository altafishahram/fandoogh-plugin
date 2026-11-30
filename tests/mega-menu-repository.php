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
$GLOBALS['fa_test_term_meta_calls'] = [];
$GLOBALS['fa_test_attachment_url_calls'] = [];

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

function absint(mixed $value): int
{
    return abs((int) $value);
}

function get_term_meta(int $termId, string $key, bool $single = false): int
{
    $GLOBALS['fa_test_term_meta_calls'][$termId] = ($GLOBALS['fa_test_term_meta_calls'][$termId] ?? 0) + 1;
    return $termId === 11 ? 101 : 0;
}

function wp_get_attachment_image_url(int $attachmentId, string $size): string
{
    $GLOBALS['fa_test_attachment_url_calls'][$attachmentId] = ($GLOBALS['fa_test_attachment_url_calls'][$attachmentId] ?? 0) + 1;
    return 'https://example.test/image-' . $attachmentId . '.jpg';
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

$firstImage = Repository::imageUrl(11);
$secondImage = Repository::imageUrl(11);
$missingImage = Repository::imageUrl(12);
$missingImageAgain = Repository::imageUrl(12);

if ($firstImage !== $secondImage || $firstImage !== 'https://example.test/image-101.jpg') {
    throw new RuntimeException('Category image URLs should remain consistent.');
}

if ($missingImage !== '' || $missingImageAgain !== '') {
    throw new RuntimeException('Categories without thumbnails should return an empty URL.');
}

if (($GLOBALS['fa_test_term_meta_calls'][11] ?? 0) !== 1 || ($GLOBALS['fa_test_term_meta_calls'][12] ?? 0) !== 1) {
    throw new RuntimeException('Category thumbnail metadata should be read only once per term per request.');
}

if (($GLOBALS['fa_test_attachment_url_calls'][101] ?? 0) !== 1) {
    throw new RuntimeException('Attachment thumbnail URLs should be resolved only once per term per request.');
}

echo "Mega menu repository tests passed.\n";
