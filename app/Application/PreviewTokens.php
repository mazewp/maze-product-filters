<?php
/**
 * Short-lived, user-bound tokens that let a manager see a preset's draft on the real shop (P7-01). Stateless: the
 * token is the preset, the expiry and an HMAC over them and the user ID with the site's salt.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Application;

defined('ABSPATH') || exit;

use MazewpMpf\Support\Access;

/**
 * @since 1.0.0
 */
final class PreviewTokens
{
    public const PARAM = 'mpf_preview';
    public const TTL = 300;

    public function issue(string $uuid, int $userId, ?int $now = null): string
    {
        $expires = ($now ?? time()) + self::TTL;

        return $uuid . '.' . $expires . '.' . $this->sign($uuid, $expires, $userId);
    }

    /**
     * The preset UUID the token previews, when it is valid for the current user now; otherwise null.
     */
    public function read(mixed $token, ?int $now = null): ?string
    {
        if (!is_string($token) || !preg_match('/^([0-9a-f-]{36})\.(\d{10})\.([0-9a-f]{64})$/', $token, $m)) {
            return null;
        }
        $userId = get_current_user_id();
        if ($userId === 0 || !current_user_can(Access::MANAGE) || (int) $m[2] < ($now ?? time())) {
            return null;
        }

        return hash_equals($this->sign($m[1], (int) $m[2], $userId), $m[3]) ? $m[1] : null;
    }

    private function sign(string $uuid, int $expires, int $userId): string
    {
        return hash_hmac('sha256', $uuid . '|' . $expires . '|' . $userId, wp_salt('auth') . 'mazewp_mpf_preview');
    }
}
