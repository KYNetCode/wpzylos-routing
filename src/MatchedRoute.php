<?php

declare(strict_types=1);

namespace WPZylos\Framework\Routing;

/**
 * Matched route result.
 *
 * Contains route information after successful dispatch.
 *
 * @package WPZylos\Framework\Routing
 */
class MatchedRoute
{
    /**
     * @var Route Matched route
     */
    private Route $route;

    /**
     * @var array<string, mixed> Route parameters
     */
    private array $parameters;

    /**
     * Create a matched route.
     *
     * @param Route $route Matched route
     * @param array<string, mixed> $parameters Extracted parameters
     */
    public function __construct(Route $route, array $parameters)
    {
        $this->route = $route;
        $this->parameters = $parameters;
    }

    /**
     * Get the route.
     *
     * @return Route
     */
    public function getRoute(): Route
    {
        return $this->route;
    }

    /**
     * Get handler.
     *
     * @return callable|array<int, string|object>
     */
    public function getHandler(): callable|array
    {
        return $this->route->getHandler();
    }

    /**
     * Get parameters.
     *
     * @return array<string, mixed>
     */
    public function getParameters(): array
    {
        return $this->parameters;
    }

    /**
     * Get a single parameter.
     *
     * @param string $key Parameter key
     * @param mixed $default Default value
     * @return mixed
     */
    public function parameter(string $key, mixed $default = null): mixed
    {
        return $this->parameters[$key] ?? $default;
    }

    /**
     * Get middleware stack.
     *
     * @return string[]
     */
    public function getMiddleware(): array
    {
        return $this->route->getMiddleware();
    }
}
