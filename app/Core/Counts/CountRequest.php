<?php
/**
 * One counting call: a filter state on a page (its context) and the facets (URL spec entries) to count against it.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Core\Counts;

defined('ABSPATH') || exit;

use MazewpMpf\Core\FilterState\FilterState;
use MazewpMpf\Core\Placement\Context;

/**
 * @since 1.0.0
 */
final class CountRequest
{
    /**
     * @param list<array<string, mixed>> $entries The facets to count.
     * @param list<array<string, mixed>> $spec    The whole panel spec (to read the state).
     */
    public function __construct(public readonly FilterState $state, public readonly array $entries, public readonly Context $context, public readonly array $spec = [])
    {
    }
}
