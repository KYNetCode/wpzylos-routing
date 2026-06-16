<?php

declare(strict_types=1);

namespace WPZylos\Framework\Routing;

/**
 * WordPress REST API router.
 *
 * Provides a fluent API for registering WordPress REST API endpoints
 * with support for route groups, middleware, and permissions.
 *
 * @package WPZylos\Framework\Routing
 */
class RestRouter
{
    /**
     * @var string REST API namespace
     */
    private string $namespace;

    /**
     * @var string API version
     */
    private string $version;

    /**
     * @var RestRoute[] Registered routes
     */
    private array $routes = [];

    /**
     * @var string Current group prefix
     */
    private string $groupPrefix = '';

    /**
     * @var string[] Current group middleware
     */
    private array $groupMiddleware = [];

    /**
     * Create a new REST router.
     *
     * @param string $namespace Plugin namespace (e.g., 'my-plugin')
     * @param string $version API version (e.g., 'v1')
     */
    public function __construct(string $namespace, string $version = 'v1')
    {
        $this->namespace = $namespace;
        $this->version = $version;
    }

    /**
     * Get the full namespace including a version.
     *
     * @return string
     */
    public function getNamespace(): string
    {
        return $this->namespace . '/' . $this->version;
    }

    /**
     * Register a GET route.
     *
     * @param string $pattern URL pattern
     * @param callable|array<int, string|object> $handler Route handler
     * @return RestRoute
     */
    public function get(string $pattern, callable|array $handler): RestRoute
    {
        return $this->addRoute('GET', $pattern, $handler);
    }

    /**
     * Register a POST route.
     *
     * @param string $pattern URL pattern
     * @param callable|array<int, string|object> $handler Route handler
     * @return RestRoute
     */
    public function post(string $pattern, callable|array $handler): RestRoute
    {
        return $this->addRoute('POST', $pattern, $handler);
    }

    /**
     * Register a PUT route.
     *
     * @param string $pattern URL pattern
     * @param callable|array<int, string|object> $handler Route handler
     * @return RestRoute
     */
    public function put(string $pattern, callable|array $handler): RestRoute
    {
        return $this->addRoute('PUT', $pattern, $handler);
    }

    /**
     * Register a PATCH route.
     *
     * @param string $pattern URL pattern
     * @param callable|array<int, string|object> $handler Route handler
     * @return RestRoute
     */
    public function patch(string $pattern, callable|array $handler): RestRoute
    {
        return $this->addRoute('PATCH', $pattern, $handler);
    }

    /**
     * Register a DELETE route.
     *
     * @param string $pattern URL pattern
     * @param callable|array<int, string|object> $handler Route handler
     * @return RestRoute
     */
    public function delete(string $pattern, callable|array $handler): RestRoute
    {
        return $this->addRoute('DELETE', $pattern, $handler);
    }

    /**
     * Register route for multiple methods.
     *
     * @param string[] $methods HTTP methods
     * @param string $pattern URL pattern
     * @param callable|array<int, string|object> $handler Route handler
     * @return RestRoute
     */
    public function match(array $methods, string $pattern, callable|array $handler): RestRoute
    {
        $route = null;
        foreach ($methods as $method) {
            $route = $this->addRoute($method, $pattern, $handler);
        }

        return $route;
    }

    /**
     * Create a route group with shared attributes.
     *
     * @param array<string, mixed> $attributes Group attributes (prefix, middleware)
     * @param callable $callback Callback receiving RestRouter instance
     * @return static
     */
    public function group(array $attributes, callable $callback): static
    {
        // Save the current state
        $previousPrefix = $this->groupPrefix;
        $previousMiddleware = $this->groupMiddleware;

        // Apply group attributes
        if (isset($attributes['prefix'])) {
            $this->groupPrefix .= '/' . trim($attributes['prefix'], '/');
        }

        if (isset($attributes['middleware'])) {
            $middleware = (array) $attributes['middleware'];
            $this->groupMiddleware = array_merge($this->groupMiddleware, $middleware);
        }

        // Execute callback
        $callback($this);

        // Restore state
        $this->groupPrefix = $previousPrefix;
        $this->groupMiddleware = $previousMiddleware;

        return $this;
    }

    /**
     * Add a route.
     *
     * @param string $method HTTP method
     * @param string $pattern URL pattern
     * @param callable|array<int, string|object> $handler Route handler
     * @return RestRoute
     */
    private function addRoute(string $method, string $pattern, callable|array $handler): RestRoute
    {
        // Apply group prefix
        $fullPattern = $this->groupPrefix . '/' . ltrim($pattern, '/');
        $fullPattern = '/' . ltrim($fullPattern, '/');

        $route = new RestRoute($method, $fullPattern, $handler);

        // Apply group middleware
        if (!empty($this->groupMiddleware)) {
            $route->middleware($this->groupMiddleware);
        }

        $this->routes[] = $route;

        return $route;
    }

    /**
     * Get all registered routes.
     *
     * @return RestRoute[]
     */
    public function getRoutes(): array
    {
        return $this->routes;
    }

    /**
     * Resource route helper - creates standard CRUD routes.
     *
     * @param string $name Resource name (e.g., 'users')
     * @param string $controller Controller class name
     * @param array<string> $only Limit to specific actions
     * @return static
     */
    public function resource(string $name, string $controller, array $only = []): static
    {
        $actions = [
            'index' => ['GET', "/$name"],
            'store' => ['POST', "/$name"],
            'show' => ['GET', "/$name/{id}"],
            'update' => ['PUT', "/$name/{id}"],
            'destroy' => ['DELETE', "/$name/{id}"],
        ];

        if (!empty($only)) {
            $actions = array_intersect_key($actions, array_flip($only));
        }

        foreach ($actions as $action => [$method, $pattern]) {
            $this->addRoute($method, $pattern, [$controller, $action]);
        }

        return $this;
    }
}
