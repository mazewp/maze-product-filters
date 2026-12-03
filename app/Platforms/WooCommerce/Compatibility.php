<?php
/**
 * Declares compatibility with WooCommerce features: order storage tables (HPOS) and the Cart and Checkout blocks.
 * The plugin touches neither orders nor checkout.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Platforms\WooCommerce;

defined('ABSPATH') || exit;

/**
 * @since 1.0.0
 */
class Compatibility
{
    public static function declare(string $file): void
    {
        add_action('before_woocommerce_init', static function () use ($file): void {
            if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
                \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', $file, true);
                \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', $file, true);
            }
        });
    }
}
