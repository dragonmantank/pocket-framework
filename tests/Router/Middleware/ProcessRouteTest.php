<?php

declare(strict_types=1);

namespace PocketFramework\Framework\Tests\Router\Middleware;

use FastRoute\Dispatcher;
use PHPUnit\Framework\TestCase;
use PocketFramework\Framework\Router\Middleware\ProcessRoute;
use PocketFramework\Framework\Router\RouteInfo;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Laminas\Diactoros\Response\TextResponse;
use Laminas\Diactoros\ServerRequest;

class ProcessRouteTest extends TestCase
{
    private Dispatcher $dispatcher;
    private ContainerInterface $container;
    private ProcessRoute $processRoute;

    protected function setUp(): void
    {
        $this->dispatcher = $this->createMock(Dispatcher::class);
        $this->container = $this->createMock(ContainerInterface::class);
        $this->processRoute = new ProcessRoute($this->dispatcher, $this->container);
    }

    public function testHandleReturns404WhenRouteNotFound(): void
    {
        $request = new ServerRequest([], [], '/not-found', 'GET');

        $this->dispatcher->expects($this->once())
            ->method('dispatch')
            ->with('GET', '/not-found')
            ->willReturn([Dispatcher::NOT_FOUND]);

        $response = $this->processRoute->handle($request);

        $this->assertSame(404, $response->getStatusCode());
    }

    public function testHandleReturns405WhenMethodNotAllowed(): void
    {
        $request = new ServerRequest([], [], '/test', 'POST');
        $allowedMethods = ['GET', 'PUT'];

        $this->dispatcher->expects($this->once())
            ->method('dispatch')
            ->with('POST', '/test')
            ->willReturn([Dispatcher::METHOD_NOT_ALLOWED, $allowedMethods]);

        $response = $this->processRoute->handle($request);

        $this->assertSame(405, $response->getStatusCode());
        $this->assertSame('GET, PUT', (string) $response->getBody());
    }

    public function testHandleInvokesInvokableController(): void
    {
        $request = new ServerRequest([], [], '/test', 'GET');
        $expectedResponse = new TextResponse('controller response');

        $controller = new class($expectedResponse) {
            public function __construct(private ResponseInterface $response)
            {
            }

            public function __invoke(ServerRequestInterface $request): ResponseInterface
            {
                return $this->response;
            }
        };

        $this->dispatcher->expects($this->once())
            ->method('dispatch')
            ->with('GET', '/test')
            ->willReturn([Dispatcher::FOUND, get_class($controller), []]);

        $this->container->expects($this->once())
            ->method('get')
            ->with(get_class($controller))
            ->willReturn($controller);

        $response = $this->processRoute->handle($request);

        $this->assertSame($expectedResponse, $response);
    }

    public function testHandleInvokesControllerWithMethod(): void
    {
        $request = new ServerRequest([], [], '/test', 'GET');
        $expectedResponse = new TextResponse('method response');

        $controller = new class($expectedResponse) {
            public function __construct(private ResponseInterface $response)
            {
            }

            public function testMethod(ServerRequestInterface $request): ResponseInterface
            {
                return $this->response;
            }
        };

        $controllerClass = get_class($controller);
        $handler = $controllerClass . '::testMethod';

        $this->dispatcher->expects($this->once())
            ->method('dispatch')
            ->with('GET', '/test')
            ->willReturn([Dispatcher::FOUND, $handler, []]);

        $this->container->expects($this->once())
            ->method('get')
            ->with($controllerClass)
            ->willReturn($controller);

        $response = $this->processRoute->handle($request);

        $this->assertSame($expectedResponse, $response);
    }

    public function testHandlePassesRouteVariablesToController(): void
    {
        $request = new ServerRequest([], [], '/users/123', 'GET');
        $vars = ['id' => '123'];

        $controller = new class {
            public ?string $receivedId = null;

            public function __invoke(ServerRequestInterface $request, string $id): ResponseInterface
            {
                $this->receivedId = $id;
                return new TextResponse('response');
            }
        };

        $this->dispatcher->expects($this->once())
            ->method('dispatch')
            ->with('GET', '/users/123')
            ->willReturn([Dispatcher::FOUND, get_class($controller), $vars]);

        $this->container->expects($this->once())
            ->method('get')
            ->willReturn($controller);

        $this->processRoute->handle($request);

        $this->assertSame('123', $controller->receivedId);
    }

