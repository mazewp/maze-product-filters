<?php
/**
 * Shop, product search, and term archives (category with optional children, tag, brand, attribute).
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Core\Placement;

defined('ABSPATH') || exit;

use MazewpMpf\Core\Contracts\PlacementRule;

/**
 * @since 1.0.0
 */
final class TermArchiveRule implements PlacementRule
{
    public function __construct(private readonly string $name, private readonly bool $terms)
    {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function takesTerms(): bool
    {
        return $this->terms;
    }

    public function matches(array $rule, Context $context): bool
    {
        if ($context->type !== $this->name) {
            return false;
        }
        if (!$this->terms || ($rule['terms'] ?? []) === []) {
            return true;
        }
        $terms = array_map('intval', $rule['terms']);
        if (in_array($context->termId, $terms, true)) {
            return true;
        }

        return !empty($rule['children']) && array_intersect($terms, $context->ancestors) !== [];
    }
}
