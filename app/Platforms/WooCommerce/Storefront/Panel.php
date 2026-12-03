<?php
/**
 * Renders a panel wherever it is placed (block, shortcode, automatic placement): resolves the preset for the page,
 * builds the view and prints the templates. Shoppers see nothing where no preset applies; editors see a short
 * notice instead (P4-06, P4-21).
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Platforms\WooCommerce\Storefront;

defined('ABSPATH') || exit;

use MazewpMpf\Application\PreviewTokens;
use MazewpMpf\Application\ResolvePreset;
use MazewpMpf\Core\FilterState\UrlCodec;
use MazewpMpf\Core\Placement\Context;
use MazewpMpf\Support\Access;

/**
 * @since 1.0.0
 */
class Panel
{
    /** @var array<string, int> Panels printed on this page, by preset. */
    private array $printed = [];

    public function __construct(
        private readonly ResolvePreset $resolver,
        private readonly ContextDetector $contexts,
        private readonly PanelBuilder $builder,
        private readonly Assets $assets,
        private readonly Engine $engine,
    ) {
    }

    /**
     * The preset this page shows, if any.
     *
     * @return ?array<string, mixed>
     */
    public function presetForPage(?string $key = null): ?array
    {
        $query = $this->engine->query();
        $preview = $query[PreviewTokens::PARAM] ?? null;
        if ($key !== null && $key !== '') {
            return $this->resolver->byKey($key, $preview);
        }
        $pin = is_string($query[UrlCodec::PRESET_PARAM] ?? null) ? sanitize_key((string) $query[UrlCodec::PRESET_PARAM]) : null;

        return $this->resolver->forContext($this->contexts->current(), $pin, $preview);
    }

    /**
     * The panel's HTML, or an editor-only notice, or nothing.
     */
    public function render(?string $key = null): string
    {
        $context = $this->contexts->current();
        if (!$context->supported()) {
            return $this->notice(__('Product filters show on the shop, product category, tag, brand and attribute pages, and on product search results.', 'maze-product-filters'));
        }
        $preset = $this->presetForPage($key);
        if ($preset === null) {
            return $this->notice(__('No filter preset is placed on this page. Choose where a preset shows in Product Filters › Presets › Placement.', 'maze-product-filters'));
        }
        try {
            $instance = ($this->printed[$preset['uuid']] ?? 0) + 1;
            $view = $this->builder->build($preset, $context, $instance);
        } catch (\Throwable $e) {
            // A panel must never take the shop down with it.
            return $this->notice(__('The filters could not be shown on this page.', 'maze-product-filters'));
        }
        $this->printed[$preset['uuid']] = $instance;
        $this->assets->load();

        return Templates::html('panel.php', ['view' => $view]);
    }

    /**
     * Whether a preset already printed on this page (automatic placement prints once).
     */
    public function printed(string $uuid): bool
    {
        return isset($this->printed[$uuid]);
    }

    /**
     * Recovery actions for a page with no products, or null when no filter is applied.
     *
     * @return ?array<string, mixed>
     */
    public function recoveryView(): ?array
    {
        $preset = $this->presetForPage();
        if ($preset === null) {
            return null;
        }
        try {
            return $this->builder->recovery($preset, $this->contexts->current());
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function context(): Context
    {
        return $this->contexts->current();
    }

    private function notice(string $text): string
    {
        if (!current_user_can(Access::VIEW) && !current_user_can('edit_theme_options')) {
            return '';
        }

        return '<p class="mpf-editor-notice" role="note">' . esc_html($text) . ' <em>' . esc_html__('(Only people who can edit the site see this.)', 'maze-product-filters') . '</em></p>';
    }
}
