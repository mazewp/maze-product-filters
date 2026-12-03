<?php
/**
 * Loads the storefront templates through WooCommerce's template loader, so a theme can copy any file to
 * `yourtheme/maze-product-filters/` and change it (P4-02).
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
final class Templates
{
    public const THEME_FOLDER = 'maze-product-filters/';

    public static function path(): string
    {
        return MAZEWP_MPF_PATH . 'templates/maze-product-filters/';
    }

    /**
     * @param array<string, mixed> $args
     */
    public static function html(string $template, array $args): string
    {
        ob_start();
        self::print($template, $args);

        return (string) ob_get_clean();
    }

    /**
     * Prints a template. An absolute path (an extension's own template) is included as is.
     *
     * @param array<string, mixed> $args
     */
    public static function print(string $template, array $args): void
    {
        if (str_starts_with($template, '/') && is_readable($template)) {
            (static function (string $mazewp_mpf_file, array $mazewp_mpf_args): void {
                $view = $mazewp_mpf_args['view'] ?? [];
                $facet = $mazewp_mpf_args['facet'] ?? [];
                include $mazewp_mpf_file;
            })($template, $args);

            return;
        }
        wc_get_template($template, $args, self::THEME_FOLDER, self::path());
    }
}
