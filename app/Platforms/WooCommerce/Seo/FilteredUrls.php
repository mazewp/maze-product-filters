<?php
/**
 * Keeps filtered pages out of search engines (RD-10): `noindex, follow` on any catalogue page with a filter in
 * its URL, and a canonical link to the unfiltered page. Yoast SEO and Rank Math get the same answer through their
 * documented filters. Extensions may mark a page indexable through `mazewp_mpf_robots`.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Platforms\WooCommerce\Seo;

defined('ABSPATH') || exit;

use MazewpMpf\Platforms\WooCommerce\Storefront\ContextDetector;
use MazewpMpf\Platforms\WooCommerce\Storefront\PanelBuilder;
use MazewpMpf\Support\Settings;

/**
 * @since 1.0.0
 */
class FilteredUrls
{
    /** WooCommerce's filter parameters and ours. */
    public const PATTERN = '/^(filter_|query_type_|min_price$|max_price$|rating_filter$|categories$|tags$|brands$|mpf_)/';

    private ?bool $applies = null;

    public function __construct(private readonly Settings $settings, private readonly ContextDetector $contexts, private readonly PanelBuilder $builder)
    {
    }

    public function register(): void
    {
        if (!$this->settings->get('seo_noindex')) {
            return;
        }
        add_filter('wp_robots', [$this, 'robots'], 20);
        add_action('wp_head', [$this, 'canonical'], 1);
        add_filter('wpseo_robots', [$this, 'yoastRobots'], 20);
        add_filter('wpseo_canonical', [$this, 'canonicalUrl'], 20);
        add_filter('rank_math/frontend/robots', [$this, 'rankMathRobots'], 20);
        add_filter('rank_math/frontend/canonical', [$this, 'canonicalUrl'], 20);
    }

    /** Whether the current page is a filtered catalogue page that should not be indexed. */
    public function applies(): bool
    {
        if ($this->applies !== null) {
            return $this->applies;
        }
        if (is_admin() || !$this->contexts->current()->supported()) {
            return $this->applies = false;
        }
        $filtered = false;
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only: only the parameter names are checked.
        foreach (array_keys($_GET) as $key) {
            if (preg_match(self::PATTERN, (string) $key)) {
                $filtered = true;
                break;
            }
        }

        /**
         * Whether a filtered catalogue page asks search engines not to index it.
         *
         * @since 1.0.0
         *
         * @param bool $noindex Whether the page is noindex.
         */
        return $this->applies = (bool) apply_filters('mazewp_mpf_robots', $filtered);
    }

    /**
     * @param array<string, bool|string> $robots
     * @return array<string, bool|string>
     */
    public function robots(mixed $robots): mixed
    {
        if (!is_array($robots) || !$this->applies() || !empty($robots['noindex'])) {
            // Already kept out (for example, the site discourages search engines): leave the site's choice alone.
            return $robots;
        }
        unset($robots['index'], $robots['nofollow']);
        $robots['noindex'] = true;
        $robots['follow'] = true;

        return $robots;
    }

    public function canonical(): void
    {
        if (!$this->applies() || defined('WPSEO_VERSION') || class_exists('RankMath')) {
            return;
        }
        echo '<link rel="canonical" href="' . esc_url($this->unfilteredUrl()) . '" />' . "\n";
    }

    public function canonicalUrl(mixed $url): mixed
    {
        return $this->applies() ? $this->unfilteredUrl() : $url;
    }

    public function yoastRobots(mixed $robots): mixed
    {
        return $this->applies() ? 'noindex, follow' : $robots;
    }

    /**
     * @param array<string, string> $robots
     */
    public function rankMathRobots(mixed $robots): mixed
    {
        if (!is_array($robots) || !$this->applies()) {
            return $robots;
        }
        $robots['index'] = 'noindex';
        $robots['follow'] = 'follow';

        return $robots;
    }

    private function unfilteredUrl(): string
    {
        return $this->builder->baseUrl($this->contexts->current());
    }
}
