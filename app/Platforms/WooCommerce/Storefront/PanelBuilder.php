<?php
/**
 * Builds a panel's view model (P4-01): preset + filter state + terms + counts → plain arrays the templates print.
 * No HTML here; templates escape everything.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Platforms\WooCommerce\Storefront;

defined('ABSPATH') || exit;

use MazewpMpf\Core\Facets\ControlRegistry;
use MazewpMpf\Core\FilterState\FilterState;
use MazewpMpf\Core\FilterState\UrlCodec;
use MazewpMpf\Core\Placement\Context;
use MazewpMpf\Platforms\WooCommerce\Counts\Counts;
use MazewpMpf\Platforms\WooCommerce\Counts\PriceRange;
use MazewpMpf\Platforms\WooCommerce\Search\DataStoreSearch;
use MazewpMpf\Platforms\WooCommerce\Swatches;
use MazewpMpf\Platforms\WooCommerce\WooCatalogue;

/**
 * @since 1.0.0
 */
class PanelBuilder
{
    public const MAX_VALUES = 200;

    public function __construct(
        private readonly Engine $engine,
        private readonly Counts $counts,
        private readonly PriceRange $prices,
        private readonly WooCatalogue $catalogue,
        private readonly ControlRegistry $controls,
        private readonly DataStoreSearch $search,
        private readonly Swatches $swatches,
    ) {
    }

    /**
     * @param array<string, mixed> $preset A resolved preset row with `definition` and `preview`.
     * @return array<string, mixed>
     */
    public function build(array $preset, Context $context, int $instance = 1): array
    {
        $definition = (array) $preset['definition'];
        $spec = $this->engine->spec($definition);
        $codec = $this->engine->codec($spec, $context);
        $base = $this->baseUrl($context);
        $hidden = CatalogueUrl::fields($base);
        $query = array_diff_key($this->engine->query(), $hidden);
        $state = $codec->parse($query);
        $countState = $state;
        $priceQuery = array_intersect_key($query, ['min_price' => true, 'max_price' => true]);
        if ($priceQuery !== []) {
            // WooCommerce applies URL prices even when this panel has no slider or its display drops a bound.
            $price = (new UrlCodec([['facet' => '_price', 'kind' => 'price', 'param' => 'min_price']], []))->parse($priceQuery);
            $countState = $state->withPrice($price->minPrice, $price->maxPrice);
        }
        $counts = $this->counts->forPanel($spec, $countState, $context, (string) ($definition['counts'] ?? 'inherit'));
        $url = static fn (FilterState $s): string => CatalogueUrl::withQuery($base, $codec->serialize($s));
        $specById = [];
        foreach ($spec as $entry) {
            $specById[(string) $entry['facet']] = $entry;
        }

        $facets = [];
        $chips = [];
        foreach ((array) ($definition['facets'] ?? []) as $facet) {
            $entry = $specById[(string) $facet['id']] ?? null;
            $view = $entry === null ? null : $this->facet($facet, $entry, $state, $context, $counts, $url, $chips);
            /**
             * One facet as the panel template receives it, or null to leave it out.
             *
             * @since 1.0.0
             *
             * @param array<string, mixed>|null $view  The facet's view model.
             * @param array<string, mixed>      $facet The facet's settings from the preset.
             * @param FilterState               $state  The shopper's filter state.
             * @param array<string, int>|null   $counts The facet's counts by value, or null when counts are off.
             * @param Context                   $context The page.
             */
            $view = apply_filters('mazewp_mpf_facet_view', $view, $facet, $state, $counts === null ? null : ($counts[(string) $facet['id']] ?? []), $context);
            if (is_array($view)) {
                $facets[] = $view;
            }
        }

        global $wp_query;
        $total = $wp_query instanceof \WP_Query && $wp_query->is_main_query() ? (int) $wp_query->found_posts : null;
        foreach (UrlCodec::KEEP as $key) {
            if (isset($state->keep[$key])) {
                $hidden[$key] = $state->keep[$key];
            }
        }
        if ($state->orderby !== null) {
            $hidden['orderby'] = $state->orderby;
        }
        if ($state->preset !== null) {
            $hidden[UrlCodec::PRESET_PARAM] = $state->preset;
        }
        $selected = 0;
        foreach ($state->values as $values) {
            $selected += count($values);
        }
        $selected += ($state->minPrice !== null || $state->maxPrice !== null ? 1 : 0) + ($state->search !== '' ? 1 : 0) + ($state->sale ? 1 : 0) + count($state->extra);

        $view = [
            'id' => 'mpf-' . sanitize_html_class((string) $preset['slug']) . ($instance > 1 ? '-' . $instance : ''),
            'preset' => (string) $preset['uuid'],
            'name' => (string) $preset['name'],
            'preview' => !empty($preset['preview']),
            'action' => $base,
            'hidden' => $hidden,
            'display' => (array) ($definition['display'] ?? []),
            'facets' => $facets,
            'chips' => $chips,
            'selected' => $selected,
            'filtered' => $state->isFiltered(),
            'clear_url' => $url($state->cleared()),
            'total' => $total,
            'counts' => $counts !== null,
            'truncated' => $this->search->truncated($state->search),
            'config' => [
                'spec' => $spec,
                'bounds' => $this->hasPrice($spec) ? $this->prices->bounds($context) : null,
                'orderbys' => $this->catalogue->orderbys(),
                'apply' => (string) ($definition['display']['apply'] ?? 'instant'),
                'mobileApply' => (string) ($definition['display']['mobile_apply'] ?? 'button'),
                'breakpoint' => (int) ($definition['display']['drawer_breakpoint'] ?? 768),
            ],
        ];

        /**
         * The whole panel as the template receives it.
         *
         * @since 1.0.0
         *
         * @param array<string, mixed> $view    The panel's view model.
         * @param array<string, mixed> $preset  The preset.
         * @param Context              $context The page.
         */
        return (array) apply_filters('mazewp_mpf_panel_view', $view, $preset, $context);
    }

