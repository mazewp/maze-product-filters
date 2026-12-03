<?php
/**
 * Free's count engine: WooCommerce's Store API collection data, in-process (RM 10.4). Term counts come back by term
 * ID and are mapped to slugs; on-sale is one products request read from its total.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Platforms\WooCommerce\Counts;

defined('ABSPATH') || exit;

use MazewpMpf\Core\Contracts\Counter;
use MazewpMpf\Core\Counts\CountRequest;

/**
 * @since 1.0.0
 */
class StoreApiCounter implements Counter
{
    public function __construct(private readonly StoreApi $api)
    {
    }

    public function name(): string
    {
        return 'store_api';
    }

    public function available(): bool
    {
        return class_exists(\Automattic\WooCommerce\StoreApi\StoreApi::class);
    }

    public function count(array $requests): array
    {
        $out = [];
        foreach ($requests as $key => $request) {
            $out[$key] = $this->one($request);
        }

        return $out;
    }

    /**
     * Values are slugs; PHP keys a numeric slug as an integer.
     *
     * @return array<string, array<array-key, int>>
     */
    private function one(CountRequest $request): array
    {
        $base = $this->api->params($request->state, $request->context, $request->spec);
        $params = $base;
        $byTaxonomy = [];
        $result = [];
        foreach ($request->entries as $entry) {
            $param = (string) $entry['param'];
            if ($entry['kind'] === 'toggle') {
                if ($param === 'mpf_sale') {
                    $result[(string) $entry['facet']] = ['1' => $this->saleCount($request)];
                }
                continue;
            }
            if ($param === 'filter_stock_status') {
                $params['calculate_stock_status_counts'] = true;
            } elseif ($param === 'rating_filter') {
                $params['calculate_rating_counts'] = true;
            } elseif (isset($entry['taxonomy'])) {
                $taxonomy = (string) $entry['taxonomy'];
                $byTaxonomy[$taxonomy] = (string) $entry['facet'];
                if (taxonomy_is_product_attribute($taxonomy)) {
                    $params['calculate_attribute_counts'][] = ['taxonomy' => $taxonomy, 'query_type' => ($entry['logic'] ?? 'or') === 'and' ? 'and' : 'or'];
                } else {
                    $params['calculate_taxonomy_counts'][] = $taxonomy;
                }
            }
        }
        if ($params === $base) {
            return $result;
        }
        $response = $this->api->get(StoreApi::COLLECTION_DATA, $params);
        if ($response['status'] !== 200 || !is_array($response['data'])) {
            // No numbers rather than wrong ones: a failed call must never read as "no products" (RM 9 law 4).
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- codes and data, never printed; words are added at the edge.
            throw new \RuntimeException('Store API collection data failed: HTTP ' . $response['status']);
        }
        $data = $response['data'];
        $termCounts = [];
        foreach (array_merge((array) ($data['attribute_counts'] ?? []), (array) ($data['taxonomy_counts'] ?? [])) as $row) {
            $row = (array) $row;
            $termCounts[(int) ($row['term'] ?? 0)] = (int) ($row['count'] ?? 0);
        }
        if ($termCounts !== []) {
            $terms = get_terms(['include' => array_keys($termCounts), 'hide_empty' => false, 'taxonomy' => array_keys($byTaxonomy)]);
            foreach (is_array($terms) ? $terms : [] as $term) {
                $facet = $byTaxonomy[$term->taxonomy] ?? null;
                if ($facet !== null) {
                    $result[$facet][(string) $term->slug] = $termCounts[(int) $term->term_id] ?? 0;
                }
            }
            foreach ($byTaxonomy as $facet) {
                $result[$facet] ??= [];
            }
        }
        foreach ($request->entries as $entry) {
            if ($entry['param'] === 'filter_stock_status') {
                $result[(string) $entry['facet']] = [];
                foreach ((array) ($data['stock_status_counts'] ?? []) as $row) {
                    $row = (array) $row;
                    $result[(string) $entry['facet']][(string) $row['status']] = (int) $row['count'];
                }
            }
            if ($entry['param'] === 'rating_filter') {
                $result[(string) $entry['facet']] = [];
                foreach ((array) ($data['rating_counts'] ?? []) as $row) {
                    $row = (array) $row;
                    $result[(string) $entry['facet']][(string) $row['rating']] = (int) $row['count'];
                }
            }
        }

        return $result;
    }

    private function saleCount(CountRequest $request): int
    {
        $params = $this->api->params($request->state->withSale(true), $request->context, $request->spec);
        $params['per_page'] = 1;
        $response = $this->api->get(StoreApi::PRODUCTS, $params);
        if ($response['status'] !== 200 || !isset($response['headers']['X-WP-Total'])) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- codes and data, never printed; words are added at the edge.
            throw new \RuntimeException('Store API products failed: HTTP ' . $response['status']);
        }

        return (int) $response['headers']['X-WP-Total'];
    }
}
