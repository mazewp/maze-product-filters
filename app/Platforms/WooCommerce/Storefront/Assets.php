<?php
/**
 * The storefront script (vanilla TypeScript, no framework) and styles, loaded only on pages that show a panel
 * (P4-14). When the page's preset is known early they print in the head; otherwise the panel queues them as it
 * renders.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Platforms\WooCommerce\Storefront;

defined('ABSPATH') || exit;

/**
 * @since 1.0.0
 */
class Assets
{
    public const HANDLE = 'mazewp-mpf-storefront';

    public function register(): void
    {
        add_action('wp_enqueue_scripts', [$this, 'registerAssets'], 5);
    }

    public function registerAssets(): void
    {
        $base = plugins_url('public/storefront/', MAZEWP_MPF_FILE);
        wp_register_style(self::HANDLE, $base . 'panel.css', [], MAZEWP_MPF_VERSION);
        wp_register_script(self::HANDLE, $base . 'panel.js', [], MAZEWP_MPF_VERSION, ['in_footer' => true, 'strategy' => 'defer']);
    }

    public function load(): void
    {
        if (wp_script_is(self::HANDLE, 'enqueued')) {
            return;
        }
        if (!wp_script_is(self::HANDLE, 'registered')) {
            $this->registerAssets();
        }
        wp_enqueue_style(self::HANDLE);
        wp_enqueue_script(self::HANDLE);

        /**
         * Fires once the panel's script and styles are queued, so extensions can queue theirs after them and
         * register controls on `window.mazewpMpf`.
         *
         * @since 1.0.0
         *
         * @param string $handle The storefront script and style handle.
         */
        do_action('mazewp_mpf_storefront_assets', self::HANDLE);
    }
}
