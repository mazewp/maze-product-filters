<?php
/**
 * Narrowers of the main product query. Every registered narrower that answers is intersected: results only shrink.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Core\Registries;

defined('ABSPATH') || exit;

use MazewpMpf\Core\Contracts\QueryNarrower;
use MazewpMpf\Core\FilterState\FilterState;

/**
 * @since 1.0.0
 */
final class QueryNarrowerRegistry
{
    /** @var array<string, QueryNarrower> */
    private array $narrowers = [];

    public function register(QueryNarrower $narrower): void
    {
        $this->narrowers[$narrower->name()] = $narrower;
    }

    public function remove(string $name): void
    {
        unset($this->narrowers[$name]);
    }

    /** @return list<string> */
    public function names(): array
    {
        return array_keys($this->narrowers);
    }

    /**
     * The IDs every answering narrower agrees on, or null when none answered. An empty list means "no product".
     *
     * @param list<int>|null $already IDs the query is already limited to.
     * @return list<int>|null
     */
    public function narrow(FilterState $state, ?array $already = null): ?array
    {
        $ids = $already;
        foreach ($this->narrowers as $narrower) {
            $found = $narrower->ids($state);
            if ($found === null) {
                continue;
            }
            $ids = $ids === null ? array_values(array_unique(array_map('intval', $found))) : array_values(array_intersect($ids, array_map('intval', $found)));
        }

        return $ids;
    }
}
