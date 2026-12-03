<?php
/**
 * Runs WooCommerce Store API requests in-process (no HTTP) and translates a filter state on a page into Store API
 * product query parameters, so counts use the same engine and visibility rules WooCommerce uses (RM 6.3, 10.4).
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Platforms\WooCommerce\Counts;

defined('ABSPATH') || exit;

use MazewpMpf\Core\FilterState\FilterState;
use MazewpMpf\Core\Placement\Context;
use MazewpMpf\Core\Registries\QueryNarrowerRegistry;
use MazewpMpf\Core\FilterState\UrlCodec;
use MazewpMpf\Platforms\WooCommerce\Search\DataStoreSearch;
use MazewpMpf\Platforms\WooCommerce\WooCatalogue;
use MazewpMpf\Support\Settings;

/**
 * @since 1.0.0
 */
class StoreApi
{
    public const COLLECTION_DATA = '/wc/store/v1/products/collection-data';
    public const PRODUCTS = '/wc/store/v1/products';

    /** @var array<string, array{taxonomy: string, attribute: bool}>|null */
    private ?array $params = null;

    public function __construct(
        private readonly WooCatalogue $catalogue,
        private readonly QueryNarrowerRegistry $narrowers,
        private readonly DataStoreSearch $search,
        private readonly Settings $settings,
    )
    {
    }

    /**
     * @param array<string, mixed> $params
     * @return array{status: int, data: mixed, headers: array<string, mixed>}
     */
    public function get(string $route, array $params): array
    {
        $request = new \WP_REST_Request('GET', $route);
        foreach ($params as $key => $value) {
            $request->set_param($key, $value);
        }
        $response = rest_do_request($request);
        if ($response->is_error()) {
            return ['status' => $response->get_status() ?: 500, 'data' => null, 'headers' => []];
        }

        return ['status' => $response->get_status(), 'data' => $response->get_data(), 'headers' => $response->get_headers()];
    }

    /**
     * Store API parameters for the products a state shows on a page.
     *
     * @param list<array<string, mixed>> $spec The panel's URL spec, for each attribute's AND/OR.
     * @return array<string, mixed>
     */
    public function params(FilterState $state, Context $context, array $spec = []): array
    {
        $out = ['catalog_visibility' => $context->type === Context::SEARCH ? 'search' : 'catalog'];
        $contextKey = null;
        if ($context->termId > 0 && $context->taxonomy !== '' && $context->type !== Context::SEARCH) {
            // The archive's own term. The Store API reads categories, tags and brands only through their own keys.
            $contextKey = self::key($context->taxonomy);
            $out[$contextKey] = self::termValue($contextKey, [(string) $context->termId]);
        }
        $routed = null;
        if ($context->type === Context::SEARCH && isset($state->keep['s'])) {
            if ($this->settings->get('route_product_search')) {
                // The page's results came from the data store search (see MainQueryAdapter::routeSearch).
                $routed = $this->search->search(UrlCodec::normaliseSearch($state->keep['s']))['ids'];
            } else {
                $out['search'] = (string) $state->keep['s'];
            }
        }
        $map = $this->paramMap();
        $attributes = [];
        foreach ($state->values as $param => $values) {
            if ($param === 'filter_stock_status') {
                $out['stock_status'] = $values;
                continue;
            }
            if ($param === 'rating_filter') {
                $out['rating'] = array_map('intval', $values);
                continue;
            }
            $entry = $map[$param] ?? null;
            if ($entry === null) {
                continue;
            }
            if ($entry['attribute']) {
                $attributes[] = ['attribute' => $entry['taxonomy'], 'slug' => $values, 'operator' => self::logic($spec, $param) === 'and' ? 'and' : 'in'];
                continue;
            }
            // In the archive's own taxonomy the panel only offers terms inside the archive's term (P4-05), so the
            // selection alone describes the products; it replaces the archive term.
            $key = self::key($entry['taxonomy']);
            $out[$key] = self::termValue($key, $values);
        }
        if ($attributes !== []) {
            $out['attributes'] = $attributes;
            $out['attribute_relation'] = 'and';
        }
        if ($state->minPrice !== null || $state->maxPrice !== null) {
            // The Store API treats a zero maximum as unset.
            if ($state->maxPrice === 0.0) {
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Counts catches this and omits the numbers.
                throw new \RuntimeException('The Store API cannot apply a zero maximum price.');
            }
            $factor = 10 ** wc_get_price_decimals();
            if ($state->minPrice !== null) {
                $out['min_price'] = self::priceInMinorUnits($state->minPrice, $factor);
            }
            if ($state->maxPrice !== null) {
                $out['max_price'] = self::priceInMinorUnits($state->maxPrice, $factor);
            }
        }
        $ids = $this->narrowers->narrow($state, $routed);
        if ($ids !== null) {
            $out['include'] = $ids === [] ? [0] : $ids;
        }

        return $out;
    }

    private static function priceInMinorUnits(float $price, int|float $factor): string
    {
        $units = round($price * $factor);
        if (!is_finite($units) || $units / $factor !== $price) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Counts catches this and omits the numbers.
            throw new \RuntimeException('The Store API cannot represent this price exactly in minor units.');
        }

        return number_format($units, 0, '.', '');
    }

    /**
     * Categories, tags and brands are declared as comma-separated strings in the Store API schema; the generic
     * taxonomy keys are read as lists.
     *
     * @param list<string> $values
     * @return string|list<string>
     */
    private static function termValue(string $key, array $values): string|array
    {
        return str_starts_with($key, '_unstable_tax_') ? $values : implode(',', $values);
    }

    /** The Store API parameter for a product taxonomy. */
    public static function key(string $taxonomy): string
    {
        return match ($taxonomy) {
            'product_cat' => 'category',
            'product_tag' => 'tag',
            'product_brand' => 'brand',
            default => '_unstable_tax_' . $taxonomy,
        };
    }

    /**
     * @param list<array<string, mixed>> $spec
     */
    private static function logic(array $spec, string $param): string
    {
        foreach ($spec as $entry) {
            if (($entry['param'] ?? '') === $param) {
                return (string) ($entry['logic'] ?? 'or');
            }
        }

        return 'or';
    }

    /**
     * URL parameter => taxonomy, for every product taxonomy and attribute.
     *
     * @return array<string, array{taxonomy: string, attribute: bool}>
     */
    public function paramMap(): array
    {
        if ($this->params === null) {
            $names = $this->catalogue->paramNames();
            $this->params = [];
            foreach ($this->catalogue->sources() as $source) {
                $attribute = $source['type'] === 'attribute';
                $param = $attribute ? $names->attribute($source['source']) : $names->taxonomy($source['source']);
                $this->params[$param] = ['taxonomy' => $source['source'], 'attribute' => $attribute];
            }
        }

        return $this->params;
    }
}
