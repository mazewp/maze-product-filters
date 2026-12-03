<?php
/**
 * Narrows WooCommerce's main product query (RD-4): our parameters are registered as query vars, and on
 * `woocommerce_product_query` every registered narrower's IDs become `post__in`, intersected with anything already
 * there. WooCommerce applies everything else (taxonomies, attributes, price, stock, rating, visibility). Crafted
 * URLs never widen results: we only ever narrow (P3-23).
 *
 * The opt-in product search routing (P3-13) answers the theme's product search with the same search.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Platforms\WooCommerce\Query;

defined('ABSPATH') || exit;

use MazewpMpf\Application\PreviewTokens;
use MazewpMpf\Core\FilterState\UrlCodec;
use MazewpMpf\Core\Registries\QueryNarrowerRegistry;
use MazewpMpf\Platforms\WooCommerce\Search\DataStoreSearch;
use MazewpMpf\Platforms\WooCommerce\Storefront\ContextDetector;
use MazewpMpf\Platforms\WooCommerce\Storefront\Engine;
use MazewpMpf\Support\Settings;

/**
 * @since 1.0.0
 */
class MainQueryAdapter
{
    private ?\WP_Query $routed = null;

    public function __construct(
        private readonly Engine $engine,
        private readonly ContextDetector $contexts,
        private readonly QueryNarrowerRegistry $narrowers,
        private readonly DataStoreSearch $search,
        private readonly Settings $settings,
    ) {
    }

    public function register(): void
    {
        add_filter('query_vars', [$this, 'queryVars']);
        add_action('woocommerce_product_query', [$this, 'narrow'], 20, 1);
        if ($this->settings->get('route_product_search')) {
            add_action('pre_get_posts', [$this, 'routeSearch'], 20, 1);
            add_filter('posts_search', [$this, 'dropWordSearch'], 20, 2);
        }
    }

    /**
     * @param list<string> $vars
     * @return list<string>
     */
    public function queryVars(array $vars): array
    {
        return array_merge($vars, [UrlCodec::SEARCH_PARAM, UrlCodec::SALE_PARAM, UrlCodec::PRESET_PARAM, PreviewTokens::PARAM]);
    }

    public function narrow(mixed $query): void
    {
        if (!$query instanceof \WP_Query || !$query->is_main_query()) {
            return;
        }
        $state = $this->engine->globalState($this->contexts->filter($this->contexts->fromQuery($query), $query));
        $existing = array_values(array_filter(array_map('intval', (array) $query->get('post__in'))));
        $ids = $this->narrowers->narrow($state, $existing === [] ? null : $existing);
        if ($ids === null) {
            return;
        }
        // An empty intersection must give no products, never all of them (P3-12).
        $query->set('post__in', $ids === [] ? [0] : $ids);
    }

    /**
     * The theme's product search, answered by the data store search so SKUs and GTINs match too.
     */
    public function routeSearch(mixed $query): void
    {
        if (!$query instanceof \WP_Query || !$query->is_main_query() || is_admin() || !$query->is_search() || (array) $query->get('post_type') !== ['product']) {
            return;
        }
        $words = UrlCodec::normaliseSearch((string) $query->get('s'));
        if ($words === '') {
            return;
        }
        $ids = $this->search->search($words)['ids'];
        $existing = array_values(array_filter(array_map('intval', (array) $query->get('post__in'))));
        $ids = $existing === [] ? $ids : array_values(array_intersect($existing, $ids));
        $query->set('post__in', $ids === [] ? [0] : $ids);
        $this->routed = $query;
    }

    /**
     * WordPress's own word search would drop SKU-only matches: the routed query searches through IDs only.
     */
    public function dropWordSearch(mixed $search, mixed $query): mixed
    {
        return $this->routed !== null && $query === $this->routed ? '' : $search;
    }
}
