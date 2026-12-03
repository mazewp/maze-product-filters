<?php
/**
 * Controls: how a facet looks on the storefront. Each knows whether it takes one value or several. Extensions add controls and allow them for facet types.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Core\Facets;

defined('ABSPATH') || exit;

/**
 * @since 1.0.0
 */
final class ControlRegistry
{
    /** @var array<string, array{multiple: bool}> */
    private array $controls = [];

    /** @var array<string, list<string>> Facet type => extra controls allowed by extensions. */
    private array $allowed = [];

    public static function withDefaults(): self
    {
        $registry = new self();
        foreach (['checkbox' => true, 'checkbox_tree' => true, 'label' => true, 'swatch' => true, 'stars' => true, 'radio' => false, 'dropdown' => false, 'slider' => false, 'toggle' => false, 'search' => false] as $name => $multiple) {
            $registry->register($name, $multiple);
        }

        return $registry;
    }

    public function register(string $name, bool $multiple): void
    {
        $this->controls[$name] = ['multiple' => $multiple];
    }

    /** Lets facets of `$facetType` use `$control`. */
    public function allow(string $facetType, string $control): void
    {
        $this->allowed[$facetType][] = $control;
    }

    public function has(string $name): bool
    {
        return isset($this->controls[$name]);
    }

    public function multiple(string $name): bool
    {
        return $this->controls[$name]['multiple'] ?? true;
    }

    /**
     * @param list<string> $base The type's own controls.
     * @return list<string>
     */
    public function forType(string $facetType, array $base): array
    {
        return array_values(array_filter(array_unique(array_merge($base, $this->allowed[$facetType] ?? [])), fn (string $c): bool => $this->has($c)));
    }

    /** @return array<string, array{multiple: bool}> */
    public function all(): array
    {
        return $this->controls;
    }
}
