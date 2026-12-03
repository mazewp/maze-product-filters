<?php
/**
 * Health, overview, settings, facet sources, the setup assistant's suggestion and the term picker.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Http\Controllers;

defined('ABSPATH') || exit;

use Illuminate\MazeProductFilters\Http\JsonResponse;
use Illuminate\MazeProductFilters\Http\Request;
use MazewpMpf\Application\Presets;
use MazewpMpf\Application\SuggestFacets;
use MazewpMpf\Core\Contracts\Catalogue;
use MazewpMpf\Platforms\WooCommerce\Health;
use MazewpMpf\Support\Settings;

/**
 * @since 1.0.0
 */
class SiteController extends ApiController
{
    public function __construct(
        private readonly Presets $presets,
        private readonly Catalogue $catalogue,
        private readonly Settings $settings,
        private readonly Health $health,
        private readonly SuggestFacets $suggest,
    ) {
        parent::__construct();
    }

    public function health(Request $request): JsonResponse
    {
        return $this->ok(['versions' => $this->health->versions(), 'checks' => $this->health->checks()]);
    }

    public function placementTest(Request $request): JsonResponse
    {
        return $this->ok($this->health->placementTest());
    }

    public function overview(Request $request): JsonResponse
    {
        $counts = $this->presets->counts();
        $list = $this->presets->list([], 1, 100)['items'];
        $placed = array_values(array_filter($list, static fn (array $p): bool => $p['status'] === 'enabled' && ($p['placement']['rules'] ?? []) !== []));
        $checks = $this->health->checks();

        return $this->ok([
            'counts' => $counts,
            'presets' => array_slice($list, 0, 5),
            'products' => $this->catalogue->productCount(),
            'attention' => count(array_filter($checks, static fn (array $c): bool => $c['status'] === 'attention')),
            'checklist' => [
                'has_preset' => array_sum($counts) > 0,
                'has_placed' => $placed !== [],
                'has_swatches' => $this->hasSwatches(),
                'health_ok' => !in_array('attention', array_column($checks, 'status'), true),
            ],
        ]);
    }

    public function settings(Request $request): JsonResponse
    {
        return $this->ok($this->settings->all());
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $this->settings->update((array) $request->json());

        return $this->ok($this->settings->all());
    }

    public function sources(Request $request): JsonResponse
    {
        return $this->ok(['items' => $this->catalogue->sources(), 'products' => $this->catalogue->productCount()]);
    }

    public function suggest(Request $request): JsonResponse
    {
        return $this->ok($this->suggest->suggest());
    }

    public function terms(Request $request): JsonResponse
    {
        $taxonomy = sanitize_key((string) $request->query('taxonomy', 'product_cat'));
        $include = array_slice(array_filter(array_map('intval', explode(',', (string) $request->query('include', '')))), 0, 100);

        return $this->ok(['items' => $this->catalogue->searchTerms($taxonomy, sanitize_text_field((string) $request->query('search', '')), 20, $include)]);
    }

    private function hasSwatches(): bool
    {
        $terms = get_terms(['taxonomy' => wc_get_attribute_taxonomy_names(), 'hide_empty' => false, 'number' => 1, 'fields' => 'ids', 'meta_key' => 'mazewp_mpf_swatch']); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One row, admin only.

        return is_array($terms) && $terms !== [];
    }
}
