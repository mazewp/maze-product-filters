<?php
/**
 * Search words through WooCommerce's product data store (RM 9.4): title, excerpt, content, SKU and GTIN, variations
 * mapped to their parent. At most 1,000 IDs narrow the query; more matches set the "many matches" flag.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Platforms\WooCommerce\Search;

defined('ABSPATH') || exit;

use MazewpMpf\Core\Contracts\QueryNarrower;
use MazewpMpf\Core\FilterState\FilterState;

/**
 * @since 1.0.0
 */
class DataStoreSearch implements QueryNarrower
{
    public const MAX_IDS = 1000;

    /** @var array<string, array{ids: list<int>, truncated: bool}> */
    private array $cache = [];

    public function name(): string
    {
        return 'search';
    }

    public function ids(FilterState $state): ?array
    {
        return $state->search === '' ? null : $this->search($state->search)['ids'];
    }

    public function truncated(string $search): bool
    {
        return $search !== '' && $this->search($search)['truncated'];
    }

    /**
     * @return array{ids: list<int>, truncated: bool}
     */
    public function search(string $words): array
    {
        if (isset($this->cache[$words])) {
            return $this->cache[$words];
        }
        // Published products only: the main query applies the viewer's own status and visibility rules afterwards.
        $store = \WC_Data_Store::load('product');
        // The data store forwards the call to the product store (WC_Product_Data_Store_CPT::search_products).
        $found = (array) $store->search_products($words, '', true, false, null, null, null);
        // The data store returns each match and, for a variation, its parent: the main query keeps only products.
        $ids = array_values(array_unique(array_filter(array_map('intval', $found), static fn (int $id): bool => $id > 0)));
        $truncated = count($ids) > self::MAX_IDS;

        return $this->cache[$words] = ['ids' => array_slice($ids, 0, self::MAX_IDS), 'truncated' => $truncated];
    }
}
