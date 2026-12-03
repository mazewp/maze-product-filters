<?php
/**
 * The facet types a preset may use. Extensions add theirs on mazewp_mpf_register_facet_types.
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
final class FacetTypeRegistry
{
    /** @var array<string, FacetType> */
    private array $types = [];

    public static function withDefaults(): self
    {
        $registry = new self();
        foreach ([new TaxonomyFacet(), new AttributeFacet(), new PriceFacet(), new StockFacet(), new RatingFacet(), new SaleFacet(), new SearchFacet()] as $type) {
            $registry->register($type);
        }

        return $registry;
    }

    public function register(FacetType $type): void
    {
        $this->types[$type->name()] = $type;
    }

    public function get(string $name): ?FacetType
    {
        return $this->types[$name] ?? null;
    }

    /** @return array<string, FacetType> */
    public function all(): array
    {
        return $this->types;
    }
}
