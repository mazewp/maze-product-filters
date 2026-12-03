<?php
/**
 * WooCommerce's URL parameter names for product taxonomies and attributes (RD-3): `categories`, `tags`, `brands`,
 * `filter_<attribute>` with `query_type_<attribute>`, and `filter_<taxonomy>` for other public product taxonomies.
 * The platform layer passes the names WooCommerce reports when it can (it may rename them).
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Core\FilterState;

defined('ABSPATH') || exit;

/**
 * @since 1.0.0
 */
final class ParamNames
{
    public const BUILT_IN = ['product_cat' => 'categories', 'product_tag' => 'tags', 'product_brand' => 'brands'];

    /**
     * @param array<string, string> $overrides Taxonomy => parameter, as WooCommerce reports them.
     */
    public function __construct(private readonly array $overrides = [])
    {
    }

    public function taxonomy(string $taxonomy): string
    {
        return $this->overrides[$taxonomy] ?? self::BUILT_IN[$taxonomy] ?? 'filter_' . $taxonomy;
    }

    public function attribute(string $taxonomy): string
    {
        return $this->overrides[$taxonomy] ?? 'filter_' . self::attributeName($taxonomy);
    }

    public function queryType(string $taxonomy): string
    {
        return 'query_type_' . self::attributeName($taxonomy);
    }

    /** `pa_color` → `color`. */
    public static function attributeName(string $taxonomy): string
    {
        return str_starts_with($taxonomy, 'pa_') ? substr($taxonomy, 3) : $taxonomy;
    }
}
