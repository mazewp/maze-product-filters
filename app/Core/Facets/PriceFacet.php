<?php
/**
 * The active price, as one range (min_price, max_price).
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
final class PriceFacet extends AbstractFacetType
{
    public function name(): string
    {
        return 'price';
    }

    public function unique(): bool
    {
        return true;
    }

    public function controls(): array
    {
        return ['slider'];
    }

    public function settings(array $facet): array
    {
        $step = is_numeric($facet['step'] ?? null) ? (float) $facet['step'] : 1.0;

        return ['step' => max(0.01, min(10000.0, $step))];
    }

    public function spec(array $facet, ParamNames $names): array
    {
        return ['facet' => (string) $facet['id'], 'kind' => 'price', 'param' => 'min_price'];
    }
}
