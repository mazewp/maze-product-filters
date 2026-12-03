<?php
/**
 * Every WooCommerce surface: the main query, the storefront panel and its placements, counts, SEO safety, swatches
 * on attribute screens, privacy. Hooks are added once all plugins are loaded, and only when WooCommerce is active.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Providers;

defined('ABSPATH') || exit;

use Illuminate\MazeProductFilters\Support\ServiceProvider;
use MazewpMpf\Core\Registries\CounterRegistry;
use MazewpMpf\Core\Registries\QueryNarrowerRegistry;
use MazewpMpf\Platforms\WooCommerce\Blocks\FiltersBlock;
use MazewpMpf\Platforms\WooCommerce\Compatibility;
use MazewpMpf\Platforms\WooCommerce\Counts\CatalogueVersion;
use MazewpMpf\Platforms\WooCommerce\Counts\Counts;
use MazewpMpf\Platforms\WooCommerce\Counts\PriceRange;
use MazewpMpf\Platforms\WooCommerce\Counts\StoreApi;
use MazewpMpf\Platforms\WooCommerce\Counts\StoreApiCounter;
use MazewpMpf\Platforms\WooCommerce\Health;
use MazewpMpf\Platforms\WooCommerce\Privacy;
use MazewpMpf\Platforms\WooCommerce\ProductAdmin\SwatchColumn;
use MazewpMpf\Platforms\WooCommerce\Query\MainQueryAdapter;
use MazewpMpf\Platforms\WooCommerce\Search\DataStoreSearch;
use MazewpMpf\Platforms\WooCommerce\Search\SaleNarrower;
use MazewpMpf\Platforms\WooCommerce\Seo\FilteredUrls;
use MazewpMpf\Platforms\WooCommerce\Storefront\Assets;
use MazewpMpf\Platforms\WooCommerce\Storefront\ContextDetector;
use MazewpMpf\Platforms\WooCommerce\Storefront\Engine;
use MazewpMpf\Platforms\WooCommerce\Storefront\FormRedirect;
use MazewpMpf\Platforms\WooCommerce\Storefront\Panel;
use MazewpMpf\Platforms\WooCommerce\Storefront\PanelBuilder;
use MazewpMpf\Platforms\WooCommerce\Storefront\Regions;
use MazewpMpf\Platforms\WooCommerce\Storefront\Shortcode;
use MazewpMpf\Platforms\WooCommerce\Swatches;

/**
 * @since 1.0.0
 */
class WooCommerceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        foreach ([StoreApi::class, StoreApiCounter::class, Counts::class, PriceRange::class, CatalogueVersion::class, DataStoreSearch::class, SaleNarrower::class, MainQueryAdapter::class, ContextDetector::class, Engine::class, PanelBuilder::class, Panel::class, Assets::class, Regions::class, Shortcode::class, FormRedirect::class, FiltersBlock::class, FilteredUrls::class, Swatches::class, SwatchColumn::class, Health::class, Privacy::class] as $class) {
            $this->app->singleton($class);
        }
    }

    public function boot(): void
    {
        Compatibility::declare(MAZEWP_MPF_FILE);

        $app = $this->app;
        add_action('plugins_loaded', static function () use ($app): void {
            if (!class_exists('WooCommerce')) {
                // The notice belongs on the plugin's own page only, not on every screen of the site.
                add_action('admin_notices', static function (): void {
                    if (current_user_can('activate_plugins') && AdminServiceProvider::isOwnScreen(get_current_screen())) {
                        echo '<div class="notice notice-warning"><p>' . esc_html__('Maze Product Filters needs WooCommerce to be active. Your filter presets are kept.', 'maze-product-filters') . '</p></div>';
                    }
                });

                return;
            }
            $app->make(CounterRegistry::class)->register($app->make(StoreApiCounter::class), 100);
            $narrowers = $app->make(QueryNarrowerRegistry::class);
            $narrowers->register($app->make(DataStoreSearch::class));
            $narrowers->register($app->make(SaleNarrower::class));

            $app->make(CatalogueVersion::class)->register();
            $app->make(MainQueryAdapter::class)->register();
            $app->make(FiltersBlock::class)->register();
            $app->make(Privacy::class)->register();
            if (is_admin()) {
                $app->make(SwatchColumn::class)->register();
            }
            if (!is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST)) {
                $app->make(FormRedirect::class)->register();
                $app->make(Assets::class)->register();
                $app->make(Regions::class)->register();
                $app->make(Shortcode::class)->register();
                $app->make(FilteredUrls::class)->register();
            }
        }, 15);
    }
}
