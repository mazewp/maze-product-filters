<?php
/**
 * Bindings, capabilities, extension registries and the public hook catalogue.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Providers;

defined('ABSPATH') || exit;

use Illuminate\MazeProductFilters\Support\ServiceProvider;
use Illuminate\MazeProductFilters\WordPress\Hooks\HookRegistry;
use MazewpMpf\Application\Presets;
use MazewpMpf\Application\PreviewTokens;
use MazewpMpf\Application\ResolvePreset;
use MazewpMpf\Application\SuggestFacets;
use MazewpMpf\Core\Contracts\Catalogue;
use MazewpMpf\Core\Facets\ControlRegistry;
use MazewpMpf\Core\Facets\FacetTypeRegistry;
use MazewpMpf\Core\Placement\PlacementRuleRegistry;
use MazewpMpf\Core\Registries\CounterRegistry;
use MazewpMpf\Core\Registries\QueryNarrowerRegistry;
use MazewpMpf\Infrastructure\Persistence\PresetRepository;
use MazewpMpf\Platforms\WooCommerce\WooCatalogue;
use MazewpMpf\Support\Access;
use MazewpMpf\Support\Settings;

/**
 * @since 1.0.0
 */
class AppServiceProvider extends ServiceProvider
{
    public const SLUG = 'maze-product-filters';

    public function register(): void
    {
        $this->app->singleton(Settings::class);
        $this->app->singleton(Access::class);
        $this->app->singleton(FacetTypeRegistry::class, static fn (): FacetTypeRegistry => FacetTypeRegistry::withDefaults());
        $this->app->singleton(ControlRegistry::class, static fn (): ControlRegistry => ControlRegistry::withDefaults());
        $this->app->singleton(PlacementRuleRegistry::class, static fn (): PlacementRuleRegistry => PlacementRuleRegistry::withDefaults());
        $this->app->singleton(CounterRegistry::class);
        $this->app->singleton(QueryNarrowerRegistry::class);
        $this->app->singleton(WooCatalogue::class);
        $this->app->singleton(Catalogue::class, static fn ($app): Catalogue => $app->make(WooCatalogue::class));
        $this->app->singleton(PresetRepository::class);
        $this->app->singleton(Presets::class);
        $this->app->singleton(PreviewTokens::class);
        $this->app->singleton(ResolvePreset::class);
        $this->app->singleton(SuggestFacets::class);
    }

    public function boot(): void
    {
        $this->app->make(Access::class)->register();

        $hooks = $this->app->make(HookRegistry::class);
        $hooks->action('mazewp_mpf_loaded', 'Fires once the plugin has booted; extensions attach here and read MAZEWP_MPF_API_VERSION.', ['api_version' => 'int'], self::SLUG, '1.0.0');
        $hooks->action('mazewp_mpf_register_facet_types', 'Add facet types and controls.', ['types' => 'MazewpMpf\\Core\\Facets\\FacetTypeRegistry', 'controls' => 'MazewpMpf\\Core\\Facets\\ControlRegistry'], self::SLUG, '1.0.0');
        $hooks->action('mazewp_mpf_register_placement_rules', 'Add kinds of places a preset can show.', ['rules' => 'MazewpMpf\\Core\\Placement\\PlacementRuleRegistry'], self::SLUG, '1.0.0');
        $hooks->action('mazewp_mpf_register_engines', 'Add count engines and query narrowers.', ['counters' => 'MazewpMpf\\Core\\Registries\\CounterRegistry', 'narrowers' => 'MazewpMpf\\Core\\Registries\\QueryNarrowerRegistry'], self::SLUG, '1.0.0');
        $hooks->action('mazewp_mpf_storefront_assets', 'The panel script and styles were queued; extensions queue theirs after them.', ['handle' => 'string'], self::SLUG, '1.0.0');
        $hooks->action('mazewp_mpf_admin_assets', 'The admin app script was queued on its screen; extensions queue theirs after it.', ['handle' => 'string'], self::SLUG, '1.0.0');
        $hooks->action('mazewp_mpf_preset_saved', 'A preset draft or its details were saved.', ['uuid' => 'string'], self::SLUG, '1.0.0');
        $hooks->action('mazewp_mpf_preset_published', 'A preset draft became its live definition.', ['uuid' => 'string'], self::SLUG, '1.0.0');
        $hooks->action('mazewp_mpf_catalogue_changed', 'Products, prices, stock or terms changed (once per product per request; 0 for terms).', ['product_id' => 'int'], self::SLUG, '1.0.0');
        $hooks->filter('mazewp_mpf_base_capability', 'The capability that grants managing filter presets.', ['capability' => 'string'], 'string', self::SLUG, '1.0.0');
        $hooks->filter('mazewp_mpf_context', 'The catalogue context of a page, before presets are matched to it.', ['context' => 'MazewpMpf\\Core\\Placement\\Context', 'query' => 'WP_Query'], 'MazewpMpf\\Core\\Placement\\Context', self::SLUG, '1.0.0');
        $hooks->filter('mazewp_mpf_resolved_preset', 'The preset a catalogue page shows.', ['preset' => 'array|null', 'matching' => 'array', 'context' => 'MazewpMpf\\Core\\Placement\\Context'], 'array|null', self::SLUG, '1.0.0');
        $hooks->filter('mazewp_mpf_panel_view', 'The whole panel as the template receives it.', ['view' => 'array', 'preset' => 'array', 'context' => 'MazewpMpf\\Core\\Placement\\Context'], 'array', self::SLUG, '1.0.0');
        $hooks->filter('mazewp_mpf_facet_view', 'One facet as the panel template receives it, or null to leave it out.', ['view' => 'array|null', 'facet' => 'array', 'state' => 'MazewpMpf\\Core\\FilterState\\FilterState', 'counts' => 'array|null', 'context' => 'MazewpMpf\\Core\\Placement\\Context'], 'array|null', self::SLUG, '1.0.0');
        $hooks->filter('mazewp_mpf_control_template', 'The template file a control renders with.', ['template' => 'string', 'control' => 'string'], 'string', self::SLUG, '1.0.0');
        $hooks->filter('mazewp_mpf_robots', 'Whether a filtered catalogue page asks search engines not to index it.', ['noindex' => 'bool'], 'bool', self::SLUG, '1.0.0');
        $hooks->filter('mazewp_mpf_health_checks', 'The Health screen checks.', ['checks' => 'array'], 'array', self::SLUG, '1.0.0');
        $hooks->filter('mazewp_mpf_admin_message', 'The words for an error code shown in the admin.', ['message' => 'string', 'code' => 'string', 'params' => 'array'], 'string', self::SLUG, '1.0.0');

        $app = $this->app;
        add_action('plugins_loaded', static function () use ($app): void {
            do_action('mazewp_mpf_register_facet_types', $app->make(FacetTypeRegistry::class), $app->make(ControlRegistry::class));
            do_action('mazewp_mpf_register_placement_rules', $app->make(PlacementRuleRegistry::class));
            do_action('mazewp_mpf_register_engines', $app->make(CounterRegistry::class), $app->make(QueryNarrowerRegistry::class));
            do_action('mazewp_mpf_loaded', MAZEWP_MPF_API_VERSION);
        }, 20);
    }
}
