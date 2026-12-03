<?php
/**
 * Cleans and checks a preset definition, schema v1 (RM 13.4, RD-13). Returns the definition as stored, or throws one
 * CoreException listing every problem with its path, so the editor can show each next to its field.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Core\Presets;

defined('ABSPATH') || exit;

use MazewpMpf\Core\Facets\ControlRegistry;
use MazewpMpf\Core\Facets\FacetTypeRegistry;
use MazewpMpf\Core\Model\CoreException;

/**
 * @since 1.0.0
 */
final class DefinitionValidator
{
    public const SCHEMA = 1;
    public const MAX_FACETS = 30;
    public const MAX_SHOW_MORE = 200;

    private const COMMON = ['id', 'type', 'source', 'label', 'control', 'order', 'show_more_after', 'empty', 'collapsed'];
    private const TOP = ['v', 'facets', 'display', 'counts'];
    private const DISPLAY = ['layout' => ['vertical', 'horizontal'], 'apply' => ['instant', 'button'], 'mobile_apply' => ['button', 'instant']];

    /**
     * @param array<string, list<string>>|null $sources Facet type => sources that exist on this site; null skips the check.
     */
    public function __construct(
        private readonly FacetTypeRegistry $types,
        private readonly ControlRegistry $controls,
        private readonly ?array $sources = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public static function blank(): array
    {
        return ['v' => self::SCHEMA, 'facets' => [], 'display' => self::display([]), 'counts' => 'inherit'];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     * @throws CoreException
     */
    public function clean(array $input): array
    {
        $errors = [];
        foreach (array_keys($input) as $key) {
            if (!in_array($key, self::TOP, true)) {
                $errors[] = self::error('unknown_key', (string) $key, ['key' => (string) $key]);
            }
        }
        $facetsIn = $input['facets'] ?? [];
        if (!is_array($facetsIn) || !array_is_list($facetsIn)) {
            $errors[] = self::error('invalid_facets', 'facets');
            $facetsIn = [];
        }
        if (count($facetsIn) > self::MAX_FACETS) {
            $errors[] = self::error('too_many_facets', 'facets', ['max' => self::MAX_FACETS]);
        }

        $facets = [];
        $ids = [];
        $uniqueTypes = [];
        $sources = [];
        foreach (array_slice($facetsIn, 0, self::MAX_FACETS) as $i => $facet) {
            $path = 'facets.' . $i;
            if (!is_array($facet)) {
                $errors[] = self::error('invalid_facet', $path);
                continue;
            }
            $type = $this->types->get((string) ($facet['type'] ?? ''));
            if ($type === null) {
                $errors[] = self::error('unknown_facet_type', $path . '.type', ['type' => (string) ($facet['type'] ?? '')]);
                continue;
            }
            $allowedKeys = array_merge(self::COMMON, array_keys($type->settings($facet)));
            foreach (array_keys($facet) as $key) {
                if (!in_array($key, $allowedKeys, true)) {
                    $errors[] = self::error('unknown_key', $path . '.' . $key, ['key' => (string) $key]);
                }
            }

            $id = (string) ($facet['id'] ?? '');
            if ($id === '') {
                $id = self::newId($ids);
            } elseif (!preg_match('/^f_[a-z0-9]{1,16}$/', $id)) {
                $errors[] = self::error('invalid_facet_id', $path . '.id');
            } elseif (in_array($id, $ids, true)) {
                $errors[] = self::error('duplicate_facet_id', $path . '.id');
            }
            $ids[] = $id;

            if ($type->unique()) {
                if (isset($uniqueTypes[$type->name()])) {
                    $errors[] = self::error('duplicate_facet_type', $path . '.type', ['type' => $type->name()]);
                }
                $uniqueTypes[$type->name()] = true;
            }

            $clean = ['id' => $id, 'type' => $type->name()];
            if ($type->needsSource()) {
                $source = (string) ($facet['source'] ?? '');
                if (!preg_match('/^[a-z0-9_\-]{1,32}$/', $source)) {
                    $errors[] = self::error('source_required', $path . '.source');
                } elseif ($this->sources !== null && !in_array($source, $this->sources[$type->name()] ?? [], true)) {
                    $errors[] = self::error('unknown_source', $path . '.source', ['source' => $source]);
                } elseif (isset($sources[$source])) {
                    $errors[] = self::error('duplicate_source', $path . '.source', ['source' => $source]);
                }
                $sources[$source] = true;
                $clean['source'] = $source;
            }

            $label = trim((string) ($facet['label'] ?? ''));
            if ($label === '') {
                $errors[] = self::error('label_required', $path . '.label');
            }
            $clean['label'] = mb_substr($label, 0, 100);

            $allowed = $this->controls->forType($type->name(), $type->controls());
            $control = (string) ($facet['control'] ?? ($allowed[0] ?? ''));
            if (!in_array($control, $allowed, true)) {
                $errors[] = self::error('invalid_control', $path . '.control', ['control' => $control]);
            }
            $clean['control'] = $control;
            $clean['order'] = in_array($facet['order'] ?? null, ['term_order', 'name', 'count'], true) ? $facet['order'] : 'term_order';
            $clean['show_more_after'] = max(0, min(self::MAX_SHOW_MORE, (int) ($facet['show_more_after'] ?? 10)));
            $clean['empty'] = in_array($facet['empty'] ?? null, ['hide', 'disable', 'show'], true) ? $facet['empty'] : 'hide';
            $clean['collapsed'] = (bool) ($facet['collapsed'] ?? false);
            $facets[] = $clean + $type->settings($facet);
        }

        $display = $input['display'] ?? [];
        if (!is_array($display)) {
            $errors[] = self::error('invalid_display', 'display');
            $display = [];
        }
        foreach (array_keys($display) as $key) {
            if (!in_array($key, ['layout', 'apply', 'mobile_apply', 'chips', 'count', 'drawer_breakpoint'], true)) {
                $errors[] = self::error('unknown_key', 'display.' . $key, ['key' => (string) $key]);
            }
        }
        $counts = (string) ($input['counts'] ?? 'inherit');
        if (!in_array($counts, ['inherit', 'on', 'off'], true)) {
            $errors[] = self::error('invalid_counts', 'counts');
        }

        if ($errors !== []) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- codes and data, never printed; words are added at the edge.
            throw new CoreException('invalid_definition', ['count' => count($errors)], $errors);
        }

        return ['v' => self::SCHEMA, 'facets' => $facets, 'display' => self::display($display), 'counts' => $counts];
    }

    /**
     * @param array<string, mixed> $display
     * @return array<string, mixed>
     */
    private static function display(array $display): array
    {
        $out = [];
        foreach (self::DISPLAY as $key => $choices) {
            $out[$key] = in_array($display[$key] ?? null, $choices, true) ? $display[$key] : $choices[0];
        }
        $out['chips'] = (bool) ($display['chips'] ?? true);
        $out['count'] = (bool) ($display['count'] ?? true);
        $out['drawer_breakpoint'] = max(0, min(2000, (int) ($display['drawer_breakpoint'] ?? 768)));

        return $out;
    }

    /**
     * @param list<string> $taken
     */
    public static function newId(array $taken): string
    {
        do {
            $id = 'f_' . bin2hex(random_bytes(3));
        } while (in_array($id, $taken, true));

        return $id;
    }

    /**
     * @param array<string, scalar> $params
     * @return array{code: string, path: string, params: array<string, scalar>}
     */
    private static function error(string $code, string $path, array $params = []): array
    {
        return ['code' => $code, 'path' => $path, 'params' => $params];
    }
}
