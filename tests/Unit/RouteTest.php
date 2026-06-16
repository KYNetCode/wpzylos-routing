<?php

defined('ABSPATH') || exit;

declare(strict_types=1);

namespace WPZylos\Framework\Routing\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WPZylos\Framework\Routing\Route;
use WPZylos\Framework\Routing\MatchedRoute;

/**
 * Tests for Route and MatchedRoute classes.
 */
class RouteTest extends TestCase
{
    public function testRouteConstructor(): void
    {
        $route = new Route('GET', '/users', fn() => 'list');

        $this->assertSame('GET', $route->getMethod());
        $this->assertSame('/users', $route->getPattern());
        $this->assertIsCallable($route->getHandler());
    }

    public function testRouteMethodIsUppercased(): void
    {
        $route = new Route('post', '/users', fn() => 'create');
        $this->assertSame('POST', $route->getMethod());
    }

    public function testRouteName(): void
    {
        $route = new Route('GET', '/users', fn() => 'list');
        $result = $route->name('users.index');

        $this->assertSame('users.index', $route->getName());
        $this->assertSame($route, $result); // fluent
    }

    public function testRouteMiddleware(): void
    {
        $route = new Route('GET', '/admin', fn() => 'admin');
        $result = $route->middleware('auth');

        $this->assertContains('auth', $route->getMiddleware());
        $this->assertSame($route, $result); // fluent
    }

    public function testRouteMiddlewareAcceptsArray(): void
    {
        $route = new Route('GET', '/admin', fn() => 'admin');
        $route->middleware(['auth', 'nonce']);

        $this->assertContains('auth', $route->getMiddleware());
        $this->assertContains('nonce', $route->getMiddleware());
    }

    public function testRoutePrefix(): void
    {
        $route = new Route('GET', '/users', fn() => 'list');
        $route->setPrefix('/api/v1');

        $this->assertSame('/api/v1/users', $route->getPattern());
        $this->assertSame('/users', $route->getRawPattern());
    }

    public function testRouteParameters(): void
    {
        $route = new Route('GET', '/users/{id}', fn() => 'show');
        $route->setParameters(['id' => 42]);

        $this->assertSame(['id' => 42], $route->getParameters());
        $this->assertSame(42, $route->parameter('id'));
        $this->assertNull($route->parameter('missing'));
        $this->assertSame('default', $route->parameter('missing', 'default'));
    }

    public function testRouteConstraints(): void
    {
        $route = new Route('GET', '/users/{id}', fn() => 'show');
        $result = $route->where('id', '[0-9]+');

        $this->assertSame(['id' => '[0-9]+'], $route->getConstraints());
        $this->assertSame($route, $result); // fluent
    }

    // --- MatchedRoute ---

    public function testMatchedRouteWrapsRoute(): void
    {
        $route = new Route('GET', '/users/{id}', fn() => 'show');
        $route->middleware('auth');
        $matched = new MatchedRoute($route, ['id' => '5']);

        $this->assertSame($route, $matched->getRoute());
        $this->assertSame(['id' => '5'], $matched->getParameters());
        $this->assertSame('5', $matched->parameter('id'));
        $this->assertContains('auth', $matched->getMiddleware());
        $this->assertIsCallable($matched->getHandler());
    }

    public function testMatchedRouteParameterDefault(): void
    {
        $route = new Route('GET', '/test', fn() => null);
        $matched = new MatchedRoute($route, []);

        $this->assertNull($matched->parameter('missing'));
        $this->assertSame('default', $matched->parameter('missing', 'default'));
    }
}
