<?php

declare(strict_types=1);

namespace WPZylos\Framework\Routing;

use WPZylos\Framework\Core\Contracts\ApplicationInterface;
use WPZylos\Framework\Core\ServiceProvider;

/**
 * Routing service provider.
 *
 * Registers Router, RestRouter, AjaxRouter, WPAdapter, and dispatchers.
 *
 * @package WPZylos\Framework\Routing
 */
class RoutingServiceProvider extends ServiceProvider
{
    /**
     * {@inheritDoc}
     */
    public function register(ApplicationInterface $app): void
    {
        parent::register($app);

        // Frontend Router
        $this->singleton(Router::class, fn() => new Router());
        $this->singleton('router', fn() => $this->make(Router::class));

        // WordPress Rewrite Adapter
        $this->singleton(WPAdapter::class, fn() => new WPAdapter($app->context()));

        // Frontend Route Dispatcher
        $this->singleton(RouteDispatcher::class, function () use ($app) {
            return new RouteDispatcher(
                $this->make(Router::class),
                $app->container(),
                $app->context()
            );
        });

        // REST API Router
        $this->singleton(RestRouter::class, function () use ($app) {
            $slug = $app->context()->slug();
            return new RestRouter($slug, 'v1');
        });
        $this->singleton('rest', fn() => $this->make(RestRouter::class));

        // REST API Dispatcher
        $this->singleton(RestDispatcher::class, function () use ($app) {
            return new RestDispatcher(
                $this->make(RestRouter::class),
                $app->container()
            );
        });

        // AJAX Router
        $this->singleton(AjaxRouter::class, function () use ($app) {
            return new AjaxRouter(
                $app->context(),
                $app->container()
            );
        });
        $this->singleton('ajax', fn() => $this->make(AjaxRouter::class));
    }

    /**
     * {@inheritDoc}
     *
     * @throws \Psr\Container\ContainerExceptionInterface
     * @throws \Psr\Container\NotFoundExceptionInterface|\JsonException
     */
    public function boot(ApplicationInterface $app): void
    {
        // Load routes
        $this->loadWebRoutes($app);
        $this->loadApiRoutes($app);
        $this->loadAjaxRoutes($app);

        // Register dispatch hooks
        $this->make(RouteDispatcher::class)->registerHook();
        $this->make(RestDispatcher::class)->registerHook();
        $this->make(AjaxRouter::class)->registerHook();
    }

    /**
     * Load frontend route definitions.
     *
     * @param ApplicationInterface $app Application instance
     * @return void
     */
    private function loadWebRoutes(ApplicationInterface $app): void
    {
        $routesPath = $app->context()->path('routes/web.php');

        if (file_exists($routesPath)) {
            $router = $this->make(Router::class);
            $callback = require $routesPath;

            if (is_callable($callback)) {
                $callback($router);
            }
        }
    }

    /**
     * Load REST API route definitions.
     *
     * @param ApplicationInterface $app Application instance
     * @return void
     */
    private function loadApiRoutes(ApplicationInterface $app): void
    {
        $routesPath = $app->context()->path('routes/api.php');

        if (file_exists($routesPath)) {
            $router = $this->make(RestRouter::class);
            $callback = require $routesPath;

            if (is_callable($callback)) {
                $callback($router);
            }
        }
    }

    /**
     * Load AJAX route definitions.
     *
     * @param ApplicationInterface $app Application instance
     * @return void
     */
    private function loadAjaxRoutes(ApplicationInterface $app): void
    {
        $routesPath = $app->context()->path('routes/ajax.php');

        if (file_exists($routesPath)) {
            $router = $this->make(AjaxRouter::class);
            $callback = require $routesPath;

            if (is_callable($callback)) {
                $callback($router);
            }
        }
    }
}
