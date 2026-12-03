<?php
/**
 * The block `maze-product-filters/filters` (P4-06): dynamic, rendered on the server like the shortcode. Its editor
 * script uses WordPress's own block editor globals; nothing of the admin app or React is bundled for it.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Platforms\WooCommerce\Blocks;

defined('ABSPATH') || exit;

use MazewpMpf\Platforms\WooCommerce\Storefront\Assets;
use MazewpMpf\Platforms\WooCommerce\Storefront\Panel;

/**
 * @since 1.0.0
 */
class FiltersBlock
{
    public const NAME = 'maze-product-filters/filters';
    public const EDITOR_HANDLE = 'mazewp-mpf-block-editor';

    public function __construct(private readonly Panel $panel)
    {
    }

    public function register(): void
    {
        add_action('init', [$this, 'registerBlock']);
    }

    public function registerBlock(): void
    {
        $src = plugins_url('blocks/filters/editor.js', MAZEWP_MPF_FILE);
        if ($src === '') {
            return;
        }
        wp_register_script(
            self::EDITOR_HANDLE,
            $src,
            ['wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n'],
            MAZEWP_MPF_VERSION,
            true
        );
        // The block's style is the panel's stylesheet, so the editor preview looks like the shop.
        wp_register_style(Assets::HANDLE, plugins_url('public/storefront/panel.css', MAZEWP_MPF_FILE), [], MAZEWP_MPF_VERSION);
        wp_set_script_translations(self::EDITOR_HANDLE, 'maze-product-filters', MAZEWP_MPF_PATH . 'languages');
        register_block_type(MAZEWP_MPF_PATH . 'blocks/filters', ['render_callback' => [$this, 'render']]);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function render(mixed $attributes = []): string
    {
        $key = is_array($attributes) ? sanitize_text_field((string) ($attributes['preset'] ?? '')) : '';
        $html = $this->panel->render($key === '' ? null : $key);
        if ($html === '') {
            return '';
        }

        return '<div ' . get_block_wrapper_attributes(['class' => 'mpf-block']) . '>' . $html . '</div>';
    }
}
