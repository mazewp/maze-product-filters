<?php
/**
 * Routes for people who manage filter presets (RM 13.6). There is no public route.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

use MazewpMpf\Http\Controllers\PresetController;
use MazewpMpf\Http\Controllers\SiteController;
use MazewpMpf\Http\Controllers\SwatchController;

/** @var \Illuminate\MazeProductFilters\Routing\Router $router */
$router->get('overview', [SiteController::class, 'overview']);
$router->get('settings', [SiteController::class, 'settings']);
$router->patch('settings', [SiteController::class, 'updateSettings']);
$router->get('sources', [SiteController::class, 'sources']);
$router->get('suggest', [SiteController::class, 'suggest']);
$router->get('terms/search', [SiteController::class, 'terms']);
$router->post('health/placement', [SiteController::class, 'placementTest']);

$router->get('presets', [PresetController::class, 'index']);
$router->post('presets', [PresetController::class, 'store']);
$router->get('presets/{uuid}', [PresetController::class, 'show']);
$router->patch('presets/{uuid}', [PresetController::class, 'update']);
$router->delete('presets/{uuid}', [PresetController::class, 'destroy']);
$router->post('presets/{uuid}/publish', [PresetController::class, 'publish']);
$router->post('presets/{uuid}/enable', [PresetController::class, 'enable']);
$router->post('presets/{uuid}/disable', [PresetController::class, 'disable']);
$router->post('presets/{uuid}/duplicate', [PresetController::class, 'duplicate']);
$router->post('presets/{uuid}/preview-token', [PresetController::class, 'previewToken']);

$router->get('swatches/{attribute}', [SwatchController::class, 'show']);
$router->put('swatches/{attribute}', [SwatchController::class, 'update']);
