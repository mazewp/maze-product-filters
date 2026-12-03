<?php
/**
 * The URL contract (RM 9.3): reads a request's query into a FilterState and writes a FilterState back as one
 * canonical query string. `resources/storefront/url.ts` implements the same rules; `tests/Conformance/url/*.json`
 * holds the cases both must pass. Change both or neither.
 *
 * A spec is the list of URL entries of the active preset's facets, in panel order. Each entry has `facet` (its ID),
 * `kind` and `param`, and per kind:
 *   - `terms`  taxonomy terms, `taxonomy`; for attributes `logic` (`or`/`and`) and `logic_param`
 *   - `values` a fixed set, `values` (allowed values; any slug when absent)
 *   - `price`  `min_price` and `max_price` (the `param` is `min_price`)
 *   - `range`  one parameter holding `min-max`, for extension facets
 *   - `search` the search words (`mpf_q`)
 *   - `toggle` `1` or absent (`mpf_sale`, or an extension's parameter)
 *
 * Bad values are dropped one by one, never turned into an error (RM 9.3).
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Core\FilterState;

defined('ABSPATH') || exit;

use MazewpMpf\Core\Contracts\TermLookup;

/**
 * @since 1.0.0
 */
final class UrlCodec
{
    /** RD-13: values per parameter, search length and words. */
    public const MAX_VALUES = 50;
    public const MAX_SEARCH_CHARS = 100;
    public const MAX_SEARCH_WORDS = 10;

    public const SEARCH_PARAM = 'mpf_q';
    public const SALE_PARAM = 'mpf_sale';
    public const PRESET_PARAM = 'mpf_p';

    /** Context parameters carried through as they are, in this order. */
    public const KEEP = ['s', 'post_type', 'mpf_preview'];

    private const SLUG = '/^[\p{L}\p{N}%_\-]{1,200}$/u';
    private const PRICE = '/^\d{1,9}(\.\d{1,2})?$/';
    private const SPACE = '/[\t\n\x{000B}\f\r \x{00A0}\x{2000}-\x{200B}\x{3000}]+/u';
    private const CONTROL = '/[\x{0000}-\x{001F}\x{007F}]/u';
    private const TAG = '/<[^<>]*>/u';
    private const ANGLE = '/[<>]/u';

    /**
     * @param list<array<string, mixed>> $spec
     * @param list<string>               $orderbys     Sort orders the shop offers; anything else is dropped.
     * @param array{0: float, 1: float}|null $priceBounds The store's lowest and highest price; a bound at or past them is no filter.
     */
    public function __construct(
        private readonly array $spec,
        private readonly array $orderbys = [],
        private readonly ?array $priceBounds = null,
        private readonly ?TermLookup $terms = null,
    ) {
    }

    /**
     * @param array<string, mixed> $query The request's query parameters, decoded (as in `$_GET`, unslashed).
     */
    public function parse(array $query): FilterState
    {
        $values = [];
        $extra = [];
        $min = null;
        $max = null;
        $search = '';
        $sale = false;
        foreach ($this->spec as $entry) {
            $param = (string) $entry['param'];
            switch ($entry['kind']) {
                case 'terms':
                case 'values':
                    $list = self::slugs($query[$param] ?? null);
                    if ($entry['kind'] === 'values' && isset($entry['values'])) {
                        $list = array_values(array_intersect($list, array_map('strval', (array) $entry['values'])));
                    }
                    if ($entry['kind'] === 'terms' && $list !== [] && $this->terms !== null) {
                        $known = $this->terms->existing((string) $entry['taxonomy'], $list);
                        $list = array_values(array_filter($list, static fn (string $v): bool => in_array($v, $known, true)));
                    }
                    $list = self::canonicalList($list);
                    if ($list !== []) {
                        $values[$param] = $list;
                    }
                    break;
                case 'price':
                    $min = self::price($query['min_price'] ?? null);
                    $max = self::price($query['max_price'] ?? null);
                    break;
                case 'range':
                    $range = self::range($query[$param] ?? null);
                    if ($range !== null) {
                        $extra[$param] = $range;
                    }
                    break;
                case 'search':
                    $search = self::normaliseSearch($query[$param] ?? null);
                    break;
                case 'toggle':
                    if (($query[$param] ?? null) === '1') {
                        if ($param === self::SALE_PARAM) {
                            $sale = true;
                        } else {
                            $extra[$param] = '1';
                        }
                    }
                    break;
            }
        }
        [$min, $max] = $this->bound($min, $max);

        $orderby = is_string($query['orderby'] ?? null) && in_array($query['orderby'], $this->orderbys, true) ? $query['orderby'] : null;
        $preset = is_string($query[self::PRESET_PARAM] ?? null) && preg_match('/^[a-z0-9-]{1,100}$/', $query[self::PRESET_PARAM]) ? $query[self::PRESET_PARAM] : null;
        $keep = [];
        $text = self::normaliseText($query['s'] ?? null);
        if ($text !== '') {
            $keep['s'] = $text;
        }
        if (($query['post_type'] ?? null) === 'product') {
            $keep['post_type'] = 'product';
        }
        if (is_string($query['mpf_preview'] ?? null) && preg_match('/^[0-9a-f.\-]{1,120}$/', $query['mpf_preview'])) {
            $keep['mpf_preview'] = $query['mpf_preview'];
        }

        return new FilterState($values, $min, $max, $search, $sale, $orderby, $preset, $extra, $keep);
    }

