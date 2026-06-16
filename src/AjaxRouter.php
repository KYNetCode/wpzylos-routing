<?php

declare(strict_types=1);

namespace WPZylos\Framework\Routing;

use Psr\Container\ContainerInterface;
use Throwable;
use WPZylos\Framework\Core\Contracts\ContextInterface;

/**
 * WordPress AJAX router.
 *
 * Provides a fluent API for registering WordPress AJAX endpoints
 * with automatic nonce verification and JSON response handling.
 *
 * @package WPZylos\Framework\Routing
 */
class AjaxRouter
{
    /**
     * @var ContextInterface Plugin context
     */
    private ContextInterface $context;

    /**
     * @var ContainerInterface DI container
     */
    private ContainerInterface $container;

    /**
     * @var AjaxRoute[] Registered routes
     */
    private array $routes = [];

    /**
     * @var string[] Current group middleware
     */
    private array $groupMiddleware = [];

    /**
     * Create a new AJAX router.
     *
     * @param ContextInterface $context Plugin context for prefixing
     * @param ContainerInterface $container DI container
     */
    public function __construct(ContextInterface $context, ContainerInterface $container)
    {
        $this->context = $context;
        $this->container = $container;
    }

    /**
     * Register a public AJAX action (accessible without a login).
     *
     * @param string $action Action name (without prefix)
     * @param callable|array<int, string|object> $handler Handler
     * @return AjaxRoute
     */
    public function public(string $action, callable|array $handler): AjaxRoute
    {
        return $this->addRoute($action, $handler, true);
    }

    /**
     * Register a private AJAX action (requires login).
     *
     * @param string $action Action name (without prefix)
     * @param callable|array<int, string|object> $handler Handler
     * @return AjaxRoute
     */
    public function private(string $action, callable|array $handler): AjaxRoute
    {
        return $this->addRoute($action, $handler, false);
    }

    /**
     * Create a route group with shared middleware.
     *
     * @param array<string, mixed> $attributes Group attributes (middleware)
     * @param callable $callback Callback receiving AjaxRouter instance
     * @return static
     */
    public function group(array $attributes, callable $callback): static
    {
        $previousMiddleware = $this->groupMiddleware;

        if (isset($attributes['middleware'])) {
            $middleware = (array) $attributes['middleware'];
            $this->groupMiddleware = array_merge($this->groupMiddleware, $middleware);
        }

        $callback($this);

        $this->groupMiddleware = $previousMiddleware;

        return $this;
    }

    /**
     * Add a route.
     *
     * @param string $action Action name
     * @param callable|array<int, string|object> $handler Handler
     * @param bool $public Public access
     * @return AjaxRoute
     */
    private function addRoute(string $action, callable|array $handler, bool $public): AjaxRoute
    {
        $route = new AjaxRoute($action, $handler, $public);

        if (!empty($this->groupMiddleware)) {
            $route->middleware($this->groupMiddleware);
        }

        $this->routes[] = $route;

        return $route;
    }

    /**
     * Get all registered routes.
     *
     * @return AjaxRoute[]
     */
    public function getRoutes(): array
    {
        return $this->routes;
    }

    /**
     * Register all routes with WordPress.
     *
     * @return void
     */
    public function register(): void
    {
        foreach ($this->routes as $route) {
            $this->registerRoute($route);
        }
    }

    /**
     * Register a single route with WordPress.
     *
     * @param AjaxRoute $route Route to register
     * @return void
     */
    private function registerRoute(AjaxRoute $route): void
    {
        $prefixedAction = $this->context->prefix() . $route->getAction();
        $callback = fn() => $this->handleRequest($route);

        // Register for logged-in users
        add_action('wp_ajax_' . $prefixedAction, $callback);

        // Register for non-logged-in users if public
        if ($route->isPublic()) {
            add_action('wp_ajax_nopriv_' . $prefixedAction, $callback);
        }
    }

    /**
     * Handle an AJAX request.
     *
     * @param AjaxRoute $route Route definition
     * @return void
     */
    private function handleRequest(AjaxRoute $route): void
    {
        try {
            // Verify nonce if enabled
            if ($route->shouldVerifyNonce()) {
                $nonceAction = $this->context->prefix() . $route->getNonceAction();
                // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
                $nonce = $_REQUEST['_wpnonce'] ?? '';

                if (!wp_verify_nonce($nonce, $nonceAction)) {
                    wp_send_json_error(['message' => 'Invalid nonce'], 403);
                }
            }

            // Run middleware and get a response
            $response = $this->runMiddlewareStack(
                $route->getMiddleware(),
                fn() => $this->callHandler($route)
            );

            // Send JSON response
            if (is_array($response) && isset($response['success'])) {
                wp_send_json($response);
            } else {
                wp_send_json_success($response);
            }
        } catch (Throwable $e) {
            wp_send_json_error(['message' => $e->getMessage()], 500);
        }
    }

    /**
     * Run middleware stack.
     *
     * @param string[] $middleware Middleware class names
     * @param callable $core Core handler
     *
     * @return mixed
     * @throws \Psr\Container\ContainerExceptionInterface
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    private function runMiddlewareStack(array $middleware, callable $core): mixed
    {
        $runner = $core;

        foreach (array_reverse($middleware) as $middlewareClass) {
            $runner = function ($request = null) use ($middlewareClass, $runner) {
                return $this->container->get($middlewareClass)->handle($request, $runner);
            };
        }

        return $runner();
    }

    /**
     * Call the route handler.
     *
     * @param AjaxRoute $route Route definition
     *
     * @return mixed
     * @throws \Psr\Container\ContainerExceptionInterface
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    private function callHandler(AjaxRoute $route): mixed
    {
        $handler = $route->getHandler();

        // Array handler [Controller::class, 'method']
        if (is_array($handler)) {
            [$class, $method] = $handler;

            $controller = is_string($class)
                ? $this->container->get($class)
                : $class;

            return $controller->$method();
        }

        // Callable handler
        return $handler();
    }

    /**
     * Register the router hook.
     *
     * @return void
     */
    public function registerHook(): void
    {
        add_action('init', function () {
            $this->register();
        });
    }

    /**
     * Generate the AJAX URL for an action.
     *
     * @param string $action Action name (without prefix)
     * @return string
     */
    public function url(string $action): string
    {
        return admin_url('admin-ajax.php') . '?action=' . $this->context->prefix() . $action;
    }

    /**
     * Generate a nonce field for an action.
     *
     * @param string $action Action name (without prefix)
     * @return string HTML nonce field
     */
    public function nonceField(string $action): string
    {
        return wp_nonce_field($this->context->prefix() . $action, '_wpnonce', true, false);
    }

    /**
     * Generate nonce value for an action.
     *
     * @param string $action Action name (without prefix)
     * @return string Nonce value
     */
    public function nonce(string $action): string
    {
        return wp_create_nonce($this->context->prefix() . $action);
    }
}
