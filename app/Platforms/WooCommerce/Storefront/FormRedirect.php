<?php
/**
 * Turns a panel submitted without JavaScript into its canonical URL, in two steps. Before WooCommerce reads the
 * request, the codec validates the submitted preset's fields and serializes lists for WooCommerce. Once the page
 * context is known, the same codec drops price ends at the catalogue bounds and the form marker is removed.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Platforms\WooCommerce\Storefront;

use MazewpMpf\Application\PreviewTokens;
use MazewpMpf\Application\ResolvePreset;
use MazewpMpf\Core\FilterState\UrlCodec;

defined('ABSPATH') || exit;

/**
 * @since 1.0.0
 */
class FormRedirect
{
    public const MARKER = 'mpf_f';

    private bool $submitted = false;

    public function __construct(
        private readonly Panel $panel,
        private readonly Engine $engine,
        private readonly PanelBuilder $builder,
        private readonly ResolvePreset $resolver,
    ) {
    }

    public function register(): void
    {
        add_action('parse_request', [$this, 'maybeRedirect'], 1);
        add_action('template_redirect', [$this, 'canonical'], 1);
    }

    /** Step two: the canonical URL for the page's preset. */
    public function canonical(): void
    {
        if (!$this->submitted) {
            return;
        }
        $query = $this->engine->query();
        $context = $this->panel->context();
        $preset = null;
        if ($context->supported()) {
            $preset = ($query[self::MARKER] ?? null) === '1' ? $this->panel->presetForPage() : $this->submittedPreset($query);
        }
        $base = $context->supported() ? $this->builder->baseUrl($context) : CatalogueUrl::requestBase($query);
        $spec = $preset === null ? [] : $this->engine->spec((array) $preset['definition']);
        $state = self::clean(array_diff_key($query, CatalogueUrl::fields($base)), $this->engine->codec($spec, $context));
        $this->redirect(CatalogueUrl::withQuery($base, $state));
    }

    public function maybeRedirect(\WP $wp): void
    {
        $method = isset($_SERVER['REQUEST_METHOD']) ? sanitize_key(wp_unslash($_SERVER['REQUEST_METHOD'])) : '';
        if ($method !== 'get' || is_admin() || wp_doing_ajax() || isset($wp->query_vars['rest_route'])) {
            return;
        }
        $query = $this->engine->query();
        $marker = $query[self::MARKER] ?? null;
        if ($marker === null) {
            return;
        }
        $preset = $this->submittedPreset($query);
        $spec = $preset === null ? [] : $this->engine->spec((array) $preset['definition']);
        if ($marker === '1') {
            $spec = $this->engine->submittedSpec($query);
        }
        $base = CatalogueUrl::requestBase($query);
        $state = self::clean(array_diff_key($query, CatalogueUrl::fields($base)), $this->engine->codec($spec));
        $url = CatalogueUrl::withQuery($base, $state);
        if (is_string($marker) && ($preset !== null || $marker === '1')) {
            $url = CatalogueUrl::withQuery($url, self::MARKER . '=' . rawurlencode($marker));
        }
        $expected = CatalogueUrl::fields($url);
        ksort($expected);
        ksort($query);
        if ($query !== $expected) {
            $this->redirect($url);
        }
        $this->submitted = true;
    }

    /**
     * @param array<string, mixed> $query
     */
    public static function clean(array $query, UrlCodec $codec): string
    {
        foreach ($codec->spec() as $entry) {
            $param = $entry['param'];
            $value = $query[$param] ?? null;
            if (($entry['kind'] === 'terms' || $entry['kind'] === 'values') && is_array($value) && array_is_list($value)) {
                $query[$param] = implode(',', array_filter($value, 'is_string'));
            }
            if ($entry['kind'] === 'range' && $value === null) {
                $min = $query[$param . '__min'] ?? '';
                $max = $query[$param . '__max'] ?? '';
                $query[$param] = (is_string($min) ? trim($min) : '') . '-' . (is_string($max) ? trim($max) : '');
            }
        }

        return $codec->serialize($codec->parse($query));
    }

    /**
     * @param array<string, mixed> $query
     * @return array<string, mixed>|null
     */
    private function submittedPreset(array $query): ?array
    {
        $marker = $query[self::MARKER] ?? null;

        return is_string($marker) && wp_is_uuid($marker) ? $this->resolver->byUuid($marker, $query[PreviewTokens::PARAM] ?? null) : null;
    }

    private function redirect(string $url): never
    {
        wp_safe_redirect(esc_url_raw($url), 302);
        exit;
    }
}
