<?php

declare(strict_types=1);

namespace WPZylos\Framework\Routing;

use Psr\Container\ContainerInterface;
use Throwable;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * REST API dispatcher.
 *
 * Registers REST routes with WordPress and handles request dispatching
 * through the middleware pipeline.
 *
 * @package WPZylos\Framework\Routing
 */
class RestDispatcher
{
    /**
     * @var RestRouter REST router
     */
    private RestRouter $router;

    /**
     * @var ContainerInterface DI container
     */
    private ContainerInterface $container;

    /**
     * Create dispatcher.
     *
     * @param RestRouter $router REST router instance
     * @param ContainerInterface $container DI container
     */
    public function __construct(RestRouter $router, ContainerInterface $container)
    {
        $this->router = $router;
        $this->container = $container;
    }

    /**
     * Register all routes with WordPress REST API.
     *
     * Should be called on the 'rest_api_init' hook.
     *
     * @return void
     */
    public function register(): void
    {
        $namespace = $this->router->getNamespace();

        foreach ($this->router->getRoutes() as $route) {
            $this->registerRoute($namespace, $route);
        }
    }

    /**
     * Register a single route with WordPress.
     *
     * @param string $namespace API namespace
     * @param RestRoute $route Route to register
     * @return void
     */
    private function registerRoute(string $namespace, RestRoute $route): void
    {
        $args = [
            'methods' => $route->getWpMethod(),
            'callback' => fn(WP_REST_Request $request) => $this->handleRequest($route, $request),
            'permission_callback' => $this->buildPermissionCallback($route),
            'args' => $this->buildArgs($route),
        ];

        register_rest_route($namespace, $route->getWpPattern(), $args);
    }

    /**
     * Build the permission callback for a route.
     *
     * @param RestRoute $route Route definition
     * @return callable
     */
    private function buildPermissionCallback(RestRoute $route): callable
    {
        // Custom callback takes precedence
        if ($route->getPermissionCallback() !== null) {
            return $route->getPermissionCallback();
        }

        // Capability-based permission
        if ($route->getPermission() !== null) {
            $capability = $route->getPermission();
            return static fn() => current_user_can($capability);
        }

        // Default: allow all (public endpoint)
        return '__return_true';
    }

    /**
     * Build arguments definition for register_rest_route.
     *
     * @param RestRoute $route Route definition
     * @return array<string, array<string, mixed>>
     */
    private function buildArgs(RestRoute $route): array
    {
        $args = $route->getArgs();
        $constraints = $route->getConstraints();

        // Add validation for constrained parameters
        foreach ($constraints as $key => $pattern) {
            if (!isset($args[$key])) {
                $args[$key] = [];
            }

            $args[$key]['validate_callback'] = static function ($value) use ($pattern) {
                return (bool) preg_match('/^' . $pattern . '$/', (string) $value);
            };
        }

        return $args;
    }

    /**
     * Handle an incoming REST request.
     *
     * @param RestRoute $route Matched route
     * @param WP_REST_Request $request WordPress REST request
     * @return WP_REST_Response|WP_Error
     */
    private function handleRequest(RestRoute $route, WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        try {
            // Run middleware and get a response
            $response = $this->runMiddlewareStack(
                $route->getMiddleware(),
                fn() => $this->callHandler($route, $request)
            );

            // Convert to WP_REST_Response if needed
            if ($response instanceof WP_REST_Response) {
                return $response;
            }

            if ($response instanceof WP_Error) {
                return $response;
            }

            // Wrap array/object in response
            return new WP_REST_Response($response, 200);
        } catch (Throwable $e) {
            return new WP_Error(
                'rest_error',
                $e->getMessage(),
                ['status' => 500]
            );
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
     * @param RestRoute $route Route definition
     * @param WP_REST_Request $request WordPress REST request
     *
     * @return mixed
     * @throws \Psr\Container\ContainerExceptionInterface
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    private function callHandler(RestRoute $route, WP_REST_Request $request): mixed
    {
        $handler = $route->getHandler();

        // Array handler [Controller::class, 'method']
        if (is_array($handler)) {
            [$class, $method] = $handler;

            // Resolve controller from container
            $controller = is_string($class)
                ? $this->container->get($class)
                : $class;

            return $controller->$method($request);
        }

        // Callable handler
        return $handler($request);
    }

    /**
     * Register the dispatcher hook.
     *
     * @return void
     */
    public function registerHook(): void
    {
        add_action('rest_api_init', function () {
            $this->register();
        });
    }
}
