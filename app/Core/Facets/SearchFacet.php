<?php
/**
 * Search words (mpf_q): title, excerpt, content, SKU and GTIN (RM 9.4).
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
final class SearchFacet extends AbstractFacetType
{
    public function name(): string
    {
        return 'search';
    }

    public function unique(): bool
    {
        return true;
    }

    public function controls(): array
    {
        return ['search'];
    }

    public function settings(array $facet): array
    {
        return ['placeholder' => mb_substr(trim((string) ($facet['placeholder'] ?? '')), 0, 100)];
    }

    public function spec(array $facet, ParamNames $names): array
    {
        return ['facet' => (string) $facet['id'], 'kind' => 'search', 'param' => UrlCodec::SEARCH_PARAM];
    }
}
