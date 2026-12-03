<?php
/**
 * A read-only Swatch column on attribute term lists (P7-05), linking to the Swatches screen.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Platforms\WooCommerce\ProductAdmin;

defined('ABSPATH') || exit;

use MazewpMpf\Platforms\WooCommerce\Swatches;
use MazewpMpf\Support\Access;

/**
 * @since 1.0.0
 */
class SwatchColumn
{
    public function __construct(private readonly Swatches $swatches)
    {
    }

    public function register(): void
    {
        add_action('admin_init', function (): void {
            foreach (wc_get_attribute_taxonomy_names() as $taxonomy) {
                add_filter('manage_edit-' . $taxonomy . '_columns', [$this, 'columns']);
                add_filter('manage_' . $taxonomy . '_custom_column', [$this, 'cell'], 10, 3);
            }
        });
    }

    /**
     * @param array<string, string> $columns
     * @return array<string, string>
     */
    public function columns(mixed $columns): mixed
    {
        if (!is_array($columns) || !current_user_can(Access::VIEW)) {
            return $columns;
        }
        $columns['mazewp_mpf_swatch'] = esc_html__('Swatch', 'maze-product-filters');

        return $columns;
    }

    public function cell(mixed $content, mixed $column, mixed $termId): mixed
    {
        if ($column !== 'mazewp_mpf_swatch') {
            return $content;
        }
        $swatch = $this->swatches->forTerm((int) $termId);
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        $taxonomy = $screen !== null ? (string) $screen->taxonomy : '';
        $link = admin_url('admin.php?page=maze-product-filters#/swatches?attribute=' . rawurlencode($taxonomy));
        if ($swatch['color'] === '' && $swatch['label'] === '') {
            return '<a href="' . esc_url($link) . '">' . esc_html__('Set', 'maze-product-filters') . '</a>';
        }
        $style = 'display:inline-block;width:18px;height:18px;border-radius:50%;border:1px solid #8c8f94;vertical-align:middle;background:' . esc_attr($swatch['color2'] !== '' ? 'linear-gradient(135deg,' . $swatch['color'] . ' 50%,' . $swatch['color2'] . ' 50%)' : $swatch['color']);

        return '<a href="' . esc_url($link) . '" title="' . esc_attr__('Edit swatch', 'maze-product-filters') . '">' . ($swatch['color'] !== '' ? '<span aria-hidden="true" style="' . $style . '"></span> ' : '') . esc_html($swatch['label'] !== '' ? $swatch['label'] : $swatch['color']) . '</a>';
    }
}
