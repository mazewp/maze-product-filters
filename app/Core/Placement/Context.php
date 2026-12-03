<?php
/**
 * Where a panel is being shown: the kind of catalogue page, its term and that term's ancestors.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Core\Placement;

defined('ABSPATH') || exit;

/**
 * @since 1.0.0
 */
final class Context
{
    public const SHOP = 'shop';
    public const CATEGORY = 'category';
    public const TAG = 'tag';
    public const BRAND = 'brand';
    public const ATTRIBUTE = 'attribute';
    public const SEARCH = 'search';
    public const OTHER = 'other';

    /**
     * @param list<int> $ancestors
     * @param array<string, mixed> $extra Facts an extension's placement rules read (such as a landing page ID).
     */
    public function __construct(
        public readonly string $type,
        public readonly int $termId = 0,
        public readonly string $taxonomy = '',
        public readonly array $ancestors = [],
        public readonly array $extra = [],
    ) {
    }

    public function supported(): bool
    {
        return $this->type !== self::OTHER;
    }

    public function key(): string
    {
        return $this->type . ':' . $this->taxonomy . ':' . $this->termId . ':' . md5((string) json_encode($this->extra));
    }
}
