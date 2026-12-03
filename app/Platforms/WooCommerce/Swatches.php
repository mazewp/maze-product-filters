<?php
/**
 * Colour and label swatches on global attribute terms (RD-11), stored in term meta `mazewp_mpf_swatch`: a colour,
 * an optional second colour and an optional short label. Never written to products.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Platforms\WooCommerce;

defined('ABSPATH') || exit;

use MazewpMpf\Core\Model\CoreException;
use MazewpMpf\Support\Settings;

/**
 * @since 1.0.0
 */
class Swatches
{
    public const META = 'mazewp_mpf_swatch';
    public const MAX_TERMS = 500;

    public function __construct(private readonly Settings $settings)
    {
    }

    /**
     * @return array{color: string, color2: string, label: string}
     */
    public function forTerm(int $termId): array
    {
        $meta = get_term_meta($termId, self::META, true);
        $meta = is_array($meta) ? $meta : [];

        return [
            'color' => self::hex($meta['color'] ?? '') ?? '',
            'color2' => self::hex($meta['color2'] ?? '') ?? '',
            'label' => mb_substr((string) ($meta['label'] ?? ''), 0, 20),
        ];
    }

    /**
     * Every term of an attribute with its swatch.
     *
     * @return list<array{id: int, name: string, slug: string, color: string, color2: string, label: string}>
     */
    public function forAttribute(string $taxonomy): array
    {
        $this->mustBeAttribute($taxonomy);
        $terms = get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false, 'number' => self::MAX_TERMS]);
        $out = [];
        foreach (is_array($terms) ? $terms : [] as $term) {
            $out[] = ['id' => (int) $term->term_id, 'name' => html_entity_decode((string) $term->name, ENT_QUOTES, 'UTF-8'), 'slug' => (string) $term->slug] + $this->forTerm((int) $term->term_id);
        }

        return $out;
    }

    /**
     * Saves swatches for terms of one attribute. Every colour is checked first; nothing is written if one is wrong.
     *
     * @param list<array<string, mixed>> $items `id`, `color`, `color2`, `label`
     */
    public function save(string $taxonomy, array $items): void
    {
        $this->mustBeAttribute($taxonomy);
        $errors = [];
        $clean = [];
        foreach (array_slice($items, 0, self::MAX_TERMS) as $i => $item) {
            $id = (int) ($item['id'] ?? 0);
            $term = $id > 0 ? get_term($id, $taxonomy) : null;
            if (!$term instanceof \WP_Term) {
                continue;
            }
            $swatch = ['color' => '', 'color2' => '', 'label' => mb_substr(sanitize_text_field((string) ($item['label'] ?? '')), 0, 20)];
            foreach (['color', 'color2'] as $key) {
                $raw = trim((string) ($item[$key] ?? ''));
                if ($raw === '') {
                    continue;
                }
                $hex = self::hex($raw);
                if ($hex === null) {
                    $errors[] = ['code' => 'invalid_color', 'path' => "items.{$i}.{$key}", 'params' => []];
                    continue;
                }
                $swatch[$key] = $hex;
            }
            $clean[$id] = $swatch;
        }
        if ($errors !== []) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- codes and data, never printed; words are added at the edge.
            throw new CoreException('invalid_color', [], $errors);
        }
        foreach ($clean as $id => $swatch) {
            if ($swatch['color'] === '' && $swatch['color2'] === '' && $swatch['label'] === '') {
                delete_term_meta($id, self::META);
            } else {
                update_term_meta($id, self::META, $swatch);
            }
        }
        $this->settings->bumpPanelVersion();
    }

    /** `#c00` or `#cc0000` (any case) → `#cc0000`; anything else → null. */
    public static function hex(mixed $value): ?string
    {
        if (!is_string($value) || !preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', trim($value), $m)) {
            return null;
        }
        $hex = strtolower($m[1]);
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        return '#' . $hex;
    }

    private function mustBeAttribute(string $taxonomy): void
    {
        if (!taxonomy_is_product_attribute($taxonomy) || !taxonomy_exists($taxonomy)) {
            throw new CoreException('unknown_attribute');
        }
    }
}
