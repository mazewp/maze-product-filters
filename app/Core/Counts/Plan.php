<?php
/**
 * Which counting calls a panel needs (RM 10.4). Counts are disjunctive: a facet whose values combine with OR is
 * counted with its own selection removed, so each number says how many products adding that value would give.
 * Facets that share the same reduced state share one call, and no call counts more than 25 facets (the Store API's
 * cap per call).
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
final class Plan
{
    public const MAX_PER_CALL = 25;

    /** Kinds of spec entries that have per-value counts. */
    public const COUNTED = ['terms', 'values', 'toggle'];

    /**
     * @param list<array<string, mixed>> $spec
     * @return array<string, CountRequest> Keyed by a stable key.
     */
    public static function build(array $spec, FilterState $state, Context $context): array
    {
        $groups = [];
        foreach ($spec as $entry) {
            if (!in_array($entry['kind'], self::COUNTED, true)) {
                continue;
            }
            $reduced = $state;
            $param = (string) $entry['param'];
            if ($entry['kind'] === 'toggle') {
                $reduced = $param === 'mpf_sale' ? $state->withSale(false) : $state->withExtra($param, null);
            } elseif ($state->selected($param) !== [] && ($entry['logic'] ?? 'or') === 'or') {
                $reduced = $state->withValues($param, []);
            }
            $key = $reduced->key();
            $groups[$key]['state'] = $reduced;
            $groups[$key]['entries'][] = $entry;
        }
        $out = [];
        foreach ($groups as $key => $group) {
            foreach (array_chunk($group['entries'], self::MAX_PER_CALL) as $n => $chunk) {
                $out[substr($key, 0, 12) . '-' . $n] = new CountRequest($group['state'], $chunk, $context, $spec);
            }
        }

        return $out;
    }
}