    public function testHandlePassesVariablesToControllerMethod(): void
    {
        $request = new ServerRequest([], [], '/posts/456/edit', 'GET');
        $vars = ['id' => '456'];

        $controller = new class {
            public ?string $receivedId = null;

            public function edit(ServerRequestInterface $request, string $id): ResponseInterface
            {
                $this->receivedId = $id;
                return new TextResponse('edit response');
            }
        };

        $controllerClass = get_class($controller);
        $handler = $controllerClass . '::edit';

        $this->dispatcher->expects($this->once())
            ->method('dispatch')
            ->with('GET', '/posts/456/edit')
            ->willReturn([Dispatcher::FOUND, $handler, $vars]);

        $this->container->expects($this->once())
            ->method('get')
            ->willReturn($controller);

        $this->processRoute->handle($request);

        $this->assertSame('456', $controller->receivedId);
    }

    public function testHandleWithClassLevelPreMiddleware(): void
    {
        $request = new ServerRequest([], [], '/protected', 'GET');
        $middlewareResponse = new TextResponse('middleware modified');

        $middleware = $this->createMock(MiddlewareInterface::class);
        $middleware->expects($this->once())
            ->method('process')
            ->willReturn($middlewareResponse);

        $controller = new #[RouteInfo('/protected', preMiddleware: ['TestMiddleware'])] class {
            public function __invoke(ServerRequestInterface $request): ResponseInterface
            {
                return new TextResponse('controller response');
            }
        };

        $this->dispatcher->expects($this->once())
            ->method('dispatch')
            ->willReturn([Dispatcher::FOUND, get_class($controller), []]);

        $this->container->expects($this->exactly(2))
            ->method('get')
            ->willReturnCallback(function ($id) use ($controller, $middleware) {
                if ($id === get_class($controller)) {
                    return $controller;
                }
                return $middleware;
            });

        $response = $this->processRoute->handle($request);

        $this->assertSame($middlewareResponse, $response);
    }

    public function testHandleWithMethodLevelPreMiddleware(): void
    {
        $request = new ServerRequest([], [], '/method-protected', 'GET');
        $middlewareResponse = new TextResponse('method middleware');

        $middleware = $this->createMock(MiddlewareInterface::class);
        $middleware->expects($this->once())
            ->method('process')
            ->willReturn($middlewareResponse);

        $controller = new class {
            #[RouteInfo('/method-protected', preMiddleware: ['MethodMiddleware'])]
            public function protectedMethod(ServerRequestInterface $request): ResponseInterface
            {
                return new TextResponse('method response');
            }
        };

        $controllerClass = get_class($controller);
        $handler = $controllerClass . '::protectedMethod';

        $this->dispatcher->expects($this->once())
            ->method('dispatch')
            ->willReturn([Dispatcher::FOUND, $handler, []]);

        $this->container->expects($this->exactly(2))
            ->method('get')
            ->willReturnCallback(function ($id) use ($controller, $middleware) {
                if ($id === get_class($controller)) {
                    return $controller;
                }
                return $middleware;
            });

        $response = $this->processRoute->handle($request);

        $this->assertSame($middlewareResponse, $response);
    }

    public function testHandleWithMultipleVars(): void
    {
        $request = new ServerRequest([], [], '/api/users/123/posts/456', 'GET');
        $vars = ['userId' => '123', 'postId' => '456'];

        $controller = new class {
            public ?string $userId = null;
            public ?string $postId = null;

            public function show(ServerRequestInterface $request, string $userId, string $postId): ResponseInterface
            {
                $this->userId = $userId;
                $this->postId = $postId;
                return new TextResponse('response');
            }
        };

        $controllerClass = get_class($controller);
        $handler = $controllerClass . '::show';

        $this->dispatcher->expects($this->once())
            ->method('dispatch')
            ->willReturn([Dispatcher::FOUND, $handler, $vars]);

        $this->container->expects($this->once())
            ->method('get')
            ->willReturn($controller);

        $this->processRoute->handle($request);

        $this->assertSame('123', $controller->userId);
        $this->assertSame('456', $controller->postId);
    }

    public function testHandleWithPreMiddlewareInstance(): void
    {
        $request = new ServerRequest([], [], '/with-instance', 'GET');

        $controller = new class {
            public function __invoke(ServerRequestInterface $request): ResponseInterface
            {
                return new TextResponse('controller');
            }
        };

        $this->dispatcher->expects($this->once())
            ->method('dispatch')
            ->willReturn([Dispatcher::FOUND, get_class($controller), []]);

        $this->container->expects($this->once())
            ->method('get')
            ->with(get_class($controller))
            ->willReturn($controller);

        $response = $this->processRoute->handle($request);

        $this->assertSame('controller', (string) $response->getBody());
    }
}