    /**
     * The canonical query string for a state (no leading `?`): spec order, sorted values, no page number.
     */
    public function serialize(FilterState $state): string
    {
        $pairs = [];
        foreach ($this->spec as $entry) {
            $param = (string) $entry['param'];
            switch ($entry['kind']) {
                case 'terms':
                case 'values':
                    $list = $state->selected($param);
                    if ($list === []) {
                        break;
                    }
                    $pairs[] = $param . '=' . implode(',', array_map([self::class, 'encode'], self::canonicalList($list)));
                    if (!empty($entry['logic_param'])) {
                        $pairs[] = $entry['logic_param'] . '=' . (($entry['logic'] ?? 'or') === 'and' ? 'and' : 'or');
                    }
                    break;
                case 'price':
                    if ($state->minPrice !== null) {
                        $pairs[] = 'min_price=' . self::formatPrice($state->minPrice);
                    }
                    if ($state->maxPrice !== null) {
                        $pairs[] = 'max_price=' . self::formatPrice($state->maxPrice);
                    }
                    break;
                case 'range':
                    if (isset($state->extra[$param])) {
                        $pairs[] = $param . '=' . self::encode($state->extra[$param]);
                    }
                    break;
                case 'search':
                    if ($state->search !== '') {
                        $pairs[] = $param . '=' . self::encode($state->search);
                    }
                    break;
                case 'toggle':
                    if ($param === self::SALE_PARAM ? $state->sale : isset($state->extra[$param])) {
                        $pairs[] = $param . '=1';
                    }
                    break;
            }
        }
        foreach (self::KEEP as $key) {
            if (isset($state->keep[$key])) {
                $pairs[] = $key . '=' . self::encode($state->keep[$key]);
            }
        }
        if ($state->orderby !== null) {
            $pairs[] = 'orderby=' . self::encode($state->orderby);
        }
        if ($state->preset !== null) {
            $pairs[] = self::PRESET_PARAM . '=' . self::encode($state->preset);
        }

        return implode('&', $pairs);
    }

    /**
     * Every parameter this spec owns, so links can drop them before writing the new state.
     *
     * @return list<string>
     */
    public function params(): array
    {
        $out = ['paged', 'product-page', 'orderby', self::PRESET_PARAM];
        foreach ($this->spec as $entry) {
            $out[] = (string) $entry['param'];
            if ($entry['kind'] === 'price') {
                $out[] = 'max_price';
            }
            if (!empty($entry['logic_param'])) {
                $out[] = (string) $entry['logic_param'];
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function spec(): array
    {
        return $this->spec;
    }

    /**
     * The search text kept as `s`, WordPress's own search parameter: tags and stray angle brackets are removed,
     * control characters and whitespace runs become single spaces, and the text is trimmed. Unlike `mpf_q`, it has
     * no word or character limit. An empty result is no value.
     */
    public static function normaliseText(mixed $raw): string
    {
        if (!is_string($raw)) {
            return '';
        }
        $text = (string) preg_replace(self::TAG, ' ', $raw);
        $text = (string) preg_replace(self::ANGLE, ' ', $text);
        $text = (string) preg_replace(self::CONTROL, ' ', $text);

        return trim((string) preg_replace(self::SPACE, ' ', $text), ' ');
    }

    public static function normaliseSearch(mixed $raw): string
    {
        $text = self::normaliseText($raw);
        if ($text === '') {
            return '';
        }
        $text = implode(' ', array_slice(explode(' ', $text), 0, self::MAX_SEARCH_WORDS));

        return trim(mb_substr($text, 0, self::MAX_SEARCH_CHARS), ' ');
    }

    /** Percent-encodes all but unreserved characters, upper-case hex (RFC 3986), as `url.ts` does. */
    public static function encode(string $value): string
    {
        return rawurlencode($value);
    }

    public static function formatPrice(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    /**
     * @return list<string>
     */
    private static function slugs(mixed $raw): array
    {
        if (!is_string($raw) || $raw === '') {
            return [];
        }
        $out = [];
        foreach (explode(',', $raw) as $part) {
            $part = mb_strtolower(trim($part));
            if ($part !== '' && preg_match(self::SLUG, $part)) {
                $out[] = $part;
            }
        }

        return $out;
    }

    /**
     * @param list<string> $list
     * @return list<string>
     */
    private static function canonicalList(array $list): array
    {
        $list = array_values(array_unique($list));
        sort($list, SORT_STRING);

        return array_slice($list, 0, self::MAX_VALUES);
    }

    private static function price(mixed $raw): ?float
    {
        if (!is_string($raw) || !preg_match(self::PRICE, trim($raw))) {
            return null;
        }

        return (float) trim($raw);
    }

    private static function range(mixed $raw): ?string
    {
        if (!is_string($raw) || !preg_match('/^(\d{1,9}(?:\.\d{1,2})?)?-(\d{1,9}(?:\.\d{1,2})?)?$/', trim($raw), $m)) {
            return null;
        }
        $lo = ($m[1] ?? '') === '' ? null : (float) $m[1];
        $hi = ($m[2] ?? '') === '' ? null : (float) $m[2];
        if ($lo === null && $hi === null) {
            return null;
        }
        if ($lo !== null && $hi !== null && $lo > $hi) {
            [$lo, $hi] = [$hi, $lo];
        }

        return ($lo === null ? '' : self::formatPrice($lo)) . '-' . ($hi === null ? '' : self::formatPrice($hi));
    }

    /**
     * @return array{0: ?float, 1: ?float}
     */
    private function bound(?float $min, ?float $max): array
    {
        if ($min !== null && $max !== null && $min > $max) {
            [$min, $max] = [$max, $min];
        }
        if ($this->priceBounds !== null) {
            [$lo, $hi] = $this->priceBounds;
            if ($min !== null && $min <= $lo) {
                $min = null;
            }
            if ($max !== null && $max >= $hi) {
                $max = null;
            }
        }

        return [$min, $max];
    }
}
