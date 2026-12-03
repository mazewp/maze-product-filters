<?php
/**
 * The kind of catalogue page a query shows (RD-6): shop, product category, tag, brand or attribute archive, product
 * search results, or something else (where no panel shows).
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Platforms\WooCommerce\Storefront;

defined('ABSPATH') || exit;

use MazewpMpf\Core\Placement\Context;

/**
 * @since 1.0.0
 */
class ContextDetector
{
    private ?Context $current = null;

    /** The main query's context, once it has been parsed. */
    public function current(): Context
    {
        global $wp_query;
        if ($this->current !== null) {
            return $this->current;
        }
        if (!$wp_query instanceof \WP_Query || !did_action('parse_query')) {
            return new Context(Context::OTHER);
        }
        $context = $this->filter($this->fromQuery($wp_query), $wp_query);
        if (did_action('wp')) {
            $this->current = $context;
        }

        return $context;
    }

    public function filter(Context $context, \WP_Query $query): Context
    {
        /**
         * The catalogue context of a page, before presets are matched to it.
         *
         * @since 1.0.0
         *
         * @param Context   $context The detected context.
         * @param \WP_Query $query   The main query.
         */
        $filtered = apply_filters('mazewp_mpf_context', $context, $query);

        return $filtered instanceof Context ? $filtered : $context;
    }

    public function fromQuery(\WP_Query $query): Context
    {
        if ($query->is_search()) {
            $types = (array) $query->get('post_type');

            return $types === ['product'] ? new Context(Context::SEARCH) : new Context(Context::OTHER);
        }
        if ($query->is_tax()) {
            $term = $query->get_queried_object();
            if (!$term instanceof \WP_Term) {
                return new Context(Context::OTHER);
            }
            $type = match (true) {
                $term->taxonomy === 'product_cat' => Context::CATEGORY,
                $term->taxonomy === 'product_tag' => Context::TAG,
                $term->taxonomy === 'product_brand' => Context::BRAND,
                taxonomy_is_product_attribute($term->taxonomy) => Context::ATTRIBUTE,
                default => Context::OTHER,
            };
            if ($type === Context::OTHER) {
                return new Context(Context::OTHER);
            }
            $ancestors = is_taxonomy_hierarchical($term->taxonomy) ? array_values(array_map('intval', get_ancestors((int) $term->term_id, $term->taxonomy, 'taxonomy'))) : [];

            return new Context($type, (int) $term->term_id, $term->taxonomy, $ancestors);
        }
        $shop = (int) wc_get_page_id('shop');
        if ($query->is_post_type_archive('product') || ($shop > 0 && $query->is_page() && (int) $query->get_queried_object_id() === $shop)) {
            return new Context(Context::SHOP);
        }

        return new Context(Context::OTHER);
    }

    /** Forget the cached context (tests, previews). */
    public function reset(): void
    {
        $this->current = null;
    }
}
