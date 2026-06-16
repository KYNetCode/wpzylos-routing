<?php

declare(strict_types=1);

namespace WPZylos\Framework\Routing;

/**
 * Minimal router for activation context.
 *
 * Used during plugin activation to register rewrite rules without
 * booting the full container/provider stack.
 *
 * @package WPZylos\Framework\Routing
 */
class MinimalRouter
{
    /**
     * @var Route[] Collected routes
     */
    private array $routes = [];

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
     * Register a route for any method.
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
     * Create a route group.
     *
     * Simplified version that only supports prefix.
     *
     * @param array<string, mixed> $attributes Group attributes
     * @param callable $callback Callback receiving router
     * @return static
     */
    public function group(array $attributes, callable $callback): static
    {
        // Apply prefix if defined
        $prefix = $attributes['prefix'] ?? '';

        // Store current routes count to apply prefix to new routes
        $countBefore = count($this->routes);

        $callback($this);

        // Apply prefix to newly added routes
        if ($prefix !== '') {
            $countAfter = count($this->routes);
            for ($i = $countBefore; $i < $countAfter; $i++) {
                $this->routes[$i]->setPrefix($prefix);
            }
        }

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
        $this->routes[] = $route;
        return $route;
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
}
