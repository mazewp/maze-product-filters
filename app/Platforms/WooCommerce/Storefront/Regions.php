<?php
/**
 * Marks the parts of a catalogue page the script swaps (RM 10.2, P4-09, P4-10), prints automatic placement above
 * the products (P4-08), and the recovery actions when filters leave no products (P4-11).
 *
 * Classic themes: `woocommerce_before_shop_loop` / `woocommerce_after_shop_loop` and `woocommerce_no_products_found`
 * wrap the results. Block themes: the inherited Product Collection block and the results count block are wrapped.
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
class Regions
{
    private bool $open = false;

    /** Inside a Product Collection block: WooCommerce fires the classic loop hooks there too, the block wrapper wins. */
    private int $inCollection = 0;

    public function __construct(private readonly Panel $panel, private readonly Assets $assets)
    {
    }

    public function register(): void
    {
        add_action('wp', [$this, 'prepare']);
        add_action('woocommerce_before_shop_loop', [$this, 'auto'], -100);
        add_action('woocommerce_no_products_found', [$this, 'auto'], -100);
        add_action('woocommerce_before_shop_loop', [$this, 'open'], 0);
        add_action('woocommerce_after_shop_loop', [$this, 'close'], 999);
        add_action('woocommerce_no_products_found', [$this, 'openEmpty'], 0);
        add_action('woocommerce_no_products_found', [$this, 'close'], 999);
        add_filter('pre_render_block', [$this, 'enterCollection'], 1, 2);
        add_filter('render_block_woocommerce/product-collection', [$this, 'collection'], 10, 2);
        add_filter('render_block_woocommerce/product-results-count', [$this, 'count'], 10, 2);
    }

    /** Queue the assets in the head when the page's preset is already known. */
    public function prepare(): void
    {
        if (is_admin() || !$this->panel->context()->supported()) {
            return;
        }
        if ($this->panel->presetForPage() !== null) {
            $this->assets->load();
        }
    }

    /**
     * @param array<string, mixed> $block
     */
    public function enterCollection(mixed $pre, mixed $block): mixed
    {
        if ($pre === null && is_array($block) && ($block['blockName'] ?? '') === 'woocommerce/product-collection' && self::inherits($block)) {
            $this->inCollection++;
        }

        return $pre;
    }

    /**
     * Whether a Product Collection block shows the page's own products ("Sync with current query").
     *
     * @param array<string, mixed> $block
     */
    public static function inherits(array $block): bool
    {
        $query = (array) ($block['attrs']['query'] ?? []);

        return !empty($query['inherit']) || !empty($query['inheritQuery']);
    }

    public function auto(): void
    {
        if ($this->inCollection > 0) {
            return;
        }
        echo $this->autoHtml(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the templates.
    }

    public function open(): void
    {
        if ($this->inCollection > 0 || $this->open || !$this->panel->context()->supported()) {
            return;
        }
        $this->open = true;
        echo '<div class="mpf-results" data-mpf-region="results">';
    }

    public function openEmpty(): void
    {
        if ($this->inCollection > 0 || $this->open || !$this->panel->context()->supported()) {
            return;
        }
        $this->open = true;
        echo '<div class="mpf-results" data-mpf-region="results">';
        echo $this->recovery(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the template.
    }

    public function close(): void
    {
        if (!$this->open) {
            return;
        }
        $this->open = false;
        echo '</div>';
    }

    /**
     * @param array<string, mixed> $block
     */
    public function collection(mixed $content, mixed $block): mixed
    {
        if (!is_array($block) || !self::inherits($block)) {
            return $content;
        }
        $this->inCollection = max(0, $this->inCollection - 1);
        if (!is_string($content) || !$this->panel->context()->supported()) {
            return $content;
        }
        global $wp_query;
        $empty = $wp_query instanceof \WP_Query && (int) $wp_query->found_posts === 0;

        return $this->autoHtml() . '<div class="mpf-results" data-mpf-region="results">' . ($empty ? $this->recovery() : '') . $content . '</div>';
    }

    /**
     * @param array<string, mixed> $block
     */
    public function count(mixed $content, mixed $block): mixed
    {
        if (!is_string($content) || !$this->panel->context()->supported()) {
            return $content;
        }

        return '<div data-mpf-region="count">' . $content . '</div>';
    }

    private function autoHtml(): string
    {
        $preset = $this->panel->presetForPage();
        if ($preset === null || ($preset['placement']['auto'] ?? 'none') !== 'above_products' || $this->panel->printed((string) $preset['uuid'])) {
            return '';
        }

        return '<div class="mpf-auto">' . $this->panel->render() . '</div>';
    }

    private function recovery(): string
    {
        $view = $this->panel->recoveryView();

        return $view === null ? '' : Templates::html('recovery.php', ['view' => $view]);
    }
}
