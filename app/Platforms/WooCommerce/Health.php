<?php
/**
 * Health checks (RM 9.1 item 10, P7-08..P7-10): each one OK, Attention or Info, with its effect in plain words and a
 * link to the setting that changes it.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Platforms\WooCommerce;

defined('ABSPATH') || exit;

use MazewpMpf\Infrastructure\Persistence\PresetRepository;
use MazewpMpf\Platforms\WooCommerce\Counts\Counts;
use MazewpMpf\Support\Settings;

/**
 * @since 1.0.0
 */
class Health
{
    public const WC_FLOOR = '10.0';

    public function __construct(
        private readonly WooCatalogue $catalogue,
        private readonly PresetRepository $presets,
        private readonly Counts $counts,
        private readonly Settings $settings,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function versions(): array
    {
        return [
            'plugin' => MAZEWP_MPF_VERSION,
            'api_version' => MAZEWP_MPF_API_VERSION,
            'php' => PHP_VERSION,
            'wordpress' => get_bloginfo('version'),
            'woocommerce' => defined('WC_VERSION') ? WC_VERSION : null,
            'theme' => ['name' => (string) wp_get_theme()->get('Name'), 'kind' => wp_is_block_theme() ? 'block' : 'classic'],
            'products' => $this->catalogue->productCount(),
            'lookup_table' => $this->catalogue->usesLookupTable(),
            'hide_out_of_stock' => $this->catalogue->hidesOutOfStock(),
        ];
    }

    /**
     * Each check: id, status, title, description and an optional action {label, url}; extensions may add their own.
     *
     * @return list<array<string, mixed>>
     */
    public function checks(): array
    {
        $checks = [];
        $wc = defined('WC_VERSION') ? (string) WC_VERSION : '0';
        $checks[] = version_compare($wc, self::WC_FLOOR, '>=')
            ? self::check('woocommerce', 'ok', __('WooCommerce version', 'maze-product-filters'), sprintf(/* translators: %s: a version number. */ __('WooCommerce %s runs the filters on its own product query.', 'maze-product-filters'), $wc))
            : self::check('woocommerce', 'attention', __('WooCommerce version', 'maze-product-filters'), sprintf(/* translators: 1: installed version, 2: required version. */ __('WooCommerce %1$s is older than %2$s. Some filters may not narrow the results until WooCommerce is updated.', 'maze-product-filters'), $wc, self::WC_FLOOR), __('Update plugins', 'maze-product-filters'), admin_url('plugins.php'));

        $checks[] = $this->catalogue->usesLookupTable()
            ? self::check('lookup_table', 'ok', __('Attribute filtering', 'maze-product-filters'), __('WooCommerce uses its attributes lookup table, so filtering by size or colour respects each variation’s stock.', 'maze-product-filters'))
            : self::check('lookup_table', 'attention', __('Attribute filtering', 'maze-product-filters'), __('Sold-out sizes and colours can still match. Turn on “Use the product attributes lookup table for catalog filtering” in WooCommerce › Settings › Products › Advanced.', 'maze-product-filters'), __('Open the setting', 'maze-product-filters'), admin_url('admin.php?page=wc-settings&tab=products&section=advanced'));

        $checks[] = self::check('out_of_stock', 'info', __('Out-of-stock products', 'maze-product-filters'), $this->catalogue->hidesOutOfStock()
            ? __('The shop hides out-of-stock products, so the Availability filter does not offer “Out of stock”.', 'maze-product-filters')
            : __('The shop shows out-of-stock products, so the Availability filter can offer “Out of stock”.', 'maze-product-filters'), __('Inventory settings', 'maze-product-filters'), admin_url('admin.php?page=wc-settings&tab=products&section=inventory'));

        $checks[] = self::check('theme', 'info', __('Theme', 'maze-product-filters'), wp_is_block_theme()
            ? __('A block theme: filters work with the Product Collection block when it uses the page’s own products (“Sync with current query”).', 'maze-product-filters')
            : __('A classic theme: filters work on WooCommerce’s shop and archive templates.', 'maze-product-filters'));

        $enabled = $this->presets->enabled();
        $placed = array_filter($enabled, static fn (array $p): bool => ($p['placement']['rules'] ?? []) !== []);
        $checks[] = $placed !== []
            ? self::check('placement', 'ok', __('Placement', 'maze-product-filters'), sprintf(/* translators: %d: number of presets. */ _n('%d preset is on and placed.', '%d presets are on and placed.', count($placed), 'maze-product-filters'), count($placed)))
            : self::check('placement', 'attention', __('Placement', 'maze-product-filters'), __('No preset is on and placed yet, so shoppers do not see filters. Open a preset, choose where it shows, and publish it.', 'maze-product-filters'), __('Open presets', 'maze-product-filters'), admin_url('admin.php?page=maze-product-filters#/presets'));

        $status = $this->counts->status();
        $checks[] = match ($status['reason']) {
            'threshold' => self::check('counts', 'info', __('Counts', 'maze-product-filters'), sprintf(/* translators: 1: number of products, 2: the limit. */ __('Counts are off because the shop has %1$s products, more than %2$s. Filters still work. Change this in Settings.', 'maze-product-filters'), number_format_i18n($this->catalogue->productCount()), number_format_i18n((int) $this->settings->get('counts_threshold'))), __('Settings', 'maze-product-filters'), admin_url('admin.php?page=maze-product-filters#/settings')),
            'off' => self::check('counts', 'info', __('Counts', 'maze-product-filters'), __('Counts are turned off in Settings.', 'maze-product-filters'), __('Settings', 'maze-product-filters'), admin_url('admin.php?page=maze-product-filters#/settings')),
            'no_engine' => self::check('counts', 'attention', __('Counts', 'maze-product-filters'), __('WooCommerce’s Store API is not available, so counts cannot be shown. Filters still work.', 'maze-product-filters')),
            default => self::check('counts', 'ok', __('Counts', 'maze-product-filters'), __('Each choice shows how many products it gives.', 'maze-product-filters')),
        };

        if ($this->nativeFiltersInTemplates()) {
            $checks[] = self::check('native_block', 'info', __('WooCommerce’s own filters', 'maze-product-filters'), __('A template also uses WooCommerce’s Product Filters block. Both read the same address, so they agree; you may want only one on a page.', 'maze-product-filters'), __('Edit templates', 'maze-product-filters'), admin_url('site-editor.php?p=%2Ftemplate'));
        }

        /**
         * The Health screen's checks.
         *
         * @since 1.0.0
         *
         * @param list<array<string, mixed>> $checks The checks.
         */
        return array_values(array_filter((array) apply_filters('mazewp_mpf_health_checks', $checks), 'is_array'));
    }

    /**
     * Fetches the shop page as a guest and reports whether the results and a panel are marked (P7-09).
     *
     * @return array{url: string, ok: bool, results: bool, panel: bool, status: int}
     */
    public function placementTest(string $url = ''): array
    {
        $url = $url !== '' ? $url : (string) wc_get_page_permalink('shop');
        // A loopback request to this site, verified as WordPress core verifies its own loopbacks.
        $verify = (bool) apply_filters('https_local_ssl_verify', false); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core's own loopback filter, read not defined.
        $response = wp_remote_get($url, ['timeout' => 10, 'redirection' => 2, 'sslverify' => $verify, 'cookies' => [], 'headers' => ['X-Mazewp-Mpf' => 'health']]);
        $status = is_wp_error($response) ? 0 : (int) wp_remote_retrieve_response_code($response);
        $body = is_wp_error($response) ? '' : (string) wp_remote_retrieve_body($response);
        $results = str_contains($body, 'data-mpf-region="results"');
        $panel = str_contains($body, 'class="mpf-panel');

        return ['url' => $url, 'ok' => $status === 200 && $results && $panel, 'results' => $results, 'panel' => $panel, 'status' => $status];
    }

    private function nativeFiltersInTemplates(): bool
    {
        if (!wp_is_block_theme() || !function_exists('get_block_templates')) {
            return false;
        }
        foreach (['archive-product', 'taxonomy-product_cat', 'product-search-results'] as $slug) {
            $template = get_block_template(get_stylesheet() . '//' . $slug);
            if ($template !== null && str_contains((string) $template->content, 'wp:woocommerce/product-filters')) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    private static function check(string $id, string $status, string $title, string $description, ?string $actionLabel = null, ?string $actionUrl = null): array
    {
        $check = ['id' => $id, 'status' => $status, 'title' => $title, 'description' => $description];
        if ($actionLabel !== null && $actionUrl !== null) {
            $check['action'] = ['label' => $actionLabel, 'url' => $actionUrl];
        }

        return $check;
    }
}
