<?php
/**
 * The REST route table (RM 13.6): `routes/api.php` for anyone who may view, `routes/manage.php` for managers.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

namespace MazewpMpf\Providers;

defined('ABSPATH') || exit;

use Illuminate\MazeProductFilters\Auth\Middleware\Authenticate;
use Illuminate\MazeProductFilters\Routing\Router;
use Illuminate\MazeProductFilters\Support\ServiceProvider;
use MazewpMpf\Support\Access;

/**
 * @since 1.0.0
 */
class RouteServiceProvider extends ServiceProvider
{
    public const NAMESPACE = 'mazewp-mpf/v1';

    /** Route files and the capability each requires. */
    public const FILES = ['routes/api.php' => Access::VIEW, 'routes/manage.php' => Access::MANAGE];

    public function boot(): void
    {
        add_action('rest_api_init', function (): void {
            $this->router()->registerRestRoutes();
        });
    }

    public function router(): Router
    {
        $this->app->bind(Authenticate::class, static fn (): Authenticate => new Authenticate(Access::VIEW));
        $router = new Router($this->app);
        $router->setApiNamespace(self::NAMESPACE);
        $router->setDefaultCapability(Access::MANAGE);
        $router->aliasMiddleware('auth', Authenticate::class);

        foreach (self::FILES as $file => $capability) {
            $routes = dirname(__DIR__, 2) . '/' . $file;
            $router->middleware('auth')->can($capability)->group(function (Router $r) use ($routes): void {
                $router = $r;
                require $routes;
            });
        }

        return $router;
    }
}
