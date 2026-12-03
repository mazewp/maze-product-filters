<?php
/**
 * Counts products per facet value for a filter state. Free counts with WooCommerce's Store API; an extension may
 * register a faster counter that says when it can answer.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Core\Contracts;

defined('ABSPATH') || exit;

use MazewpMpf\Core\Counts\CountRequest;

/**
 * @since 1.0.0
 */
interface Counter
{
    public function name(): string;

    /** Whether this counter can answer now (for example, an index is ready). */
    public function available(): bool;

    /**
     * Counts for each request, keyed like the requests. Each result maps a facet ID to value => count (PHP keys a
     * numeric value as an integer).
     *
     * @param array<string, CountRequest> $requests
     * @return array<string, array<string, array<array-key, int>>>
     */
    public function count(array $requests): array;
}
