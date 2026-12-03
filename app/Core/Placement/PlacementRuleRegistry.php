<?php
/**
 * Kinds of places a preset can be shown, and the check and match of a preset's rules (RM 10.3). Extensions add
 * kinds on `mazewp_mpf_register_placement_rules`.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Core\Placement;

defined('ABSPATH') || exit;

use MazewpMpf\Core\Contracts\PlacementRule;
use MazewpMpf\Core\Model\CoreException;

/**
 * @since 1.0.0
 */
final class PlacementRuleRegistry
{
    public const MAX_RULES = 50;
    public const MAX_TERMS = 100;
    public const AUTO = ['none', 'above_products'];

    /** @var array<string, PlacementRule> */
    private array $rules = [];

    public static function withDefaults(): self
    {
        $registry = new self();
        $registry->register(new TermArchiveRule(Context::SHOP, false));
        $registry->register(new TermArchiveRule(Context::CATEGORY, true));
        $registry->register(new TermArchiveRule(Context::TAG, true));
        $registry->register(new TermArchiveRule(Context::BRAND, true));
        $registry->register(new TermArchiveRule(Context::ATTRIBUTE, true));
        $registry->register(new TermArchiveRule(Context::SEARCH, false));

        return $registry;
    }

    public function register(PlacementRule $rule): void
    {
        $this->rules[$rule->name()] = $rule;
    }

    /** @return array<string, PlacementRule> */
    public function all(): array
    {
        return $this->rules;
    }

    /**
     * @return array{rules: list<array{on: string, terms: list<int>, children: bool}>, auto: string}
     */
    public static function blank(): array
    {
        return ['rules' => [], 'auto' => 'none'];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{rules: list<array{on: string, terms: list<int>, children: bool}>, auto: string}
     * @throws CoreException
     */
    public function clean(array $input): array
    {
        $errors = [];
        $rules = [];
        $in = $input['rules'] ?? [];
        if (!is_array($in) || !array_is_list($in)) {
            $in = [];
            $errors[] = ['code' => 'invalid_rules', 'path' => 'placement.rules', 'params' => []];
        }
        if (count($in) > self::MAX_RULES) {
            $errors[] = ['code' => 'too_many_rules', 'path' => 'placement.rules', 'params' => ['max' => self::MAX_RULES]];
        }
        foreach (array_slice($in, 0, self::MAX_RULES) as $i => $rule) {
            $on = is_array($rule) ? (string) ($rule['on'] ?? '') : '';
            $kind = $this->rules[$on] ?? null;
            if ($kind === null) {
                $errors[] = ['code' => 'unknown_rule', 'path' => "placement.rules.{$i}.on", 'params' => ['on' => $on]];
                continue;
            }
            $terms = $kind->takesTerms() ? array_values(array_unique(array_filter(array_map('intval', (array) ($rule['terms'] ?? [])), static fn (int $t): bool => $t > 0))) : [];
            if (count($terms) > self::MAX_TERMS) {
                $errors[] = ['code' => 'too_many_terms', 'path' => "placement.rules.{$i}.terms", 'params' => ['max' => self::MAX_TERMS]];
            }
            $rules[] = ['on' => $on, 'terms' => array_slice($terms, 0, self::MAX_TERMS), 'children' => $on === Context::CATEGORY && !empty($rule['children'])];
        }
        $auto = (string) ($input['auto'] ?? 'none');
        if (!in_array($auto, self::AUTO, true)) {
            $errors[] = ['code' => 'invalid_auto', 'path' => 'placement.auto', 'params' => []];
        }
        if ($errors !== []) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- codes and data, never printed; words are added at the edge.
            throw new CoreException('invalid_placement', ['count' => count($errors)], $errors);
        }

        return ['rules' => $rules, 'auto' => $auto];
    }

    /**
     * @param array{rules?: list<array<string, mixed>>} $placement
     */
    public function matches(array $placement, Context $context): bool
    {
        foreach ($placement['rules'] ?? [] as $rule) {
            $kind = $this->rules[(string) ($rule['on'] ?? '')] ?? null;
            if ($kind !== null && $kind->matches(['on' => (string) $rule['on'], 'terms' => array_values(array_map('intval', (array) ($rule['terms'] ?? []))), 'children' => !empty($rule['children'])], $context)) {
                return true;
            }
        }

        return false;
    }
}
