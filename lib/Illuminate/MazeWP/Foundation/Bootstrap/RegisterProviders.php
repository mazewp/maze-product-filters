<?php

declare(strict_types=1);

namespace Illuminate\MazeProductFilters\Foundation\Bootstrap;

defined('ABSPATH') || exit;

use Illuminate\MazeProductFilters\Foundation\Application;
use Illuminate\MazeProductFilters\WordPress\Contracts\BootstrapperInterface;
use Illuminate\MazeProductFilters\WordPress\Foundation\Plugin;

// Laravel 13.x: Illuminate\Foundation\Bootstrap\RegisterProviders
/**
 * Registers the plugin's service providers (`Plugin::$providers`), in the order listed.
 *
 * @since 0.2.0
 */
class RegisterProviders implements BootstrapperInterface
{
    public function bootstrap(Application $app): void
    {
        /** @var Plugin $plugin */
        $plugin = $app->make('plugin');

        foreach ($plugin->providers() as $provider) {
            $app->register($provider);
        }
    }
}
