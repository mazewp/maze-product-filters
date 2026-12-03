<?php
/**
 * A kind of place a preset can be shown (shop, category, …). Extensions add kinds through
 * `mazewp_mpf_register_placement_rules`.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Core\Contracts;

defined('ABSPATH') || exit;

use MazewpMpf\Core\Placement\Context;

/**
 * @since 1.0.0
 */
interface PlacementRule
{
    /** The rule's `on` key. */
    public function name(): string;

    /** Whether rules of this kind list terms. */
    public function takesTerms(): bool;

    /**
     * @param array{on: string, terms: list<int>, children: bool} $rule
     */
    public function matches(array $rule, Context $context): bool;
}
