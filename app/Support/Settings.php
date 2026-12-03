<?php
/**
 * Typed plugin settings (RM 13.4). No setting holds a secret.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Support;

defined('ABSPATH') || exit;

use Illuminate\MazeProductFilters\WordPress\Settings\SettingsRepository;

/**
 * @since 1.0.0
 */
class Settings
{
    /** @var array<string, mixed> */
    public const DEFAULTS = [
        // Counts beside values: auto (on up to the threshold), on, off (RD-7).
        'counts_mode' => 'auto',
        // Published products above which auto turns counts off.
        'counts_threshold' => 5000,
        // Answer the theme's product search (?s=…&post_type=product) with the same search as the panel, so SKUs work there too.
        'route_product_search' => false,
        // Ask search engines not to index filtered pages, and point them at the unfiltered page (RD-10).
        'seo_noindex' => true,
        // Remove presets, settings and swatches when the plugin is deleted (RD-12).
        'uninstall_remove_data' => false,
    ];

    public const CHOICES = ['counts_mode' => ['auto', 'on', 'off']];

    /** Internal counter, raised whenever products, prices, stock or terms change: cached counts older than it are never shown. */
    public const CATALOGUE_VERSION = 'catalogue_version';

    /** Internal counter, raised when a preset is published or a swatch changes: part of the panel cache key. */
    public const PANEL_VERSION = 'panel_version';

    public function __construct(private readonly SettingsRepository $store)
    {
    }

    public function get(string $key): mixed
    {
        $default = self::DEFAULTS[$key] ?? null;
        $value = $this->store->get($key, $default);
        if (is_bool($default)) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }
        if (is_int($default)) {
            return (int) $value;
        }
        if (isset(self::CHOICES[$key]) && !in_array($value, self::CHOICES[$key], true)) {
            return $default;
        }

        return $value;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $all = [];
        foreach (array_keys(self::DEFAULTS) as $key) {
            $all[$key] = $this->get($key);
        }

        return $all;
    }

    /**
     * Stores the known keys of `$values`, typed like their defaults. Unknown keys and invalid choices are ignored.
     *
     * @param array<string, mixed> $values
     */
    public function update(array $values): void
    {
        foreach (self::DEFAULTS as $key => $default) {
            if (!array_key_exists($key, $values)) {
                continue;
            }
            if (is_bool($default)) {
                $value = filter_var($values[$key], FILTER_VALIDATE_BOOLEAN);
            } elseif (is_int($default)) {
                $value = max(0, min(1000000, (int) $values[$key]));
            } else {
                $value = (string) $values[$key];
                if (isset(self::CHOICES[$key]) && !in_array($value, self::CHOICES[$key], true)) {
                    continue;
                }
            }
            $this->store->set($key, $value);
        }
    }

    public function catalogueVersion(): int
    {
        return (int) $this->store->get(self::CATALOGUE_VERSION, 1);
    }

    public function bumpCatalogueVersion(): void
    {
        $this->store->set(self::CATALOGUE_VERSION, $this->catalogueVersion() + 1);
    }

    public function panelVersion(): int
    {
        return (int) $this->store->get(self::PANEL_VERSION, 1);
    }

    public function bumpPanelVersion(): void
    {
        $this->store->set(self::PANEL_VERSION, $this->panelVersion() + 1);
    }
}
