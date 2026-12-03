<?php
/**
 * Average rating: 1 to 5 stars.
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
final class RatingFacet extends AbstractFacetType
{
    public const VALUES = ['5', '4', '3', '2', '1'];

    public function name(): string
    {
        return 'rating';
    }

    public function unique(): bool
    {
        return true;
    }

    public function controls(): array
    {
        return ['stars', 'checkbox'];
    }

    public function spec(array $facet, ParamNames $names): array
    {
        return ['facet' => (string) $facet['id'], 'kind' => 'values', 'param' => 'rating_filter', 'values' => self::VALUES];
    }
}
