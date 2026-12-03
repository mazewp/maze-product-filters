<?php
/**
 * Raises the catalogue version whenever products, prices, stock or terms change (RM 11.4), so cached counts and
 * price bounds are never shown once they are older than the catalogue.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Platforms\WooCommerce\Counts;

defined('ABSPATH') || exit;

use MazewpMpf\Support\Settings;

/**
 * @since 1.0.0
 */
class CatalogueVersion
{
    private bool $bumped = false;

    /** @var array<int, true> Products already reported this request. */
    private array $reported = [];

    public function __construct(private readonly Settings $settings)
    {
    }

    public function register(): void
    {
        foreach (['woocommerce_update_product', 'woocommerce_new_product', 'woocommerce_delete_product', 'woocommerce_trash_product', 'woocommerce_product_set_stock_status', 'woocommerce_variation_set_stock_status', 'woocommerce_update_product_variation', 'woocommerce_attribute_updated', 'woocommerce_attribute_added', 'woocommerce_attribute_deleted', 'woocommerce_scheduled_sales'] as $hook) {
            add_action($hook, [$this, 'changed'], 99, 1);
        }
        foreach (['created_term', 'edited_term', 'delete_term'] as $hook) {
            add_action($hook, [$this, 'termChanged'], 99, 3);
        }
    }

    /**
     * @param mixed $productId
     */
    public function changed(mixed $productId = 0): void
    {
        // Several hooks fire for one save: one version bump per request is enough.
        if (!$this->bumped) {
            $this->bumped = true;
            $this->settings->bumpCatalogueVersion();
        }
        $productId = is_numeric($productId) ? (int) $productId : 0;
        // Once per product (a bulk edit saves many in one request), and once for "terms changed".
        if (isset($this->reported[$productId])) {
            return;
        }
        $this->reported[$productId] = true;

        /**
         * Fires when products, prices, stock or terms changed: once per changed product per request, and once with 0
         * when a term or attribute changed.
         *
         * @since 1.0.0
         *
         * @param int $product_id The product that changed, or 0 when a term or attribute changed.
         */
        do_action('mazewp_mpf_catalogue_changed', $productId);
    }

    public function termChanged(mixed $termId, mixed $ttId, mixed $taxonomy): void
    {
        if (is_string($taxonomy) && is_object_in_taxonomy('product', $taxonomy)) {
            $this->changed(0);
        }
    }
}
