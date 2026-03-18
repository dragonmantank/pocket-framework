<?php

declare(strict_types=1);

namespace PocketFramework\Framework\Tests\Router;

use PHPUnit\Framework\TestCase;
use PocketFramework\Framework\Router\RouteInfo;

class RouteInfoTest extends TestCase
{
    public function testRouteInfoConstructorWithDefaults(): void
    {
        $routeInfo = new RouteInfo('/test');

        $this->assertSame('/test', $routeInfo->route);
        $this->assertSame(['GET'], $routeInfo->methods);
        $this->assertSame([], $routeInfo->preMiddleware);
    }

    public function testRouteInfoConstructorWithCustomMethods(): void
    {
        $routeInfo = new RouteInfo('/test', ['POST', 'PUT']);

        $this->assertSame('/test', $routeInfo->route);
        $this->assertSame(['POST', 'PUT'], $routeInfo->methods);
        $this->assertSame([], $routeInfo->preMiddleware);
    }

    public function testRouteInfoConstructorWithMiddleware(): void
    {
        $middleware = ['Middleware1', 'Middleware2'];
        $routeInfo = new RouteInfo('/test', ['GET'], $middleware);

        $this->assertSame('/test', $routeInfo->route);
        $this->assertSame(['GET'], $routeInfo->methods);
        $this->assertSame($middleware, $routeInfo->preMiddleware);
    }

    public function testRouteInfoAsAttribute(): void
    {
        $reflection = new \ReflectionClass(RouteInfo::class);
        $attributes = $reflection->getAttributes();

        $this->assertCount(1, $attributes);
        $this->assertSame(\Attribute::class, $attributes[0]->getName());
    }

    public function testRouteInfoCanBeUsedOnClass(): void
    {
        $testClass = new #[RouteInfo('/class-route')]
        class {
        };

        $reflection = new \ReflectionClass($testClass);
        $attributes = $reflection->getAttributes(RouteInfo::class);

        $this->assertCount(1, $attributes);
        $instance = $attributes[0]->newInstance();
        $this->assertSame('/class-route', $instance->route);
    }

    public function testRouteInfoCanBeUsedOnMethod(): void
    {
        $testClass = new class {
            #[RouteInfo('/method-route', ['POST'])]
            public function testMethod(): void
            {
            }
        };

        $reflection = new \ReflectionMethod($testClass, 'testMethod');
        $attributes = $reflection->getAttributes(RouteInfo::class);

        $this->assertCount(1, $attributes);
        $instance = $attributes[0]->newInstance();
        $this->assertSame('/method-route', $instance->route);
        $this->assertSame(['POST'], $instance->methods);
    }
}