    /**
     * Recovery actions when filters leave no products (P4-11): remove the last filter, clear all, and search
     * without filters when the shopper searched.
     *
     * @param array<string, mixed> $preset
     * @return ?array<string, mixed>
     */
    public function recovery(array $preset, Context $context): ?array
    {
        $spec = $this->engine->spec((array) $preset['definition']);
        $codec = $this->engine->codec($spec, $context);
        $base = $this->baseUrl($context);
        $state = $codec->parse(array_diff_key($this->engine->query(), CatalogueUrl::fields($base)));
        if (!$state->isFiltered()) {
            return null;
        }
        $url = static fn (FilterState $s): string => CatalogueUrl::withQuery($base, $codec->serialize($s));
        $last = null;
        foreach (array_reverse($spec) as $entry) {
            $param = (string) $entry['param'];
            if (in_array($entry['kind'], ['terms', 'values'], true) && ($values = $state->selected($param)) !== []) {
                $last = $state->withoutValue($param, (string) end($values));
            } elseif ($entry['kind'] === 'price' && ($state->minPrice !== null || $state->maxPrice !== null)) {
                $last = $state->withPrice(null, null);
            } elseif ($entry['kind'] === 'toggle' && $param === UrlCodec::SALE_PARAM && $state->sale) {
                $last = $state->withSale(false);
            } elseif ($entry['kind'] === 'search' && $state->search !== '') {
                $last = $state->withSearch('');
            }
            if ($last !== null) {
                break;
            }
        }

        return [
            'remove_last_url' => $last === null ? null : $url($last),
            'clear_url' => $url($state->cleared()),
            'search' => $state->search,
            'search_url' => $state->search === '' ? null : $url($state->cleared()->withSearch($state->search)),
        ];
    }

    /**
     * The URL of this catalogue page without filters or page number.
     */
    public function baseUrl(Context $context): string
    {
        if ($context->type === Context::SEARCH) {
            return home_url('/');
        }
        if ($context->termId > 0) {
            $link = get_term_link($context->termId, $context->taxonomy);
            if (is_string($link)) {
                return $link;
            }
        }
        if ($context->type === Context::SHOP) {
            $shop = CatalogueUrl::shop();
            if ($shop !== '') {
                return $shop;
            }
        }
        return CatalogueUrl::requestBase([]);
    }

