<?php

declare(strict_types=1);

namespace WPZylos\Framework\Routing;

use WP_REST_Server;

/**
 * REST API route definition.
 *
 * Represents a single WordPress REST API endpoint with fluent configuration
 * for permissions, arguments, and middleware.
 *
 * @package WPZylos\Framework\Routing
 */
class RestRoute
{
    /**
     * @var string HTTP method (GET, POST, etc.)
     */
    private string $method;

    /**
     * @var string Route pattern
     */
    private string $pattern;

    /**
     * @var callable|array<int, string|object> Handler
     */
    private mixed $handler;

    /**
     * @var string|null Route name
     */
    private ?string $name = null;

    /**
     * @var string[] Middleware stack
     */
    private array $middleware = [];

    /**
     * @var string|null Required capability for permission_callback
     */
    private ?string $permission = null;

    /**
     * @var callable|null Custom permission callback
     */
    private mixed $permissionCallback = null;

    /**
     * @var array<string, array<string, mixed>> Route arguments schema
     */
    private array $args = [];

    /**
     * @var array<string, string> Route parameter constraints
     */
    private array $constraints = [];

    /**
     * Create a new REST route.
     *
     * @param string $method HTTP method
     * @param string $pattern URL pattern
     * @param callable|array<int, string|object> $handler Route handler
     */
    public function __construct(string $method, string $pattern, callable|array $handler)
    {
        $this->method = strtoupper($method);
        $this->pattern = $pattern;
        $this->handler = $handler;
    }

    /**
     * Get HTTP method.
     *
     * @return string
     */
    public function getMethod(): string
    {
        return $this->method;
    }

    /**
     * Get route pattern.
     *
     * @return string
     */
    public function getPattern(): string
    {
        return $this->pattern;
    }

    /**
     * Get handler.
     *
     * @return callable|array<int, string|object>
     */
    public function getHandler(): callable|array
    {
        return $this->handler;
    }

    /**
     * Set a route name.
     *
     * @param string $name Route name
     * @return static
     */
    public function name(string $name): static
    {
        $this->name = $name;
        return $this;
    }

    /**
     * Get a route name.
     *
     * @return string|null
     */
    public function getName(): ?string
    {
        return $this->name;
    }

    /**
     * Add middleware.
     *
     * @param string|string[] $middleware Middleware class(es)
     * @return static
     */
    public function middleware(string|array $middleware): static
    {
        $this->middleware = array_merge($this->middleware, (array) $middleware);
        return $this;
    }

    /**
     * Get middleware stack.
     *
     * @return string[]
     */
    public function getMiddleware(): array
    {
        return $this->middleware;
    }

    /**
     * Set the required capability for permission check.
     *
     * @param string $capability WordPress capability (e.g., 'manage_options')
     * @return static
     */
    public function permission(string $capability): static
    {
        $this->permission = $capability;
        return $this;
    }

    /**
     * Get the required permission capability.
     *
     * @return string|null
     */
    public function getPermission(): ?string
    {
        return $this->permission;
    }

    /**
     * Set a custom permission callback.
     *
     * @param callable $callback Permission callback
     * @return static
     */
    public function setPermissionCallback(callable $callback): static
    {
        $this->permissionCallback = $callback;
        return $this;
    }

    /**
     * Get a custom permission callback.
     *
     * @return callable|null
     */
    public function getPermissionCallback(): ?callable
    {
        return $this->permissionCallback;
    }

    /**
     * Define route arguments/parameters.
     *
     * @param array<string, array<string, mixed>> $args Arguments definition
     * @return static
     */
    public function args(array $args): static
    {
        $this->args = $args;
        return $this;
    }

    /**
     * Get route arguments.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getArgs(): array
    {
        return $this->args;
    }

    /**
     * Add a parameter constraint/validation.
     *
     * @param string $key Parameter name
     * @param string $pattern Regex pattern
     * @return static
     */
    public function where(string $key, string $pattern): static
    {
        $this->constraints[$key] = $pattern;
        return $this;
    }

    /**
     * Get parameter constraints.
     *
     * @return array<string, string>
     */
    public function getConstraints(): array
    {
        return $this->constraints;
    }

    /**
     * Convert method to WordPress REST API methods constant.
     *
     * @return string
     */
    public function getWpMethod(): string
    {
        return match ($this->method) {
            'GET' => WP_REST_Server::READABLE,
            'POST' => WP_REST_Server::CREATABLE,
            'PUT', 'PATCH' => WP_REST_Server::EDITABLE,
            'DELETE' => WP_REST_Server::DELETABLE,
            default => $this->method,
        };
    }

    /**
     * Convert pattern to WordPress REST route format.
     *
     * Converts {param} to (?P<param>[^/]+) format.
     *
     * @return string
     */
    public function getWpPattern(): string
    {
        $pattern = $this->pattern;

        // Convert {param} to WordPress regex format
        $pattern = preg_replace(
            '/\{([a-zA-Z_]+)\}/',
            '(?P<$1>[^/]+)',
            $pattern
        );

        // Apply custom constraints
        foreach ($this->constraints as $key => $regex) {
            $pattern = preg_replace(
                '/\(\?P<' . $key . '>\[\^\/\]\+\)/',
                '(?P<' . $key . '>' . $regex . ')',
                $pattern
            );
        }

        return $pattern;
    }
}
