<?php
/**
 * A kind of facet (taxonomy, attribute, price, …): which controls it may use, which settings it keeps, and which URL
 * parameter carries its selection. Extensions add types through `mazewp_mpf_register_facet_types`.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Core\Contracts;

defined('ABSPATH') || exit;

use MazewpMpf\Core\FilterState\ParamNames;

/**
 * @since 1.0.0
 */
interface FacetType
{
    /** The type's key, stored in presets. */
    public function name(): string;

    /** Whether a preset may hold at most one facet of this type. */
    public function unique(): bool;

    /** Whether the facet names a source (a taxonomy). */
    public function needsSource(): bool;

    /**
     * Controls the facet may use, the first being the default.
     *
     * @return list<string>
     */
    public function controls(): array;

    /**
     * Type-specific settings, cleaned from merchant input. Unknown keys are dropped.
     *
     * @param array<string, mixed> $facet
     * @return array<string, mixed>
     */
    public function settings(array $facet): array;

    /**
     * The facet's entry in the URL spec (see `FilterState\Spec`), or null when it has no URL parameter.
     *
     * @param array<string, mixed> $facet
     * @return array<string, mixed>|null
     */
    public function spec(array $facet, ParamNames $names): ?array;
}
