<?php
/**
 * Answers which values exist for a URL parameter, so crafted values never reach a query.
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
interface TermLookup
{
    /**
     * The values among `$slugs` that are real, public terms of `$taxonomy`.
     *
     * @param list<string> $slugs
     * @return list<string>
     */
    public function existing(string $taxonomy, array $slugs): array;
}
