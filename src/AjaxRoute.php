<?php

declare(strict_types=1);

namespace WPZylos\Framework\Routing;

/**
 * AJAX route definition.
 *
 * Represents a single WordPress AJAX action endpoint.
 *
 * @package WPZylos\Framework\Routing
 */
class AjaxRoute
{
    /**
     * @var string Action name (without prefix)
     */
    private string $action;

    /**
     * @var callable|array<int, string|object> Handler
     */
    private mixed $handler;

    /**
     * @var bool Whether the route is public (accessible to non-logged-in users)
     */
    private bool $public;

    /**
     * @var string[] Middleware stack
     */
    private array $middleware = [];

    /**
     * @var bool Whether to verify nonce automatically
     */
    private bool $verifyNonce = true;

    /**
     * @var string|null Nonce action name
     */
    private ?string $nonceAction = null;

    /**
     * Create a new AJAX route.
     *
     * @param string $action Action name
     * @param callable|array<int, string|object> $handler Route handler
     * @param bool $public Whether accessible without a login
     */
    public function __construct(string $action, callable|array $handler, bool $public = false)
    {
        $this->action = $action;
        $this->handler = $handler;
        $this->public = $public;
    }

    /**
     * Get action name.
     *
     * @return string
     */
    public function getAction(): string
    {
        return $this->action;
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
     * Check if the route is public.
     *
     * @return bool
     */
    public function isPublic(): bool
    {
        return $this->public;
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
     * Disable nonce verification.
     *
     * @return static
     */
    public function withoutNonce(): static
    {
        $this->verifyNonce = false;
        return $this;
    }

    /**
     * Set a custom nonce action name.
     *
     * @param string $action Nonce action name
     * @return static
     */
    public function nonce(string $action): static
    {
        $this->nonceAction = $action;
        return $this;
    }

    /**
     * Check if nonce verification is enabled.
     *
     * @return bool
     */
    public function shouldVerifyNonce(): bool
    {
        return $this->verifyNonce;
    }

    /**
     * Get nonce action name.
     *
     * @return string
     */
    public function getNonceAction(): string
    {
        return $this->nonceAction ?? $this->action;
    }
}
