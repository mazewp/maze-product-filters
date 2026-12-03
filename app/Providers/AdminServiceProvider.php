<?php
/**
 * The admin screen the React app mounts into (HL-2): one top-level menu item, full-bleed MazeUI shell.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Providers;

defined('ABSPATH') || exit;

use Illuminate\MazeProductFilters\Support\ServiceProvider;
use Illuminate\MazeProductFilters\WordPress\Admin\Admin;
use MazewpMpf\Core\Facets\ControlRegistry;
use MazewpMpf\Core\Facets\FacetTypeRegistry;
use MazewpMpf\Core\Placement\PlacementRuleRegistry;
use MazewpMpf\I18n\JsLocaleData;
use MazewpMpf\Platforms\WooCommerce\Blocks\FiltersBlock;
use MazewpMpf\Platforms\WooCommerce\Storefront\Shortcode;
use MazewpMpf\Support\Access;

/**
 * @since 1.0.0
 */
class AdminServiceProvider extends ServiceProvider
{
    public const PAGE = 'maze-product-filters';

    /** The Vite entry's handle: the plugin slug and the page slug, as the framework names it. */
    public const SCRIPT_HANDLE = 'maze-product-filters-maze-product-filters';

    /**
     * Whether an admin screen is this plugin's own page (its screen id ends with the page slug). Anything the plugin
     * shows on a screen, such as a notice, is limited to these screens.
     */
    public static function isOwnScreen(?object $screen): bool
    {
        if ($screen === null || !property_exists($screen, 'id')) {
            return false;
        }

        return str_ends_with((string) $screen->id, self::PAGE);
    }

    public function boot(): void
    {
        if (!is_admin()) {
            return;
        }
        $app = $this->app;
        // Titles are translated, so the page is built at `init`, when translations may load; WordPress adds menus later.
        add_action('init', static fn () => self::page($app));

        // Keep WordPress chrome under the app's overlays, on this screen only.
        add_action('admin_enqueue_scripts', static function (): void {
            if (!self::isOwnScreen(get_current_screen())) {
                return;
            }
            wp_register_style('mazewp-mpf-admin-chrome', false, [], MAZEWP_MPF_VERSION);
            wp_enqueue_style('mazewp-mpf-admin-chrome');
            $startPadding = is_rtl() ? 'padding-right' : 'padding-left';
            wp_add_inline_style('mazewp-mpf-admin-chrome', '#wpadminbar{z-index:40}#adminmenuwrap,#adminmenuback{z-index:39}#wpcontent{' . $startPadding . ':0}#wpbody-content{padding-bottom:0}#wpfooter{display:none}');
        });

        // The app reads its strings through wp.i18n.
        add_action('admin_enqueue_scripts', static function (): void {
            $scripts = wp_scripts();
            if (isset($scripts->registered[self::SCRIPT_HANDLE]) && !in_array('wp-i18n', $scripts->registered[self::SCRIPT_HANDLE]->deps, true)) {
                $scripts->registered[self::SCRIPT_HANDLE]->deps[] = 'wp-i18n';
            }
            if (isset($scripts->registered[self::SCRIPT_HANDLE])) {
                /**
                 * Fires on the plugin's admin screen once the app's script is queued, so extensions can queue
                 * theirs after it and register on `window.MazewpMpfApp` (or its `mazewp-mpf:ready` event).
                 *
                 * @since 1.0.0
                 *
                 * @param string $handle The app's script handle.
                 */
                do_action('mazewp_mpf_admin_assets', self::SCRIPT_HANDLE);
            }
            if (isset($scripts->registered[self::SCRIPT_HANDLE])) {
                // The app's strings come from the plugin's own language pack, already loaded for PHP.
                $translations = get_translations_for_domain(JsLocaleData::DOMAIN);
                $entries = property_exists($translations, 'entries') ? $translations->entries : [];
                $plural = method_exists($translations, 'get_header') ? (string) $translations->get_header('Plural-Forms') : '';
                $script = JsLocaleData::script(JsLocaleData::build($entries, determine_locale(), $plural !== '' ? $plural : 'nplurals=2; plural=n != 1;'));
                if ($script !== null) {
                    wp_add_inline_script(self::SCRIPT_HANDLE, $script, 'before');
                }
            }
        }, 20);

        // On this screen, another plugin's admin notice (a promotion, say) would cover the app shell, so it is removed here.
        add_action('in_admin_header', static function (): void {
            if (self::isOwnScreen(get_current_screen())) {
                self::removeForeignNotices();
            }
        });

        add_filter('plugin_action_links_' . plugin_basename(MAZEWP_MPF_FILE), static function (array $links): array {
            if (current_user_can(Access::MANAGE)) {
                array_unshift($links, sprintf('<a href="%s">%s</a>', esc_url(admin_url('admin.php?page=' . self::PAGE)), esc_html__('Open', 'maze-product-filters')));
            }

            return $links;
        });
    }

