<?php
/**
 * Suggested privacy policy text (P7-14). The plugin stores no shopper data.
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
class Privacy
{
    public function register(): void
    {
        add_action('admin_init', static function (): void {
            if (!function_exists('wp_add_privacy_policy_content')) {
                return;
            }
            $text = '<p>' . esc_html__('Product filters and search on this shop do not store anything about shoppers. The filters and search words a shopper chooses are part of the page address (URL), so like any page address they may appear in the web server’s access logs and in the browser history.', 'maze-product-filters') . '</p>';
            wp_add_privacy_policy_content(__('Maze Product Filters', 'maze-product-filters'), wp_kses_post($text));
        });
    }
}
