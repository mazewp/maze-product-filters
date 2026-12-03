<?php
/**
 * Filter presets (RM 13.6): list, create, read, save the draft, publish, enable, disable, duplicate, delete, preview.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Http\Controllers;

defined('ABSPATH') || exit;

use Illuminate\MazeProductFilters\Http\JsonResponse;
use Illuminate\MazeProductFilters\Http\Request;
use MazewpMpf\Application\Presets;
use MazewpMpf\Application\PreviewTokens;
use MazewpMpf\Application\ResolvePreset;
use MazewpMpf\Core\Model\CoreException;
use MazewpMpf\Core\Placement\Context;

/**
 * @since 1.0.0
 */
class PresetController extends ApiController
{
    public function __construct(
        private readonly Presets $presets,
        private readonly PreviewTokens $tokens,
        private readonly ResolvePreset $resolver,
    ) {
        parent::__construct();
    }

    public function index(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, min(100, (int) $request->query('per_page', 50)));
        $result = $this->presets->list(['status' => sanitize_key((string) $request->query('status', '')), 'search' => sanitize_text_field((string) $request->query('search', ''))], $page, $perPage);

        return $this->ok($result + ['page' => $page, 'per_page' => $perPage, 'counts' => $this->presets->counts()]);
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $definition = $request->has('definition') ? (array) $request->input('definition') : null;
            $placement = $request->has('placement') ? (array) $request->input('placement') : null;

            return $this->created($this->presets->create(sanitize_text_field((string) $request->input('name', '')), $definition, $placement, get_current_user_id()));
        } catch (CoreException $e) {
            return $this->coreError($e);
        }
    }

    public function show(Request $request): JsonResponse
    {
        $preset = $this->presets->get($this->uuid($request));

        return $preset === null ? $this->notFound(__('This filter preset no longer exists.', 'maze-product-filters')) : $this->ok($preset + ['conflicts' => $this->conflicts($preset)]);
    }

    public function update(Request $request): JsonResponse
    {
        $input = [];
        foreach (['name', 'priority', 'definition', 'placement'] as $key) {
            if ($request->has($key)) {
                $input[$key] = $key === 'name' ? sanitize_text_field((string) $request->input($key)) : $request->input($key);
            }
        }
        try {
            $preset = $this->presets->save($this->uuid($request), $input, $request->has('digest') ? (string) $request->input('digest') : null, get_current_user_id());

            return $this->ok($preset + ['conflicts' => $this->conflicts($preset)]);
        } catch (CoreException $e) {
            return $this->coreError($e);
        }
    }

    public function publish(Request $request): JsonResponse
    {
        try {
            return $this->ok($this->presets->publish($this->uuid($request), $request->has('digest') ? (string) $request->input('digest') : null, get_current_user_id()));
        } catch (CoreException $e) {
            return $this->coreError($e);
        }
    }

    public function enable(Request $request): JsonResponse
    {
        try {
            return $this->ok($this->presets->setEnabled($this->uuid($request), true));
        } catch (CoreException $e) {
            return $this->coreError($e);
        }
    }

    public function disable(Request $request): JsonResponse
    {
        try {
            return $this->ok($this->presets->setEnabled($this->uuid($request), false));
        } catch (CoreException $e) {
            return $this->coreError($e);
        }
    }

    public function duplicate(Request $request): JsonResponse
    {
        try {
            return $this->created($this->presets->duplicate($this->uuid($request), get_current_user_id()));
        } catch (CoreException $e) {
            return $this->coreError($e);
        }
    }

    public function destroy(Request $request): JsonResponse
    {
        try {
            $this->presets->delete($this->uuid($request));

            return $this->ok(['deleted' => true]);
        } catch (CoreException $e) {
            return $this->coreError($e);
        }
    }

    /**
     * A five-minute link that shows this preset's draft on the shop to the current user only (P7-01).
     */
    public function previewToken(Request $request): JsonResponse
    {
        $preset = $this->presets->get($this->uuid($request));
        if ($preset === null) {
            return $this->notFound(__('This filter preset no longer exists.', 'maze-product-filters'));
        }
        $token = $this->tokens->issue((string) $preset['id'], get_current_user_id());
        $urls = [];
        foreach (array_slice($this->previewPages($preset['placement']), 0, 5) as $page) {
            $urls[] = ['label' => $page['label'], 'url' => add_query_arg(PreviewTokens::PARAM, rawurlencode($token), $page['url'])];
        }

        return $this->ok(['token' => $token, 'expires_in' => PreviewTokens::TTL, 'urls' => $urls]);
    }

    /**
     * Pages where this preset's rules apply, for the preview list.
     *
     * @param array<string, mixed> $placement
     * @return list<array{label: string, url: string}>
     */
    private function previewPages(array $placement): array
    {
        $pages = [];
        $shop = (string) wc_get_page_permalink('shop');
        foreach ((array) ($placement['rules'] ?? []) as $rule) {
            $on = (string) ($rule['on'] ?? '');
            $taxonomy = ['category' => 'product_cat', 'tag' => 'product_tag', 'brand' => 'product_brand'][$on] ?? '';
            if ($on === 'shop' && $shop !== '') {
                $pages[] = ['label' => __('Shop', 'maze-product-filters'), 'url' => $shop];
            } elseif ($on === 'search') {
                $pages[] = ['label' => __('Product search', 'maze-product-filters'), 'url' => add_query_arg(['s' => '', 'post_type' => 'product'], home_url('/'))];
            } elseif ($taxonomy !== '' && taxonomy_exists($taxonomy)) {
                $ids = array_map('intval', (array) ($rule['terms'] ?? []));
                $terms = get_terms(['taxonomy' => $taxonomy, 'hide_empty' => true, 'number' => 3] + ($ids === [] ? [] : ['include' => $ids]));
                foreach (is_array($terms) ? $terms : [] as $term) {
                    $link = get_term_link($term);
                    if (is_string($link)) {
                        $pages[] = ['label' => html_entity_decode($term->name, ENT_QUOTES, 'UTF-8'), 'url' => $link];
                    }
                }
            }
        }
        if ($pages === [] && $shop !== '') {
            $pages[] = ['label' => __('Shop', 'maze-product-filters'), 'url' => $shop];
        }

        return $pages;
    }

    /**
     * Other enabled presets that also match the shop or a rule's terms, and which one wins (P6-10).
     *
     * @param array<string, mixed> $preset
     * @return list<array{context: string, winner: string, others: list<string>}>
     */
    private function conflicts(array $preset): array
    {
        $out = [];
        foreach ((array) ($preset['placement']['rules'] ?? []) as $rule) {
            $on = (string) ($rule['on'] ?? '');
            $termId = (int) (((array) ($rule['terms'] ?? []))[0] ?? 0);
            $taxonomy = ['category' => 'product_cat', 'tag' => 'product_tag', 'brand' => 'product_brand'][$on] ?? '';
            $context = new Context($on, $termId, $taxonomy);
            $all = $this->resolver->matching($context);
            $names = array_values(array_map(static fn (array $p): string => (string) $p['name'], array_filter($all, static fn (array $p): bool => $p['uuid'] !== $preset['id'])));
            if ($names === []) {
                continue;
            }
            $out[] = ['context' => $on, 'winner' => (string) ($all[0]['name'] ?? ''), 'others' => $names];
        }

        return $out;
    }

    private function uuid(Request $request): string
    {
        return (string) preg_replace('/[^0-9a-f-]/', '', strtolower((string) $request->route('uuid')));
    }
}
