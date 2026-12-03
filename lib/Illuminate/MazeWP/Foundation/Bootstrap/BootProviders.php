<?php

declare(strict_types=1);

namespace Illuminate\MazeProductFilters\Foundation\Bootstrap;

defined('ABSPATH') || exit;

use Illuminate\MazeProductFilters\Foundation\Application;
use Illuminate\MazeProductFilters\WordPress\Contracts\BootstrapperInterface;

// Laravel 13.x: Illuminate\Foundation\Bootstrap\BootProviders
/**
 * Boots every registered provider, kernel, component and plugin alike; the last step of a plugin's boot.
 *
 * @since 0.2.0
 */
class BootProviders implements BootstrapperInterface
{
    public function bootstrap(Application $app): void
    {
        $app->boot();
    }
}
