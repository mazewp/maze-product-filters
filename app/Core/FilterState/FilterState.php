<?php
/**
 * The shopper's filter state: the one model of what is selected (RM 13.7). Immutable; every change returns a copy.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Core\FilterState;

defined('ABSPATH') || exit;

/**
 * @since 1.0.0
 */
final class FilterState
{
    /**
     * @param array<string, list<string>> $values  Parameter => selected values, for list parameters.
     * @param array<string, string>       $extra   Parameters an extension's facet types own (already validated).
     * @param array<string, string>       $keep    Context parameters carried through unchanged (`s`, `post_type`).
     */
    public function __construct(
        public readonly array $values = [],
        public readonly ?float $minPrice = null,
        public readonly ?float $maxPrice = null,
        public readonly string $search = '',
        public readonly bool $sale = false,
        public readonly ?string $orderby = null,
        public readonly ?string $preset = null,
        public readonly array $extra = [],
        public readonly array $keep = [],
    ) {
    }

    /** Whether any filter narrows the results (sorting, the preset pin and context do not). */
    public function isFiltered(): bool
    {
        foreach ($this->values as $list) {
            if ($list !== []) {
                return true;
            }
        }

        return $this->minPrice !== null || $this->maxPrice !== null || $this->search !== '' || $this->sale || $this->extra !== [];
    }

    /** @return list<string> */
    public function selected(string $param): array
    {
        return $this->values[$param] ?? [];
    }

    /**
     * @param list<string> $values
     */
    public function withValues(string $param, array $values): self
    {
        $all = $this->values;
        if ($values === []) {
            unset($all[$param]);
        } else {
            $all[$param] = array_values($values);
        }

        return $this->copy(['values' => $all]);
    }

    public function withoutValue(string $param, string $value): self
    {
        return $this->withValues($param, array_values(array_filter($this->selected($param), static fn (string $v): bool => $v !== $value)));
    }

    public function withPrice(?float $min, ?float $max): self
    {
        return $this->copy(['minPrice' => $min, 'maxPrice' => $max]);
    }

    public function withSearch(string $search): self
    {
        return $this->copy(['search' => $search]);
    }

    public function withSale(bool $sale): self
    {
        return $this->copy(['sale' => $sale]);
    }

    public function withExtra(string $param, ?string $value): self
    {
        $extra = $this->extra;
        if ($value === null || $value === '') {
            unset($extra[$param]);
        } else {
            $extra[$param] = $value;
        }

        return $this->copy(['extra' => $extra]);
    }

    /** Every filter removed; sorting, context and the preset pin kept. */
    public function cleared(): self
    {
        return new self([], null, null, '', false, $this->orderby, $this->preset, [], $this->keep);
    }

    /**
     * A plain array for tests, caches and the conformance suite.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $values = $this->values;
        ksort($values);
        $extra = $this->extra;
        ksort($extra);

        return [
            'values' => (object) $values,
            'min_price' => $this->minPrice,
            'max_price' => $this->maxPrice,
            'search' => $this->search,
            'sale' => $this->sale,
            'orderby' => $this->orderby,
            'preset' => $this->preset,
            'extra' => (object) $extra,
        ];
    }

    /** A stable key for caches. */
    public function key(): string
    {
        return sha1((string) json_encode($this->toArray() + ['keep' => $this->keep]));
    }

    /**
     * @param array<string, mixed> $changes
     */
    private function copy(array $changes): self
    {
        return new self(
            $changes['values'] ?? $this->values,
            array_key_exists('minPrice', $changes) ? $changes['minPrice'] : $this->minPrice,
            array_key_exists('maxPrice', $changes) ? $changes['maxPrice'] : $this->maxPrice,
            $changes['search'] ?? $this->search,
            $changes['sale'] ?? $this->sale,
            $this->orderby,
            $this->preset,
            $changes['extra'] ?? $this->extra,
            $this->keep,
        );
    }
}
