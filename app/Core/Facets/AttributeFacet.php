<?php
/**
 * A global product attribute (pa_*), with OR or AND between its values (RD-9).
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
final class AttributeFacet extends AbstractFacetType
{
    public function name(): string
    {
        return 'attribute';
    }

    public function needsSource(): bool
    {
        return true;
    }

    public function controls(): array
    {
        return ['checkbox', 'label', 'swatch', 'dropdown', 'radio'];
    }

    public function settings(array $facet): array
    {
        return ['logic' => ($facet['logic'] ?? 'or') === 'and' ? 'and' : 'or'];
    }

    public function spec(array $facet, ParamNames $names): array
    {
        $source = (string) $facet['source'];

        return [
            'facet' => (string) $facet['id'],
            'kind' => 'terms',
            'param' => $names->attribute($source),
            'taxonomy' => $source,
            'logic' => ($facet['logic'] ?? 'or') === 'and' ? 'and' : 'or',
            'logic_param' => $names->queryType($source),
        ];
    }
}
