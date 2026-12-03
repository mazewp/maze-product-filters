<?php
/**
 * `[maze_product_filters preset="…"]` (P4-07): the panel of a named preset, or of the page's preset when none is named.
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
class Shortcode
{
    public const TAG = 'maze_product_filters';

    public function __construct(private readonly Panel $panel)
    {
    }

    public function register(): void
    {
        add_shortcode(self::TAG, [$this, 'render']);
    }

    /**
     * @param array<string, string>|string $atts
     */
    public function render(mixed $atts = []): string
    {
        $atts = shortcode_atts(['preset' => ''], is_array($atts) ? $atts : [], self::TAG);
        $key = sanitize_text_field((string) $atts['preset']);

        return $this->panel->render($key === '' ? null : $key);
    }
}
