<?php
/**
 * Count engines, by priority. The first available one answers (RM 14.1). Free registers `store_api`.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Core\Registries;

defined('ABSPATH') || exit;

use MazewpMpf\Core\Contracts\Counter;

/**
 * @since 1.0.0
 */
final class CounterRegistry
{
    /** @var array<string, array{counter: Counter, priority: int}> */
    private array $counters = [];

    /** Lower priority numbers are asked first. */
    public function register(Counter $counter, int $priority = 50): void
    {
        $this->counters[$counter->name()] = ['counter' => $counter, 'priority' => $priority];
    }

    public function active(): ?Counter
    {
        $list = $this->counters;
        uasort($list, static fn (array $a, array $b): int => $a['priority'] <=> $b['priority']);
        foreach ($list as $entry) {
            if ($entry['counter']->available()) {
                return $entry['counter'];
            }
        }

        return null;
    }

    /** @return list<string> */
    public function names(): array
    {
        return array_keys($this->counters);
    }
}
