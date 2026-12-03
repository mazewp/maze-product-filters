<?php
/**
 * The storefront's view of a request: the URL spec of a preset, the shopper's filter state read from the URL, and
 * the state every narrower sees (search, on sale and extension parameters of any enabled preset).
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Platforms\WooCommerce\Storefront;

defined('ABSPATH') || exit;

use MazewpMpf\Core\Facets\FacetTypeRegistry;
use MazewpMpf\Core\FilterState\FilterState;
use MazewpMpf\Core\FilterState\UrlCodec;
use MazewpMpf\Core\Placement\Context;
use MazewpMpf\Infrastructure\Persistence\PresetRepository;
use MazewpMpf\Platforms\WooCommerce\Counts\PriceRange;
use MazewpMpf\Platforms\WooCommerce\WooCatalogue;

/**
 * @since 1.0.0
 */
class Engine
{
    private ?FilterState $global = null;

    public function __construct(
        private readonly FacetTypeRegistry $types,
        private readonly WooCatalogue $catalogue,
        private readonly PriceRange $prices,
        private readonly PresetRepository $presets,
    ) {
    }

    /**
     * The URL spec of a definition's facets, in panel order.
     *
     * @param array<string, mixed> $definition
     * @return list<array<string, mixed>>
     */
    public function spec(array $definition): array
    {
        $names = $this->catalogue->paramNames();
        $spec = [];
        foreach ((array) ($definition['facets'] ?? []) as $facet) {
            $type = $this->types->get((string) ($facet['type'] ?? ''));
            $entry = $type?->spec($facet, $names);
            if ($entry !== null) {
                $spec[] = $entry;
            }
        }

        return $spec;
    }

    /**
     * @param list<array<string, mixed>> $spec
     */
    public function codec(array $spec, ?Context $context = null): UrlCodec
    {
        $hasPrice = false;
        foreach ($spec as $entry) {
            $hasPrice = $hasPrice || $entry['kind'] === 'price';
        }

        return new UrlCodec($spec, $this->catalogue->orderbys(), $hasPrice && $context !== null ? $this->prices->bounds($context) : null, $this->catalogue);
    }

    /**
     * Read-only request input. Consumers validate it against their facet spec or routing rules before use.
     *
     * @return array<string, mixed>
     */
    public function query(): array
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only catalogue filters (GET).
        return wp_unslash($_GET);
    }

    /**
     * Facets that a cached form without a preset ID may have submitted.
     *
     * @param array<string, mixed> $query
     * @return list<array<string, mixed>>
     */
    public function submittedSpec(array $query): array
    {
        $spec = [];
        foreach ($this->presets->enabled() as $preset) {
            foreach ($this->spec((array) $preset['definition']) as $entry) {
                $param = $entry['param'];
                $logic = $query[$entry['logic_param'] ?? ''] ?? null;
                if ($logic === 'and' || $logic === 'or') {
                    $entry['logic'] = $logic;
                }
                $spec[$param] ??= $entry;
            }
        }

        return array_values($spec);
    }

    /**
     * The state the main query is narrowed by: our own parameters (search, on sale) and those of every enabled
     * preset's facets, so an extension narrower sees its parameters wherever they appear.
     */
    public function globalState(Context $context): FilterState
    {
        if ($this->global !== null) {
            return $this->global;
        }
        $spec = [
            ['facet' => '_search', 'kind' => 'search', 'param' => UrlCodec::SEARCH_PARAM],
            ['facet' => '_sale', 'kind' => 'toggle', 'param' => UrlCodec::SALE_PARAM],
        ];
        $seen = [UrlCodec::SEARCH_PARAM => true, UrlCodec::SALE_PARAM => true];
        $query = $this->query();
        foreach ($this->presets->enabled() as $preset) {
            foreach ($this->spec((array) $preset['definition']) as $entry) {
                if (!isset($seen[$entry['param']]) && $entry['kind'] !== 'price' && array_key_exists($entry['param'], $query)) {
                    $seen[$entry['param']] = true;
                    $spec[] = $entry;
                }
            }
        }

        return $this->global = (new UrlCodec($spec, [], null, $this->catalogue))->parse($query);
    }
}
