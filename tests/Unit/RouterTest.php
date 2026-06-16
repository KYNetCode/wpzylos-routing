<?php

defined('ABSPATH') || exit;

declare(strict_types=1);

namespace WPZylos\Framework\Routing\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WPZylos\Framework\Routing\Router;

/**
 * Tests for Router class.
 */
class RouterTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        $this->router = new Router();
    }

    public function testGetRegistersRoute(): void
    {
        $route = $this->router->get('/users', fn() => 'users');

        $this->assertNotNull($route);
    }

    public function testPostRegistersRoute(): void
    {
        $route = $this->router->post('/users', fn() => 'create');

        $this->assertNotNull($route);
    }

    public function testPutRegistersRoute(): void
    {
        $route = $this->router->put('/users/{id}', fn() => 'update');

        $this->assertNotNull($route);
    }

    public function testDeleteRegistersRoute(): void
    {
        $route = $this->router->delete('/users/{id}', fn() => 'delete');

        $this->assertNotNull($route);
    }

    public function testRouteSupportsMiddleware(): void
    {
        $route = $this->router->get('/admin', fn() => 'admin')
            ->middleware('auth');

        $this->assertNotNull($route);
    }

    public function testRouteSupportsWhereConstraints(): void
    {
        $route = $this->router->get('/users/{id}', fn() => 'user')
            ->where('id', '[0-9]+');

        $this->assertNotNull($route);
    }

    public function testRouteSupportsName(): void
    {
        $route = $this->router->get('/home', fn() => 'home')
            ->name('home');

        $this->assertNotNull($route);
    }
}
