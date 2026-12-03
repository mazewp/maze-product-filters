<?php
/**
 * The store's catalogue as the plugin reads it: facet sources, terms, price bounds and WooCommerce settings that
 * change filtering. WooCommerce's own options are read here only (docs/exceptions.md).
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Platforms\WooCommerce;

defined('ABSPATH') || exit;

use MazewpMpf\Core\Contracts\Catalogue;
use MazewpMpf\Core\Contracts\TermLookup;
use MazewpMpf\Core\FilterState\ParamNames;

/**
 * @since 1.0.0
 */
class WooCatalogue implements Catalogue, TermLookup
{
    /** @var array<string, array<string, bool>> */
    private array $known = [];

    private ?ParamNames $names = null;

    private static function termCount(string $taxonomy): int
    {
        $count = wp_count_terms(['taxonomy' => $taxonomy, 'hide_empty' => false]);

        return is_wp_error($count) ? 0 : (int) $count;
    }

    public function sources(): array
    {
        $out = [];
        foreach ($this->productTaxonomies() as $taxonomy) {
            $out[] = [
                'type' => 'taxonomy',
                'source' => $taxonomy->name,
                'label' => (string) $taxonomy->labels->singular_name,
                'terms' => self::termCount($taxonomy->name),
                'hierarchical' => (bool) $taxonomy->hierarchical,
            ];
        }
        foreach (wc_get_attribute_taxonomies() as $attribute) {
            $name = wc_attribute_taxonomy_name($attribute->attribute_name);
            if (!taxonomy_exists($name)) {
                continue;
            }
            $out[] = [
                'type' => 'attribute',
                'source' => $name,
                'label' => (string) $attribute->attribute_label,
                'terms' => self::termCount($name),
                'hierarchical' => false,
            ];
        }

        return $out;
    }

    public function sourceNames(): array
    {
        $out = ['taxonomy' => [], 'attribute' => []];
        foreach ($this->sources() as $source) {
            $out[$source['type']][] = $source['source'];
        }

        return $out;
    }

    /**
     * Public product taxonomies that are not attributes and not WooCommerce's internal ones.
     *
     * @return list<\WP_Taxonomy>
     */
    public function productTaxonomies(): array
    {
        $out = [];
        foreach (get_object_taxonomies('product', 'objects') as $taxonomy) {
            if (!$taxonomy->public || !$taxonomy->show_ui || taxonomy_is_product_attribute($taxonomy->name) || in_array($taxonomy->name, ['product_type', 'product_visibility', 'product_shipping_class'], true)) {
                continue;
            }
            $out[] = $taxonomy;
        }

        return $out;
    }

    public function productCount(): int
    {
        return (int) (wp_count_posts('product')->publish ?? 0);
    }

    public function searchTerms(string $taxonomy, string $search, int $limit, array $include = []): array
    {
        if (!taxonomy_exists($taxonomy) || !is_object_in_taxonomy('product', $taxonomy)) {
            return [];
        }
        $args = ['taxonomy' => $taxonomy, 'hide_empty' => false, 'number' => $limit, 'orderby' => 'name'];
        if ($search !== '') {
            $args['search'] = $search;
        }
        $terms = get_terms($args);
        $terms = is_array($terms) ? $terms : [];
        if ($include !== []) {
            $extra = get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false, 'include' => $include]);
            $terms = array_merge($terms, is_array($extra) ? $extra : []);
        }
        $out = [];
        foreach ($terms as $term) {
            $out[$term->term_id] = ['id' => (int) $term->term_id, 'name' => html_entity_decode($term->name, ENT_QUOTES, 'UTF-8'), 'slug' => (string) $term->slug, 'taxonomy' => $taxonomy, 'parent' => (int) $term->parent, 'count' => (int) $term->count];
        }

        return array_values($out);
    }

    public function existing(string $taxonomy, array $slugs): array
    {
        if ($slugs === [] || !taxonomy_exists($taxonomy)) {
            return [];
        }
        $missing = array_values(array_filter($slugs, fn (string $s): bool => !isset($this->known[$taxonomy][$s])));
        if ($missing !== []) {
            foreach ($missing as $slug) {
                $this->known[$taxonomy][$slug] = false;
            }
            $terms = get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false, 'slug' => $missing, 'fields' => 'slugs']);
            foreach (is_array($terms) ? $terms : [] as $slug) {
                $this->known[$taxonomy][(string) $slug] = true;
            }
        }

        return array_values(array_filter($slugs, fn (string $s): bool => $this->known[$taxonomy][$s] ?? false));
    }

    /**
     * WooCommerce's parameter names. When WooCommerce exposes its own map (its product filters `Params`, which a
     * later version may rename through `woocommerce_product_filter_params`), that map wins; otherwise the
     * documented defaults apply. Read only, inside a guard: it is internal to WooCommerce.
     */
    public function paramNames(): ParamNames
    {
        if ($this->names === null) {
            $overrides = [];
            try {
                $class = 'Automattic\\WooCommerce\\Internal\\ProductFilters\\Params';
                if (function_exists('wc_get_container') && class_exists($class)) {
                    $params = wc_get_container()->get($class);
                    foreach ((array) $params->get_param('taxonomy') as $taxonomy => $param) {
                        if (is_string($param) && preg_match('/^[a-z0-9_\-]{1,64}$/', $param)) {
                            $overrides[(string) $taxonomy] = $param;
                        }
                    }
                    foreach ((array) $params->get_param('attribute') as $name => $param) {
                        if (is_string($param) && preg_match('/^[a-z0-9_\-]{1,64}$/', $param)) {
                            $overrides[wc_attribute_taxonomy_name((string) $name)] = $param;
                        }
                    }
                }
            } catch (\Throwable $e) {
                $overrides = [];
            }
            $this->names = new ParamNames($overrides);
        }

        return $this->names;
    }

    /** Whether the shop hides out-of-stock products. */
    public function hidesOutOfStock(): bool
    {
        return 'yes' === get_option('woocommerce_hide_out_of_stock_items');
    }

    /** Whether WooCommerce filters attributes through its lookup table (variation-aware). */
    public function usesLookupTable(): bool
    {
        return 'yes' === get_option('woocommerce_attribute_lookup_enabled');
    }

    /**
     * The catalogue's sort orders, as `orderby` values.
     *
     * @return list<string>
     */
    public function orderbys(): array
    {
        $options = (array) apply_filters('woocommerce_catalog_orderby', ['menu_order' => '', 'popularity' => '', 'rating' => '', 'date' => '', 'price' => '', 'price-desc' => '']); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own filter.

        return array_map('strval', array_keys($options));
    }
}
