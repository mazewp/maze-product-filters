<?php
/**
 * Which preset a catalogue page shows (RM 10.3): a valid draft preview, else a pin (`mpf_p`) naming a preset that
 * may show here, else the enabled presets whose rules match, by priority then name. Cached for the request.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Application;

defined('ABSPATH') || exit;

use MazewpMpf\Core\Placement\Context;
use MazewpMpf\Core\Placement\PlacementRuleRegistry;
use MazewpMpf\Infrastructure\Persistence\PresetRepository;

/**
 * @since 1.0.0
 */
class ResolvePreset
{
    /** @var array<string, ?array<string, mixed>> */
    private array $cache = [];

    public function __construct(
        private readonly PresetRepository $repository,
        private readonly PlacementRuleRegistry $placements,
        private readonly PreviewTokens $tokens,
    ) {
    }

    /**
     * The preset to show with its `definition` and `preview` flag, or null for none.
     *
     * @return ?array<string, mixed>
     */
    public function forContext(Context $context, ?string $pin = null, mixed $previewToken = null): ?array
    {
        $key = $context->key() . '|' . (string) $pin . '|' . (is_string($previewToken) ? $previewToken : '');
        if (array_key_exists($key, $this->cache)) {
            return $this->cache[$key];
        }

        return $this->cache[$key] = $this->resolve($context, $pin, $previewToken);
    }

    /**
     * A preset named by a block or shortcode: by UUID or slug, enabled, live (or its draft while previewing it).
     *
     * @return ?array<string, mixed>
     */
    public function byKey(string $key, mixed $previewToken = null): ?array
    {
        return $this->visible($this->repository->findByKey($key), $previewToken);
    }

    /** @return array<string, mixed>|null */
    public function byUuid(string $uuid, mixed $previewToken = null): ?array
    {
        return $this->visible($this->repository->findByUuid($uuid), $previewToken);
    }

    /**
     * @param array<string, mixed>|null $row
     * @return array<string, mixed>|null
     */
    private function visible(?array $row, mixed $previewToken): ?array
    {
        if ($row === null) {
            return null;
        }
        if ($this->tokens->read($previewToken) === $row['uuid']) {
            return ['definition' => $row['draft'], 'preview' => true] + $row;
        }
        if ($row['status'] !== 'enabled' || $row['definition'] === null) {
            return null;
        }

        return ['preview' => false] + $row;
    }

    /**
     * Enabled presets matching a context, winner first (for the editor's conflict hint).
     *
     * @return list<array<string, mixed>>
     */
    public function matching(Context $context): array
    {
        return array_values(array_filter($this->repository->enabled(), fn (array $p): bool => $this->placements->matches($p['placement'], $context)));
    }

    /**
     * @return ?array<string, mixed>
     */
    private function resolve(Context $context, ?string $pin, mixed $previewToken): ?array
    {
        if (!$context->supported()) {
            return null;
        }
        $previewing = $this->tokens->read($previewToken);
        if ($previewing !== null) {
            $row = $this->repository->findByUuid($previewing);
            if ($row !== null) {
                return ['definition' => $row['draft'], 'preview' => true] + $row;
            }
        }
        $matching = $this->matching($context);
        if ($pin !== null) {
            foreach ($matching as $preset) {
                if ($preset['slug'] === $pin) {
                    return ['preview' => false] + $preset;
                }
            }
        }

        /**
         * The preset a catalogue page shows, after placement rules and priority.
         *
         * @since 1.0.0
         *
         * @param array<string, mixed>|null $preset   The winning preset row, or null.
         * @param list<array<string, mixed>> $matching Every enabled preset whose rules match, winner first.
         * @param Context                   $context  The page.
         */
        $winner = apply_filters('mazewp_mpf_resolved_preset', $matching[0] ?? null, $matching, $context);

        return is_array($winner) ? ['preview' => false] + $winner : null;
    }
}
