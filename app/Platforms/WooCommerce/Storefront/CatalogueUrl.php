<?php
/**
 * Catalogue routing URLs and their query strings.
 *
 * @package MazewpMpf
 * @since 1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Platforms\WooCommerce\Storefront;

defined('ABSPATH') || exit;

final class CatalogueUrl
{
    /** Append an already encoded filter query without changing its encoding. */
    public static function withQuery(string $base, string $query): string
    {
        if ($query === '') {
            return $base;
        }
        $parts = explode('#', $base, 2);
        $url = $parts[0];
        $separator = str_ends_with($url, '?') || str_ends_with($url, '&') ? '' : (str_contains($url, '?') ? '&' : '?');

        return $url . $separator . $query . (isset($parts[1]) ? '#' . $parts[1] : '');
    }

    /**
     * A GET form replaces its action query. Carry the routing query from the generated action in hidden fields.
     *
     * @return array<string, string>
     */
    public static function fields(string $url): array
    {
        wp_parse_str((string) wp_parse_url($url, PHP_URL_QUERY), $fields);

        $hidden = [];
        foreach ($fields as $key => $value) {
            if (is_string($key) && is_string($value)) {
                $hidden[$key] = $value;
            }
        }

        return $hidden;
    }

    public static function shop(): string
    {
        $url = wc_get_page_permalink('shop');
        $fields = self::fields($url);
        if (($fields['page_id'] ?? null) === (string) wc_get_page_id('shop')) {
            // WooCommerce redirects the plain shop page to the archive and discards its query.
            $archive = get_post_type_archive_link('product');
            if (is_string($archive)) {
                return $archive;
            }
        }

        return $url;
    }

    /**
     * The current path plus recognised plain-permalink routes, before WordPress has run the main query.
     *
     * @param array<string, mixed> $query
     */
    public static function requestBase(array $query): string
    {
        $shopId = (int) wc_get_page_id('shop');
        if ($shopId > 0 && ($query['page_id'] ?? null) === (string) $shopId) {
            return self::shop();
        }
        foreach (get_object_taxonomies('product', 'objects') as $taxonomy) {
            if (!$taxonomy->public || !$taxonomy->publicly_queryable) {
                continue;
            }
            $slug = is_string($taxonomy->query_var) ? ($query[$taxonomy->query_var] ?? null) : null;
            if ($slug === null && ($query['taxonomy'] ?? null) === $taxonomy->name) {
                $slug = $query['term'] ?? null;
            }
            if (is_string($slug) && preg_match('/^[\p{L}\p{N}%_-]{1,200}$/u', $slug)) {
                $term = get_term_by('slug', $slug, $taxonomy->name);
                $link = $term instanceof \WP_Term ? get_term_link($term) : null;
                if (is_string($link)) {
                    return $link;
                }
            }
        }

        // Carry only the path. Every query parameter in the redirect comes from a validated source.
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validate the parsed path below. Text sanitization would remove percent-encoded slugs.
        $uri = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '/';
        $path = wp_parse_url($uri, PHP_URL_PATH);
        $home = home_url('/');
        $homePath = rtrim((string) wp_parse_url($home, PHP_URL_PATH), '/');
        if (!is_string($path) || !preg_match("#^/(?!/)(?:[\p{L}\p{N}\p{M}._~!$&'()*+,;=:@/-]|%[a-f0-9]{2})*$#iDu", $path)) {
            return $home;
        }
        if ($homePath !== '' && !str_starts_with($path, $homePath . '/')) {
            return $home;
        }
        $relative = substr($path, strlen($homePath));

        return home_url((string) preg_replace('#/page/\d+/?$#', '/', $relative));
    }
}
