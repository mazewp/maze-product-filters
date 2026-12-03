<?php
/**
 * Who may view and manage filter presets. Granted at check time; nothing is written to roles.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Support;

defined('ABSPATH') || exit;

/**
 * @since 1.0.0
 */
class Access
{
    public const VIEW = 'mazewp_mpf_view';
    public const MANAGE = 'mazewp_mpf_manage';

    public function register(): void
    {
        add_filter('user_has_cap', [$this, 'grant'], 10, 4);
    }

    /**
     * Shop managers and administrators manage filter presets; anyone who edits products may view the screen.
     *
     * @param array<string, bool> $allcaps
     * @param array<int, string>  $caps
     * @param array<int, mixed>   $args
     * @return array<string, bool>
     */
    public function grant(array $allcaps, array $caps, array $args, \WP_User $user): array
    {
        if (array_intersect($caps, [self::VIEW, self::MANAGE]) === []) {
            return $allcaps;
        }
        $base = (string) apply_filters('mazewp_mpf_base_capability', 'manage_woocommerce');
        if (!empty($allcaps[$base]) || !empty($allcaps['manage_options'])) {
            $allcaps[self::VIEW] = true;
            $allcaps[self::MANAGE] = true;
        }
        if (!empty($allcaps['edit_products'])) {
            $allcaps[self::VIEW] = true;
        }

        return $allcaps;
    }
}
