<?php
/**
 * Narrows WooCommerce's main product query to a set of product IDs. Narrowers only ever narrow: the IDs are
 * intersected with anything already narrowed, and WooCommerce still applies status and visibility.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Core\Contracts;

defined('ABSPATH') || exit;

use MazewpMpf\Core\FilterState\FilterState;

/**
 * @since 1.0.0
 */
interface QueryNarrower
{
    public function name(): string;

    /**
     * Product IDs the results must come from, or null when this narrower has nothing to say for the state.
     *
     * @return list<int>|null
     */
    public function ids(FilterState $state): ?array;
}