    /**
     * @param list<array<string, mixed>> $spec
     */
    private function hasPrice(array $spec): bool
    {
        foreach ($spec as $entry) {
            if ($entry['kind'] === 'price') {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $facet
     * @param array<string, mixed> $entry
     * @param array<string, array<string, int>>|null $counts
     * @param callable(FilterState): string $url
     * @param list<array{label: string, url: string}> $chips
     * @return array<string, mixed>|null
     */
    private function facet(array $facet, array $entry, FilterState $state, Context $context, ?array $counts, callable $url, array &$chips): ?array
    {
        $id = (string) $facet['id'];
        $label = (string) $facet['label'];
        $param = (string) $entry['param'];
        $control = (string) $facet['control'];
        $base = [
            'id' => $id,
            'type' => (string) $facet['type'],
            'control' => $control,
            'label' => $label,
            'param' => $param,
            'multiple' => $this->controls->multiple($control),
            'collapsed' => !empty($facet['collapsed']),
            'show_more_after' => (int) ($facet['show_more_after'] ?? 10),
            'template' => $this->template($control),
        ];
        $facetCounts = $counts === null ? null : ($counts[$id] ?? []);

        switch ($entry['kind']) {
            case 'terms':
                $values = $this->termValues($facet, (string) $entry['taxonomy'], $state->selected($param), $context, $facetCounts);
                foreach ($values as $value) {
                    if ($value['selected']) {
                        $chips[] = ['label' => $label . ': ' . $value['label'], 'url' => $url($state->withoutValue($param, $value['value']))];
                    }
                }
                if ($values === []) {
                    return null;
                }

                return $base + ['values' => $values, 'logic_param' => (string) ($entry['logic_param'] ?? ''), 'logic' => (string) ($entry['logic'] ?? 'or')];
            case 'values':
                $values = $this->fixedValues($facet, $entry, $state->selected($param), $facetCounts);
                foreach ($values as $value) {
                    if ($value['selected']) {
                        $chips[] = ['label' => $label . ': ' . $value['label'], 'url' => $url($state->withoutValue($param, $value['value']))];
                    }
                }

                return $values === [] ? null : $base + ['values' => $values];
            case 'price':
                $bounds = $this->prices->bounds($context);
                if ($bounds === null) {
                    return null;
                }
                if ($state->minPrice !== null || $state->maxPrice !== null) {
                    $chips[] = ['label' => $label . ': ' . self::money($state->minPrice ?? $bounds[0]) . ' – ' . self::money($state->maxPrice ?? $bounds[1]), 'url' => $url($state->withPrice(null, null))];
                }

                return $base + [
                    'min' => $bounds[0],
                    'max' => $bounds[1],
                    'from' => $state->minPrice ?? $bounds[0],
                    'to' => $state->maxPrice ?? $bounds[1],
                    'step' => (float) ($facet['step'] ?? 1),
                    'currency' => html_entity_decode(get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8'),
                    'from_text' => self::money($state->minPrice ?? $bounds[0]),
                    'to_text' => self::money($state->maxPrice ?? $bounds[1]),
                ];
            case 'search':
                if ($state->search !== '') {
                    /* translators: %s: the words the shopper searched for. */
                    $chips[] = ['label' => sprintf(__('Search: “%s”', 'maze-product-filters'), $state->search), 'url' => $url($state->withSearch(''))];
                }

                return $base + ['value' => $state->search, 'placeholder' => (string) ($facet['placeholder'] ?? '')];
            case 'toggle':
                $on = $param === UrlCodec::SALE_PARAM ? $state->sale : isset($state->extra[$param]);
                if ($on) {
                    $chips[] = ['label' => $label, 'url' => $url($param === UrlCodec::SALE_PARAM ? $state->withSale(false) : $state->withExtra($param, null))];
                }
                $count = $facetCounts === null ? null : (int) ($facetCounts['1'] ?? 0);
                if (!$on && $count === 0 && ($facet['empty'] ?? 'hide') === 'hide') {
                    return null;
                }

                return $base + ['selected' => $on, 'count' => $count, 'disabled' => !$on && $count === 0 && ($facet['empty'] ?? 'hide') === 'disable'];
            default:
                // An extension's kind: its own template reads the state through the view filter.
                return $base + ['state' => $state->extra[$param] ?? null];
        }
    }

    /**
     * @param array<string, mixed> $facet
     * @param list<string> $selected
     * @param array<string, int>|null $counts
     * @return list<array<string, mixed>>
     */
    private function termValues(array $facet, string $taxonomy, array $selected, Context $context, ?array $counts): array
    {
        if (!taxonomy_exists($taxonomy)) {
            return [];
        }
        $args = ['taxonomy' => $taxonomy, 'hide_empty' => false, 'number' => 1000, 'orderby' => 'name'];
        if (($facet['order'] ?? 'term_order') === 'name') {
            $args['menu_order'] = false;
        }
        $root = 0;
        if ($context->taxonomy === $taxonomy && $context->termId > 0 && is_taxonomy_hierarchical($taxonomy)) {
            // On a category page, the category facet lists what is inside it (P4-05).
            $root = $context->termId;
            $args['child_of'] = $root;
        }
        $terms = get_terms($args);
        if (!is_array($terms)) {
            return [];
        }
        $tree = is_taxonomy_hierarchical($taxonomy);
        $byParent = [];
        foreach ($terms as $term) {
            $byParent[$tree ? (int) $term->parent : 0][] = $term;
        }
        $ordered = [];
        $walk = static function (int $parent, int $depth) use (&$walk, &$ordered, $byParent): void {
            foreach ($byParent[$parent] ?? [] as $term) {
                $ordered[] = [$term, $depth];
                $walk((int) $term->term_id, $depth + 1);
            }
        };
        $walk($tree ? $root : 0, 0);
        if ($tree && count($ordered) < count($terms)) {
            // Terms whose parent is outside the list (a deleted or excluded parent): show them at the top level.
            $seen = array_map(static fn (array $pair): int => (int) $pair[0]->term_id, $ordered);
            foreach ($terms as $term) {
                if (!in_array((int) $term->term_id, $seen, true)) {
                    $ordered[] = [$term, 0];
                }
            }
        }

        $empty = (string) ($facet['empty'] ?? 'hide');
        $swatch = ($facet['control'] ?? '') === 'swatch';
        $values = [];
        foreach ($ordered as [$term, $depth]) {
            $slug = (string) $term->slug;
            $isSelected = in_array($slug, $selected, true);
            $count = $counts === null ? null : (int) ($counts[$slug] ?? 0);
            $known = $count ?? (int) $term->count;
            if (!$isSelected && $known === 0 && $empty === 'hide') {
                continue;
            }
            $value = [
                'value' => $slug,
                'label' => html_entity_decode((string) $term->name, ENT_QUOTES, 'UTF-8'),
                'count' => $count,
                'selected' => $isSelected,
                'disabled' => !$isSelected && $known === 0 && $empty === 'disable',
                'depth' => ($facet['control'] ?? '') === 'checkbox_tree' ? $depth : 0,
            ];
            if ($swatch) {
                $value['swatch'] = $this->swatches->forTerm((int) $term->term_id);
            }
            $values[] = $value;
            if (count($values) >= self::MAX_VALUES) {
                break;
            }
        }
        if (($facet['order'] ?? '') === 'count') {
            usort($values, static fn (array $a, array $b): int => ($b['count'] ?? 0) <=> ($a['count'] ?? 0));
        }

        return $values;
    }

    /**
     * Stock and rating values.
     *
     * @param array<string, mixed> $facet
     * @param array<string, mixed> $entry
     * @param list<string> $selected
     * @param array<string, int>|null $counts
     * @return list<array<string, mixed>>
     */
    private function fixedValues(array $facet, array $entry, array $selected, ?array $counts): array
    {
        $labels = $entry['param'] === 'filter_stock_status'
            ? ['instock' => __('In stock', 'maze-product-filters'), 'onbackorder' => __('On backorder', 'maze-product-filters'), 'outofstock' => __('Out of stock', 'maze-product-filters')]
            : [];
        $values = [];
        $empty = (string) ($facet['empty'] ?? 'hide');
        foreach ((array) ($entry['values'] ?? []) as $value) {
            $value = (string) $value;
            if ($value === 'outofstock' && $this->catalogue->hidesOutOfStock()) {
                continue;
            }
            $isSelected = in_array($value, $selected, true);
            $count = $counts === null ? null : (int) ($counts[$value] ?? 0);
            if (!$isSelected && $count === 0 && $empty === 'hide') {
                continue;
            }
            $label = $labels[$value] ?? sprintf(
                /* translators: %d: a number of stars, 1 to 5. */
                _n('%d star', '%d stars', (int) $value, 'maze-product-filters'),
                (int) $value
            );
            $values[] = ['value' => $value, 'label' => $label, 'count' => $count, 'selected' => $isSelected, 'disabled' => !$isSelected && $count === 0 && $empty === 'disable', 'depth' => 0, 'stars' => $entry['param'] === 'rating_filter' ? (int) $value : 0];
        }

        return $values;
    }

    public function template(string $control): string
    {
        $template = match ($control) {
            'radio' => 'facet-radio.php',
            'dropdown' => 'facet-dropdown.php',
            'slider' => 'facet-price.php',
            'toggle' => 'facet-toggle.php',
            'search' => 'facet-search.php',
            'checkbox', 'checkbox_tree', 'label', 'swatch', 'stars' => 'facet-checkbox.php',
            default => 'facet-' . sanitize_file_name($control) . '.php',
        };

        /**
         * The template file a control renders with, under `templates/maze-product-filters/` (or a theme's
         * `maze-product-filters/` folder, or the extension's own path when absolute).
         *
         * @since 1.0.0
         *
         * @param string $template The template file.
         * @param string $control  The control.
         */
        return (string) apply_filters('mazewp_mpf_control_template', $template, $control);
    }

    public static function money(float $amount): string
    {
        return trim(html_entity_decode(wp_strip_all_tags(wc_price($amount, ['decimals' => floor($amount) === $amount ? 0 : wc_get_price_decimals()])), ENT_QUOTES, 'UTF-8'));
    }
}
