<?php
/**
 * The lowest and highest price on a page before price filtering, for the slider's ends and to drop price bounds
 * that do not narrow. From the Store API, cached per catalogue version, page and currency.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Platforms\WooCommerce\Counts;

defined('ABSPATH') || exit;

use MazewpMpf\Core\FilterState\FilterState;
use MazewpMpf\Core\Placement\Context;
use MazewpMpf\Support\Settings;

/**
 * @since 1.0.0
 */
class PriceRange
{
    /** @var array<string, array{0: float, 1: float}|null> */
    private array $memo = [];

    public function __construct(private readonly StoreApi $api, private readonly Settings $settings)
    {
    }

    /**
     * @return array{0: float, 1: float}|null Null when the page has no priced products.
     */
    public function bounds(Context $context): ?array
    {
        // The viewer class matters: people who may see private products would otherwise widen everyone's bounds.
        $key = 'range:' . md5($context->key() . '|' . $this->settings->catalogueVersion() . '|' . get_woocommerce_currency() . '|' . get_option('woocommerce_tax_display_shop') . '|' . Counts::viewerClass());
        if (array_key_exists($key, $this->memo)) {
            return $this->memo[$key];
        }
        $cached = CountsCache::get($key, true);
        if (is_array($cached)) {
            return $this->memo[$key] = $cached['bounds'];
        }
        $params = $this->api->params(new FilterState(), $context);
        $params['calculate_price_range'] = true;
        $response = $this->api->get(StoreApi::COLLECTION_DATA, $params);
        $bounds = null;
        $data = is_array($response['data']) ? $response['data'] : [];
        $range = (array) ($data['price_range'] ?? []);
        if (isset($range['min_price'], $range['max_price'])) {
            $factor = 10 ** (int) ($range['currency_minor_unit'] ?? wc_get_price_decimals());
            $lo = floor(((int) $range['min_price']) / $factor);
            $hi = ceil(((int) $range['max_price']) / $factor);
            if ($hi > $lo) {
                $bounds = [(float) $lo, (float) $hi];
            }
        }
        CountsCache::set($key, ['bounds' => $bounds], HOUR_IN_SECONDS, true);

        return $this->memo[$key] = $bounds;
    }
}
