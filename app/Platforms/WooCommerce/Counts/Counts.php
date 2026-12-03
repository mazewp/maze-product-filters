<?php
/**
 * Counts for a panel (RM 10.4, RD-7): whether to count at all (mode and threshold), which engine counts, and a cache
 * keyed by state, page, currency precision, tax display, catalogue version and viewer class.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Platforms\WooCommerce\Counts;

defined('ABSPATH') || exit;

use MazewpMpf\Core\Counts\Plan;
use MazewpMpf\Core\FilterState\FilterState;
use MazewpMpf\Core\Placement\Context;
use MazewpMpf\Core\Registries\CounterRegistry;
use MazewpMpf\Platforms\WooCommerce\WooCatalogue;
use MazewpMpf\Support\Settings;

/**
 * @since 1.0.0
 */
class Counts
{
    /** @var array<string, array<string, array<string, int>>> */
    private array $memo = [];

    public function __construct(
        private readonly CounterRegistry $counters,
        private readonly Settings $settings,
        private readonly WooCatalogue $catalogue,
    ) {
    }

    /**
     * Whether counts show, and why not (for Health).
     *
     * @return array{on: bool, reason: string, engine: ?string}
     */
    public function status(string $presetSetting = 'inherit'): array
    {
        $counter = $this->counters->active();
        $mode = $presetSetting === 'inherit' ? (string) $this->settings->get('counts_mode') : $presetSetting;
        if ($counter === null) {
            return ['on' => false, 'reason' => 'no_engine', 'engine' => null];
        }
        if ($mode === 'off') {
            return ['on' => false, 'reason' => 'off', 'engine' => $counter->name()];
        }
        // A faster engine than the Store API answers at any size (PP2-06).
        if ($mode === 'auto' && $counter->name() === 'store_api' && $this->catalogue->productCount() > (int) $this->settings->get('counts_threshold')) {
            return ['on' => false, 'reason' => 'threshold', 'engine' => $counter->name()];
        }

        return ['on' => true, 'reason' => $mode, 'engine' => $counter->name()];
    }

    /**
     * Counts by facet ID and value, or null when counts are off.
     *
     * @param list<array<string, mixed>> $spec
     * @return array<string, array<string, int>>|null
     */
    public function forPanel(array $spec, FilterState $state, Context $context, string $presetSetting = 'inherit'): ?array
    {
        $status = $this->status($presetSetting);
        $counter = $this->counters->active();
        if (!$status['on'] || $counter === null) {
            return null;
        }
        if ($context->type === Context::SEARCH && !$this->settings->get('route_product_search')) {
            // WordPress's own word search and the count engine's search differ; counts are exact or absent (law 4).
            return null;
        }
        $key = 'counts:' . sha1((string) wp_json_encode([
            $state->key(),
            $context->key(),
            $spec,
            $this->settings->catalogueVersion(),
            get_woocommerce_currency(),
            wc_get_price_decimals(),
            get_option('woocommerce_tax_display_shop'),
            self::viewerClass(),
            $counter->name(),
        ]));
        if (isset($this->memo[$key])) {
            return $this->memo[$key];
        }
        // The page as it first loads (no filters) is kept between requests even without a persistent object cache.
        $bounded = !$state->isFiltered() && $state->keep === [] && $state->preset === null && $context->type !== Context::SEARCH;
        $cached = CountsCache::get($key, $bounded);
        if (is_array($cached)) {
            return $this->memo[$key] = $cached;
        }
        $result = [];
        try {
            foreach ($counter->count(Plan::build($spec, $state, $context)) as $part) {
                foreach ($part as $facet => $values) {
                    $result[$facet] = ($result[$facet] ?? []) + $values;
                }
            }
        } catch (\Throwable $e) {
            // Counts are optional: results never depend on them (P8-19).
            return null;
        }
        CountsCache::set($key, $result, $bounded ? HOUR_IN_SECONDS : 10 * MINUTE_IN_SECONDS, $bounded);

        return $this->memo[$key] = $result;
    }

    /** Guests, customers and people who can see private products see different catalogues. */
    public static function viewerClass(): string
    {
        if (!is_user_logged_in()) {
            return 'guest';
        }

        return current_user_can('read_private_products') ? 'editor' : 'customer';
    }
}
