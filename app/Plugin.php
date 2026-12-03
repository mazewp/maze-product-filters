<?php
/**
 * The plugin class: identity, service providers, and the default preset on first activation.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf;

defined('ABSPATH') || exit;

use Illuminate\MazeProductFilters\WordPress\Foundation\Plugin as BasePlugin;
use MazewpMpf\Application\Presets;

/**
 * Boots the plugin on Illuminate Maze.
 *
 * @since 1.0.0
 */
class Plugin extends BasePlugin
{
    protected string $slug = 'maze-product-filters';

    /**
     * Service providers, registered in order.
     *
     * @since 1.0.0
     * @var array<class-string<\Illuminate\MazeProductFilters\WordPress\Contracts\ServiceProviderInterface>>
     */
    protected array $providers = [
        Providers\AppServiceProvider::class,
        Providers\RouteServiceProvider::class,
        Providers\AdminServiceProvider::class,
        Providers\WooCommerceServiceProvider::class,
    ];

    /**
     * The framework components this plugin registers: the same list as `composer.json` (a test keeps them equal).
     *
     * @since 1.0.0
     * @return list<string>
     */
    public function components(): array
    {
        return ['Admin', 'Auth'];
    }

    /**
     * Runs the migrations, then creates the unplaced default preset if there is none (P1-03). No catalogue scan, no
     * remote call.
     */
    public function migrate(): void
    {
        parent::migrate();
        try {
            $this->app()->make(Presets::class)->ensureDefault();
        } catch (\Throwable $e) {
            // The merchant can create a preset in the admin; activation must not fail over the sample.
            unset($e);
        }
    }
}
