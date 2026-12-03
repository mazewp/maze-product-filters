<?php
/**
 * Plugin Name:       Maze Product Filters for WooCommerce
 * Description:       Product filters and search for WooCommerce shops: categories, attributes with colour swatches, price slider, stock, rating, on sale and SKU search, on WooCommerce's own product query. Fast, accessible, and safe for search engines.
 * Version:           1.0.0
 * Author:            MazeWP
 * Text Domain:       maze-product-filters
 * Domain Path:       /languages
 * Requires PHP:      8.1
 * Requires at least: 6.8
 * Requires Plugins:  woocommerce
 * WC requires at least: 10.0
 * WC tested up to:  11.3
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

define('MAZEWP_MPF_VERSION', '1.0.0');
define('MAZEWP_MPF_FILE', __FILE__);
define('MAZEWP_MPF_PATH', plugin_dir_path(__FILE__));

/*
 * Version of the public extension surface (hooks, registries, storefront and admin seams). It changes only when that
 * surface changes, independently of the plugin version.
 */
define('MAZEWP_MPF_API_VERSION', 1);

// The package carries the framework under lib/; a development checkout has it under vendor/ (composer mazemvc:sync).
$mazewp_mpf_framework = __DIR__ . '/lib/Illuminate/MazeWP/autoload.php';
if (!is_readable($mazewp_mpf_framework)) {
    $mazewp_mpf_framework = __DIR__ . '/vendor/Illuminate/MazeWP/autoload.php';
}

if (!is_readable($mazewp_mpf_framework)) {
    // Without the framework the plugin has no admin page, so the notice goes only to the Plugins list, where the plugin is.
    add_action('admin_notices', static function (): void {
        global $pagenow;
        if (!current_user_can('activate_plugins') || $pagenow !== 'plugins.php') {
            return;
        }
        echo '<div class="notice notice-error"><p>';
        echo esc_html__('Maze Product Filters could not load its framework: upload a complete plugin package including lib/Illuminate/MazeWP/.', 'maze-product-filters');
        echo '</p></div>';
    });

    return;
}

require_once $mazewp_mpf_framework;
require_once __DIR__ . '/includes/autoload.php';

$mazewp_mpf = new MazewpMpf\Plugin(__FILE__);

if (!function_exists('mazewp_mpf')) {
    /**
     * The plugin instance: the single global entry point for extensions.
     *
     * @since 1.0.0
     *
     * @return \MazewpMpf\Plugin
     */
    function mazewp_mpf(): \MazewpMpf\Plugin {
        global $mazewp_mpf;

        return $mazewp_mpf;
    }
}

$GLOBALS['mazewp_mpf'] = $mazewp_mpf;
$mazewp_mpf->boot();
