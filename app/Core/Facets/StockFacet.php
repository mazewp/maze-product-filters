<?php
/**
 * Stock status: in stock, on backorder and, when the shop shows them, out of stock.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Core\Facets;

defined('ABSPATH') || exit;

use MazewpMpf\Core\FilterState\ParamNames;

/**
 * @since 1.0.0
 */
final class StockFacet extends AbstractFacetType
{
    public const VALUES = ['instock', 'onbackorder', 'outofstock'];

    public function name(): string
    {
        return 'stock';
    }

    public function unique(): bool
    {
        return true;
    }

    public function controls(): array
    {
        return ['checkbox', 'radio', 'dropdown'];
    }

    public function settings(array $facet): array
    {
        $values = array_values(array_intersect(self::VALUES, array_map('strval', (array) ($facet['values'] ?? ['instock', 'onbackorder']))));

        return ['values' => $values === [] ? ['instock'] : $values];
    }

    public function spec(array $facet, ParamNames $names): array
    {
        return ['facet' => (string) $facet['id'], 'kind' => 'values', 'param' => 'filter_stock_status', 'values' => $this->settings($facet)['values']];
    }
}
