<?php
/**
 * Routes for anyone who may view the screen: health only. Everything else needs the manage capability.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

use MazewpMpf\Http\Controllers\SiteController;

/** @var \Illuminate\MazeProductFilters\Routing\Router $router */
$router->get('health', [SiteController::class, 'health']);
