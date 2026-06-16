<?php

declare(strict_types=1);

namespace WPZylos\Framework\Routing;

use FastRoute\DataGenerator\GroupCountBased;
use FastRoute\Dispatcher;
use FastRoute\Dispatcher\GroupCountBased as GroupCountBasedDispatcher;
use FastRoute\RouteCollector;
use FastRoute\RouteParser\Std;
use InvalidArgumentException;

/**
 * Router using FastRoute.
 *
 * Provides a fluent API for defining routes and dispatches requests
 * using the FastRoute library.
 *
 * @package WPZylos\Framework\Routing
 */
class Router
{
    /**
     * @var Route[] Registered routes
     */
    private array $routes = [];

    /**
     * @var array<string, Route> Named routes
     */
    private array $namedRoutes = [];

    /**
     * @var string|null Current route group prefix
     */
    private ?string $currentPrefix = null;

    /**
     * @var string[] Current group middleware
     */
    private array $currentMiddleware = [];

    /**
     * @var Dispatcher|null FastRoute dispatcher
     */
    private ?Dispatcher $dispatcher = null;

    /**
     * Register a GET route.
     *
     * @param string $pattern URL pattern
     * @param callable|array<int, string|object> $handler Route handler
     * @return Route
     */
    public function get(string $pattern, callable|array $handler): Route
    {
        return $this->addRoute('GET', $pattern, $handler);
    }

    /**
     * Register a POST route.
     *
     * @param string $pattern URL pattern
     * @param callable|array<int, string|object> $handler Route handler
     * @return Route
     */
    public function post(string $pattern, callable|array $handler): Route
    {
        return $this->addRoute('POST', $pattern, $handler);
    }

    /**
     * Register a PUT route.
     *
     * @param string $pattern URL pattern
     * @param callable|array<int, string|object> $handler Route handler
     * @return Route
     */
    public function put(string $pattern, callable|array $handler): Route
    {
        return $this->addRoute('PUT', $pattern, $handler);
    }

    /**
     * Register a PATCH route.
     *
     * @param string $pattern URL pattern
     * @param callable|array<int, string|object> $handler Route handler
     * @return Route
     */
    public function patch(string $pattern, callable|array $handler): Route
    {
        return $this->addRoute('PATCH', $pattern, $handler);
    }

    /**
     * Register a DELETE route.
     *
     * @param string $pattern URL pattern
     * @param callable|array<int, string|object> $handler Route handler
     * @return Route
     */
    public function delete(string $pattern, callable|array $handler): Route
    {
        return $this->addRoute('DELETE', $pattern, $handler);
    }

    /**
     * Register route for multiple methods.
     *
     * @param string[] $methods HTTP methods
     * @param string $pattern URL pattern
     * @param callable|array<int, string|object> $handler Route handler
     * @return Route
     */
    public function match(array $methods, string $pattern, callable|array $handler): Route
    {
        $route = null;

        foreach ($methods as $method) {
            $route = $this->addRoute($method, $pattern, $handler);
        }

        return $route;
    }

    /**
     * Register a route for any HTTP method.
     *
     * @param string $pattern URL pattern
     * @param callable|array<int, string|object> $handler Route handler
     * @return Route
     */
    public function any(string $pattern, callable|array $handler): Route
    {
        return $this->match(['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], $pattern, $handler);
    }

    /**
     * Create a route group with shared attributes.
     *
     * @param array<string, mixed> $attributes Group attributes (prefix, middleware)
     * @param callable $callback Callback receiving Router instance
     * @return static
     */
    public function group(array $attributes, callable $callback): static
    {
        $previousPrefix = $this->currentPrefix;
        $previousMiddleware = $this->currentMiddleware;

        // Apply group prefix
        if (isset($attributes['prefix'])) {
            $this->currentPrefix = ($this->currentPrefix ?? '') . $attributes['prefix'];
        }

        // Apply group middleware
        if (isset($attributes['middleware'])) {
            $this->currentMiddleware = array_merge(
                $this->currentMiddleware,
                (array) $attributes['middleware']
            );
        }

        $callback($this);

        // Restore previous state
        $this->currentPrefix = $previousPrefix;
        $this->currentMiddleware = $previousMiddleware;

        return $this;
    }

    /**
     * Add a route.
     *
     * @param string $method HTTP method
     * @param string $pattern URL pattern
     * @param callable|array<int, string|object> $handler Route handler
     * @return Route
     */
    private function addRoute(string $method, string $pattern, callable|array $handler): Route
    {
        $route = new Route($method, $pattern, $handler);

        if ($this->currentPrefix !== null) {
            $route->setPrefix($this->currentPrefix);
        }

        if (!empty($this->currentMiddleware)) {
            $route->middleware($this->currentMiddleware);
        }

        $this->routes[] = $route;
        $this->dispatcher = null; // Clear cached dispatcher

        return $route;
    }

    /**
     * Register a named route.
     *
     * @param Route $route Route to register
     * @return void
     */
    public function registerNamedRoute(Route $route): void
    {
        if ($route->getName() !== null) {
            $this->namedRoutes[$route->getName()] = $route;
        }
    }

    /**
     * Get a route by name.
     *
     * @param string $name Route name
     * @return Route|null
     */
    public function getRoute(string $name): ?Route
    {
        return $this->namedRoutes[$name] ?? null;
    }

    /**
     * Generate URL for a named route.
     *
     * @param string $name Route name
     * @param array<string, mixed> $parameters URL parameters
     * @return string
     * @throws \InvalidArgumentException If route not found
     */
    public function url(string $name, array $parameters = []): string
    {
        $route = $this->getRoute($name);

        if ($route === null) {
            throw new InvalidArgumentException(
                sprintf('Route "%s" not found.', $name)
            );
        }

        $pattern = $route->getPattern();

        // Replace route parameters
        foreach ($parameters as $key => $value) {
            $pattern = preg_replace(
                '/\{' . preg_quote($key, '/') . '(?::[^}]+)?\}/',
                (string) $value,
                $pattern
            );
        }

        return home_url($pattern);
    }

    /**
     * Dispatch a request.
     *
     * @param string $method HTTP method
     * @param string $uri Request URI
     * @return MatchedRoute|null
     */
    public function dispatch(string $method, string $uri): ?MatchedRoute
    {
        $dispatcher = $this->getDispatcher();
        $routeInfo = $dispatcher->dispatch($method, $uri);

        switch ($routeInfo[0]) {
            case Dispatcher::FOUND:
                [, $route, $parameters] = $routeInfo;

                $route->setParameters($parameters);

                return new MatchedRoute($route, $parameters);

            case Dispatcher::METHOD_NOT_ALLOWED:
                // Could throw or return a special response
                return null;

            case Dispatcher::NOT_FOUND:
            default:
                return null;
        }
    }

    /**
     * Get all registered routes.
     *
     * @return Route[]
     */
    public function getRoutes(): array
    {
        return $this->routes;
    }

    /**
     * Build and cache FastRoute dispatcher.
     *
     * @return Dispatcher
     */
    private function getDispatcher(): Dispatcher
    {
        if ($this->dispatcher === null) {
            $collector = new RouteCollector(new Std(), new GroupCountBased());

            foreach ($this->routes as $route) {
                $collector->addRoute(
                    $route->getMethod(),
                    $route->getPattern(),
                    $route
                );

                // Register named routes
                $this->registerNamedRoute($route);
            }

            $this->dispatcher = new GroupCountBasedDispatcher($collector->getData());
        }

        return $this->dispatcher;
    }
}
