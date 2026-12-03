<?php
/**
 * On sale (`mpf_sale=1`): WooCommerce's own list of products on sale.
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
class SaleNarrower implements QueryNarrower
{
    public function name(): string
    {
        return 'sale';
    }

    public function ids(FilterState $state): ?array
    {
        return $state->sale ? array_values(array_map('intval', wc_get_product_ids_on_sale())) : null;
    }
}
