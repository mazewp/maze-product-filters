<?php
/**
 * What the plugin reads about the store's catalogue: facet sources, terms and price bounds.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Core\Contracts;

defined('ABSPATH') || exit;

/**
 * @since 1.0.0
 */
interface Catalogue
{
    /**
     * Facet sources: product taxonomies and global attributes, with labels and term counts.
     *
     * @return list<array{type: string, source: string, label: string, terms: int, hierarchical: bool}>
     */
    public function sources(): array;

    /**
     * Source names that exist, by facet type, for the definition validator.
     *
     * @return array<string, list<string>>
     */
    public function sourceNames(): array;

    /** Published products. */
    public function productCount(): int;

    /**
     * Terms of a taxonomy matching a search, at most `$limit`.
     *
     * @param list<int> $include Term IDs to return as well (to label saved picks).
     * @return list<array{id: int, name: string, slug: string, taxonomy: string, parent: int, count: int}>
     */
    public function searchTerms(string $taxonomy, string $search, int $limit, array $include = []): array;
}
