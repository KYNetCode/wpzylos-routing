<?php

declare(strict_types=1);

namespace WPZylos\Framework\Routing;

/**
 * Route definition.
 *
 * Represents a single route in the application.
 *
 * @package WPZylos\Framework\Routing
 */
class Route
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
     * @var string|null Route group prefix
     */
    private ?string $prefix = null;

    /**
     * @var array<string, mixed> Route parameters
     */
    private array $parameters = [];

    /**
     * @var array<string, string> Route parameter constraints
     */
    private array $constraints = [];

    /**
     * Create a new route.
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
        return ($this->prefix ?? '') . $this->pattern;
    }

    /**
     * Get a raw pattern without a prefix.
     *
     * @return string
     */
    public function getRawPattern(): string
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
     * Set route prefix.
     *
     * @param string $prefix URL prefix
     * @return static
     */
    public function setPrefix(string $prefix): static
    {
        $this->prefix = $prefix;
        return $this;
    }

    /**
     * Set route parameters (from URI matching).
     *
     * @param array<string, mixed> $parameters Route parameters
     * @return static
     */
    public function setParameters(array $parameters): static
    {
        $this->parameters = $parameters;
        return $this;
    }

    /**
     * Get route parameters.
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
     * Add a parameter constraint.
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
}
