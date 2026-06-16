<?php

declare(strict_types=1);

namespace WPZylos\Framework\Routing;

use Psr\Container\ContainerInterface;
use WPZylos\Framework\Core\Contracts\ContextInterface;

/**
 * Route dispatcher with a middleware pipeline.
 *
 * Handles route matching, middleware execution, and response dispatch.
 * Includes gating to prevent dispatch in inappropriate contexts.
 *
 * @package WPZylos\Framework\Routing
 */
class RouteDispatcher
{
    /**
     * @var Router Route collection
     */
    private Router $router;

    /**
     * @var ContainerInterface DI container
     */
    private ContainerInterface $container;

    /**
     * @var ContextInterface Plugin context
     */
    private ContextInterface $context;

    /**
     * Create dispatcher.
     *
     * @param Router $router Router instance
     * @param ContainerInterface $container DI container
     * @param ContextInterface $context Plugin context
     */
    public function __construct(
        Router $router,
        ContainerInterface $container,
        ContextInterface $context
    ) {
        $this->router = $router;
        $this->container = $container;
        $this->context = $context;
    }

    /**
     * Check if dispatch should run in the current context.
     *
     * Prevents interference with admin, cron, REST, AJAX, XMLRPC.
     *
     * @return bool True if dispatch is allowed
     */
    public function shouldDispatch(): bool
    {
        // Skip admin context
        if (is_admin()) {
            return false;
        }

        // Skip cron
        if (wp_doing_cron()) {
            return false;
        }

        // Skip AJAX
        if (wp_doing_ajax()) {
            return false;
        }

        // Skip REST API
        if (defined('REST_REQUEST') && constant('REST_REQUEST')) {
            return false;
        }

        // Skip XMLRPC
        if (defined('XMLRPC_REQUEST') && constant('XMLRPC_REQUEST')) {
            return false;
        }

        // Allow plugins/themes to disable
        $hookName = $this->context->hook('should_dispatch');
        return (bool) apply_filters($hookName, true, $this);
    }

    /**
     * Dispatch the current request.
     *
     * @return bool True if the route was handled
     * @throws \JsonException
     * @throws \Psr\Container\ContainerExceptionInterface
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    public function dispatch(): bool
    {
        if (!$this->shouldDispatch()) {
            return false;
        }

        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri = $this->getRequestUri();

        $matched = $this->router->dispatch($method, $uri);

        if ($matched === null) {
            return false;
        }

        // Run middleware and handle
        $response = $this->runMiddlewareStack(
            $matched->getMiddleware(),
            fn() => $this->callHandler($matched)
        );

        // Send a response if returned
        if ($response !== null) {
            $this->sendResponse($response);
        }

        return true;
    }

    /**
     * Get the request URI for routing.
     *
     * @return string
     */
    private function getRequestUri(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';

        // Remove query string
        if (($pos = strpos($uri, '?')) !== false) {
            $uri = substr($uri, 0, $pos);
        }

        // Parse relative to WordPress
        $homeUrl = home_url();
        $homePath = wp_parse_url($homeUrl, PHP_URL_PATH) ?? '';

        if ($homePath !== '' && str_starts_with($uri, $homePath)) {
            $uri = substr($uri, strlen($homePath));
        }

        return '/' . ltrim($uri, '/');
    }

    /**
     * Run middleware stack.
     *
     * @param string[] $middleware Middleware class names
     * @param callable $core Core handler (final callback)
     *
     * @return mixed Response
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
     * @param MatchedRoute $matched Matched route
     *
     * @return mixed Handler result
     * @throws \Psr\Container\ContainerExceptionInterface
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    private function callHandler(MatchedRoute $matched): mixed
    {
        $handler = $matched->getHandler();
        $parameters = $matched->getParameters();

        // Array handler [Controller::class, 'method']
        if (is_array($handler)) {
            [$class, $method] = $handler;

            // Resolve controller from container
            $controller = is_string($class)
                ? $this->container->get($class)
                : $class;

            return $controller->$method(...array_values($parameters));
        }

        // Callable handler
        return $handler(...array_values($parameters));
    }

    /**
     * Send a response to a client.
     *
     * @param mixed $response Response to send
     *
     * @return void
     * @throws \JsonException
     */
    private function sendResponse(mixed $response): void
    {
        // If it's a Response object with send method
        if (is_object($response) && method_exists($response, 'send')) {
            $response->send();
            exit;
        }

        // If it's a string, output directly
        if (is_string($response)) {
            echo $response;
            exit;
        }

        // If it's an array or object, output as JSON
        if (is_array($response) || is_object($response)) {
            header('Content-Type: application/json');
            echo json_encode($response, JSON_THROW_ON_ERROR);
            exit;
        }
    }

    /**
     * Register dispatch on the template_redirect hook.
     *
     * @return void
     * @throws \JsonException
     * @throws \Psr\Container\ContainerExceptionInterface
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    public function registerHook(): void
    {
        add_action('template_redirect', function () {
            $this->dispatch();
        }, 1);
    }
}
