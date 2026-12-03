<?php
/**
 * A product taxonomy other than attributes: categories, tags, brands, or any public product taxonomy.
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
final class TaxonomyFacet extends AbstractFacetType
{
    public function name(): string
    {
        return 'taxonomy';
    }

    public function needsSource(): bool
    {
        return true;
    }

    public function controls(): array
    {
        return ['checkbox', 'checkbox_tree', 'radio', 'dropdown', 'label'];
    }

    public function spec(array $facet, ParamNames $names): array
    {
        $source = (string) $facet['source'];

        return ['facet' => (string) $facet['id'], 'kind' => 'terms', 'param' => $names->taxonomy($source), 'taxonomy' => $source];
    }
}
