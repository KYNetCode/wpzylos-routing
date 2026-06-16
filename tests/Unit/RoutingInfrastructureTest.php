<?php

defined('ABSPATH') || exit;

declare(strict_types=1);

namespace WPZylos\Framework\Routing\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WPZylos\Framework\Routing\AjaxRoute;
use WPZylos\Framework\Routing\AjaxRouter;
use WPZylos\Framework\Routing\MinimalRouter;
use WPZylos\Framework\Routing\RestDispatcher;
use WPZylos\Framework\Routing\RestRoute;
use WPZylos\Framework\Routing\RestRouter;
use WPZylos\Framework\Routing\RouteDispatcher;
use WPZylos\Framework\Routing\Router;
use WPZylos\Framework\Routing\RoutingServiceProvider;
use WPZylos\Framework\Routing\WPAdapter;

/**
 * Tests for routing infrastructure classes.
 */
class RoutingInfrastructureTest extends TestCase
{
    public function testRouterClassExists(): void
    {
        $this->assertTrue(class_exists(Router::class));
    }

    public function testMinimalRouterClassExists(): void
    {
        $this->assertTrue(class_exists(MinimalRouter::class));
    }

    public function testAjaxRouteClassExists(): void
    {
        $this->assertTrue(class_exists(AjaxRoute::class));
    }

    public function testAjaxRouterClassExists(): void
    {
        $this->assertTrue(class_exists(AjaxRouter::class));
    }

    public function testRestRouteClassExists(): void
    {
        $this->assertTrue(class_exists(RestRoute::class));
    }

    public function testRestRouterClassExists(): void
    {
        $this->assertTrue(class_exists(RestRouter::class));
    }

    public function testRestDispatcherClassExists(): void
    {
        $this->assertTrue(class_exists(RestDispatcher::class));
    }

    public function testRouteDispatcherClassExists(): void
    {
        $this->assertTrue(class_exists(RouteDispatcher::class));
    }

    public function testWPAdapterClassExists(): void
    {
        $this->assertTrue(class_exists(WPAdapter::class));
    }

    public function testRoutingServiceProviderIsInstantiable(): void
    {
        $provider = new RoutingServiceProvider();
        $this->assertInstanceOf(RoutingServiceProvider::class, $provider);
    }
}
