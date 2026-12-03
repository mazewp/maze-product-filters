<?php
/**
 * Where counts and price bounds are kept between requests. The object cache always; without a persistent object
 * cache, a transient too, but only for keys the caller marks as bounded (one per page and viewer class, such as the
 * unfiltered counts and the price bounds), so crawlers walking filter combinations cannot fill the options table.
 * Every key carries the catalogue version, so a change to products makes old entries unreachable; they expire.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Platforms\WooCommerce\Counts;

defined('ABSPATH') || exit;

/**
 * @since 1.0.0
 */
final class CountsCache
{
    public const GROUP = 'mazewp_mpf';
    public const TRANSIENT_PREFIX = 'mazewp_mpf_c_';

    public static function get(string $key, bool $bounded): mixed
    {
        $value = wp_cache_get($key, self::GROUP);
        if ($value !== false) {
            return $value;
        }
        if ($bounded && !wp_using_ext_object_cache()) {
            $value = get_transient(self::transient($key));
            if ($value !== false) {
                wp_cache_set($key, $value, self::GROUP, MINUTE_IN_SECONDS);
            }
        }

        return $value;
    }

    public static function set(string $key, mixed $value, int $ttl, bool $bounded): void
    {
        wp_cache_set($key, $value, self::GROUP, $ttl);
        if ($bounded && !wp_using_ext_object_cache()) {
            set_transient(self::transient($key), $value, $ttl);
        }
    }

    private static function transient(string $key): string
    {
        return self::TRANSIENT_PREFIX . md5($key);
    }
}