    /**
     * Removes the admin notices that other plugins print on this screen. WordPress core's notices and this plugin's own
     * notices stay.
     */
    private static function removeForeignNotices(): void
    {
        global $wp_filter;

        $keep = [
            wp_normalize_path(plugin_dir_path(MAZEWP_MPF_FILE)),
            wp_normalize_path(ABSPATH . 'wp-admin/'),
            wp_normalize_path(ABSPATH . WPINC . '/'),
        ];
        foreach (['admin_notices', 'all_admin_notices'] as $hook) {
            if (!isset($wp_filter[$hook])) {
                continue;
            }
            foreach ($wp_filter[$hook]->callbacks as $priority => $callbacks) {
                foreach ($callbacks as $callback) {
                    if (self::isForeignNotice($callback['function'], $keep)) {
                        remove_action($hook, $callback['function'], $priority);
                    }
                }
            }
        }
    }

    /**
     * Whether a notice callback is defined outside the given folders. A callback whose file cannot be found is not
     * treated as foreign, so it stays.
     *
     * @param mixed        $callback The hooked callable.
     * @param list<string> $keep     Normalised folder paths, each ending in a slash, whose callbacks stay.
     */
    public static function isForeignNotice(mixed $callback, array $keep): bool
    {
        try {
            $reflection = match (true) {
                is_array($callback) => new \ReflectionMethod($callback[0], (string) $callback[1]),
                is_string($callback) && str_contains($callback, '::') => new \ReflectionMethod($callback),
                is_object($callback) && !$callback instanceof \Closure => new \ReflectionMethod($callback, '__invoke'),
                default => new \ReflectionFunction($callback),
            };
        } catch (\ReflectionException) {
            return false;
        }
        $file = $reflection->getFileName();
        if ($file === false) {
            return false;
        }
        $file = str_replace('\\', '/', $file);
        foreach ($keep as $folder) {
            if (str_starts_with($file, $folder)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param \Illuminate\MazeProductFilters\Container\Container $app
     */
    private static function page($app): void
    {
        $app->make(Admin::class)
            ->page(__('Product Filters', 'maze-product-filters'), self::PAGE)
            ->menuTitle(__('Product Filters', 'maze-product-filters'))
            ->capability(Access::MANAGE)
            ->icon('dashicons-filter')
            ->position(58)
            ->frontend('src/main.tsx')
            ->mountId('mazewp-mpf-app')
            ->props(static function () use ($app): array {
                $user = wp_get_current_user();
                $woo = function_exists('WC');

                return [
                    'restRoot' => esc_url_raw(rest_url(RouteServiceProvider::NAMESPACE . '/')),
                    'nonce' => wp_create_nonce('wp_rest'),
                    'version' => MAZEWP_MPF_VERSION,
                    'apiVersion' => MAZEWP_MPF_API_VERSION,
                    'locale' => determine_locale(),
                    'rtl' => is_rtl(),
                    'siteName' => (string) get_bloginfo('name'),
                    'userName' => $user->exists() ? $user->display_name : '',
                    'adminUrl' => admin_url(),
                    'timezone' => wp_timezone_string(),
                    'can' => ['manage' => current_user_can(Access::MANAGE)],
                    'currency' => $woo ? [
                        'code' => get_woocommerce_currency(),
                        'symbol' => html_entity_decode(get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8'),
                        'decimals' => wc_get_price_decimals(),
                        'format' => get_woocommerce_price_format(),
                    ] : ['code' => '', 'symbol' => '', 'decimals' => 2, 'format' => '%1$s%2$s'],
                    'facetTypes' => array_map(static fn ($type): array => ['name' => $type->name(), 'unique' => $type->unique(), 'source' => $type->needsSource(), 'controls' => $app->make(ControlRegistry::class)->forType($type->name(), $type->controls())], array_values($app->make(FacetTypeRegistry::class)->all())),
                    'controls' => $app->make(ControlRegistry::class)->all(),
                    'placementRules' => array_map(static fn ($rule): array => ['name' => $rule->name(), 'terms' => $rule->takesTerms()], array_values($app->make(PlacementRuleRegistry::class)->all())),
                    'block' => FiltersBlock::NAME,
                    'shortcode' => Shortcode::TAG,
                    'shopUrl' => $woo ? (string) wc_get_page_permalink('shop') : home_url('/'),
                    'attributesUrl' => admin_url('edit.php?post_type=product&page=product_attributes'),
                    'blockTheme' => wp_is_block_theme(),
                ];
            });
    }
}
