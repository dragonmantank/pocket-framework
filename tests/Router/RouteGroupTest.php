<?php

declare(strict_types=1);

namespace PocketFramework\Framework\Tests\Router;

use PHPUnit\Framework\TestCase;
use PocketFramework\Framework\Router\RouteGroup;

class RouteGroupTest extends TestCase
{
    public function testRouteGroupConstructor(): void
    {
        $routeGroup = new RouteGroup('/api');

        $this->assertSame('/api', $routeGroup->routeBase);
    }

    public function testRouteGroupAsAttribute(): void
    {
        $reflection = new \ReflectionClass(RouteGroup::class);
        $attributes = $reflection->getAttributes();

        $this->assertCount(1, $attributes);
        $this->assertSame(\Attribute::class, $attributes[0]->getName());
    }

    public function testRouteGroupCanBeUsedOnClass(): void
    {
        $testClass = new #[RouteGroup('/api/v1')]
        class {
        };

        $reflection = new \ReflectionClass($testClass);
        $attributes = $reflection->getAttributes(RouteGroup::class);

        $this->assertCount(1, $attributes);
        $instance = $attributes[0]->newInstance();
        $this->assertSame('/api/v1', $instance->routeBase);
    }

    public function testRouteGroupWithEmptyString(): void
    {
        $routeGroup = new RouteGroup('');

        $this->assertSame('', $routeGroup->routeBase);
    }

    public function testRouteGroupWithTrailingSlash(): void
    {
        $routeGroup = new RouteGroup('/api/');

        $this->assertSame('/api/', $routeGroup->routeBase);
    }
}
