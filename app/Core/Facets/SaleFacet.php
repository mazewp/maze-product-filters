<?php
/**
 * Products on sale (mpf_sale=1).
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Core\Facets;

defined('ABSPATH') || exit;

use MazewpMpf\Core\FilterState\ParamNames;
use MazewpMpf\Core\FilterState\UrlCodec;

/**
 * @since 1.0.0
 */
final class SaleFacet extends AbstractFacetType
{
    public function name(): string
    {
        return 'sale';
    }

    public function unique(): bool
    {
        return true;
    }

    public function controls(): array
    {
        return ['toggle'];
    }

    public function spec(array $facet, ParamNames $names): array
    {
        return ['facet' => (string) $facet['id'], 'kind' => 'toggle', 'param' => UrlCodec::SALE_PARAM];
    }
}
