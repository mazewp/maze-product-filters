<?php

declare(strict_types=1);

namespace Illuminate\MazeProductFilters\Auth\Middleware;

defined('ABSPATH') || exit;

use Closure;
use Illuminate\MazeProductFilters\Http\JsonResponse;
use Illuminate\MazeProductFilters\Http\Request;
use Illuminate\MazeProductFilters\WordPress\Http\Middleware\Middleware;

// Laravel 13.x: Illuminate\Auth\Middleware\Authorize
/**
 * Lets a request through only when the current WordPress user holds the given capability.
 */
class Authorize extends Middleware
{
    /**
     * Handle an incoming request.
     *
     * @param Request $request
     * @param Closure $next
     * @param string $capability The required capability
     */
    public function handle(Request $request, Closure $next, string $capability = 'manage_options'): mixed
    {
        // Without WordPress's capability check nothing is allowed.
        if (!function_exists('current_user_can') || !current_user_can($capability)) {
            return JsonResponse::forbidden("You do not have the required capability: {$capability}");
        }

        return $next($request);
    }
}
