<?php

declare(strict_types=1);

namespace PocketFramework\Framework\Tests;

use FastRoute\Dispatcher;
use PHPUnit\Framework\TestCase;
use PocketFramework\Framework\Application;
use Psr\Container\ContainerInterface;
use Psr\Http\Server\MiddlewareInterface;
use Laminas\Diactoros\Response\TextResponse;
use Laminas\Diactoros\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class ApplicationTest extends TestCase
{
    private Dispatcher $dispatcher;
    private ContainerInterface $container;

    protected function setUp(): void
    {
        $this->dispatcher = $this->createMock(Dispatcher::class);
        $this->container = $this->createMock(ContainerInterface::class);
    }

    public function testConstructor(): void
    {
        $app = new Application($this->dispatcher, $this->container);
        $this->assertInstanceOf(Application::class, $app);
        $this->assertInstanceOf(RequestHandlerInterface::class, $app);
    }

    public function testAddMiddleware(): void
    {
        $app = new Application($this->dispatcher, $this->container);
        $middleware = $this->createMock(MiddlewareInterface::class);

        $app->addMiddleware($middleware);

        // The middleware is added internally, we can't directly test it
        // but we can verify it doesn't throw an exception
        $this->assertInstanceOf(Application::class, $app);
    }

    public function testHandleReturnsResponse(): void
    {
        $request = new ServerRequest();
        $expectedResponse = new TextResponse('test response');

        $this->dispatcher->method('dispatch')
            ->willReturn([Dispatcher::NOT_FOUND]);

        $app = new Application($this->dispatcher, $this->container);
        $response = $app->handle($request);

        $this->assertInstanceOf(ResponseInterface::class, $response);
    }

    public function testHandleWithMiddleware(): void
    {
        $request = new ServerRequest();
        $middlewareResponse = new TextResponse('middleware response');

        $this->dispatcher->method('dispatch')
            ->willReturn([Dispatcher::NOT_FOUND]);

        $middleware = $this->createMock(MiddlewareInterface::class);
        $middleware->expects($this->once())
            ->method('process')
            ->with(
                $this->isInstanceOf(ServerRequestInterface::class),
                $this->isInstanceOf(RequestHandlerInterface::class)
            )
            ->willReturn($middlewareResponse);

        $app = new Application($this->dispatcher, $this->container);
        $app->addMiddleware($middleware);

        $response = $app->handle($request);

        $this->assertSame($middlewareResponse, $response);
    }

    public function testHandleWithMultipleMiddleware(): void
    {
        $request = new ServerRequest();
        $finalResponse = new TextResponse('final response');

        $this->dispatcher->method('dispatch')
            ->willReturn([Dispatcher::NOT_FOUND]);

        $middleware1 = $this->createMock(MiddlewareInterface::class);
        $middleware2 = $this->createMock(MiddlewareInterface::class);

        $middleware1->expects($this->once())
            ->method('process')
            ->willReturnCallback(function ($req, $handler) {
                return $handler->handle($req);
            });

        $middleware2->expects($this->once())
            ->method('process')
            ->willReturn($finalResponse);

        $app = new Application($this->dispatcher, $this->container);
        $app->addMiddleware($middleware1);
        $app->addMiddleware($middleware2);

        $response = $app->handle($request);

        $this->assertSame($finalResponse, $response);
    }

    public function testHandleProcessesRouteWhenNoMiddleware(): void
    {
        $request = new ServerRequest([], [], '/', 'GET');

        // Mock a route that returns NOT_FOUND
        $this->dispatcher->expects($this->once())
            ->method('dispatch')
            ->with('GET', '/')
            ->willReturn([Dispatcher::NOT_FOUND]);

        $app = new Application($this->dispatcher, $this->container);
        $response = $app->handle($request);

        $this->assertInstanceOf(ResponseInterface::class, $response);
        $this->assertSame(404, $response->getStatusCode());
    }

    public function testMultipleAddMiddlewareCalls(): void
    {
        $app = new Application($this->dispatcher, $this->container);
        
        $middleware1 = $this->createMock(MiddlewareInterface::class);
        $middleware2 = $this->createMock(MiddlewareInterface::class);
        $middleware3 = $this->createMock(MiddlewareInterface::class);

        $app->addMiddleware($middleware1);
        $app->addMiddleware($middleware2);
        $app->addMiddleware($middleware3);

        // Verify no exceptions are thrown
        $this->assertInstanceOf(Application::class, $app);
    }
}
