<?php
/**
 * Shared behaviour of facet types: no source, no extra settings, not unique.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Core\Facets;

defined('ABSPATH') || exit;

use MazewpMpf\Core\Contracts\FacetType;

/**
 * @since 1.0.0
 */
abstract class AbstractFacetType implements FacetType
{
    public function unique(): bool
    {
        return false;
    }

    public function needsSource(): bool
    {
        return false;
    }

    public function settings(array $facet): array
    {
        return [];
    }
}
