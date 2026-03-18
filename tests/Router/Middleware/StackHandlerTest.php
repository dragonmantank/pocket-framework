<?php

declare(strict_types=1);

namespace PocketFramework\Framework\Tests\Router\Middleware;

use PHPUnit\Framework\TestCase;
use PocketFramework\Framework\Router\Middleware\StackHandler;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Laminas\Diactoros\Response\TextResponse;
use Laminas\Diactoros\ServerRequest;

class StackHandlerTest extends TestCase
{
    public function testHandleWithEmptyStackCallsFallbackHandler(): void
    {
        $request = new ServerRequest();
        $expectedResponse = new TextResponse('fallback');

        $fallbackHandler = $this->createMock(RequestHandlerInterface::class);
        $fallbackHandler->expects($this->once())
            ->method('handle')
            ->with($request)
            ->willReturn($expectedResponse);

        $stackHandler = new StackHandler($fallbackHandler);
        $response = $stackHandler->handle($request);

        $this->assertSame($expectedResponse, $response);
    }

    public function testAddMiddleware(): void
    {
        $fallbackHandler = $this->createMock(RequestHandlerInterface::class);
        $middleware = $this->createMock(MiddlewareInterface::class);

        $stackHandler = new StackHandler($fallbackHandler);
        $stackHandler->add($middleware);

        // We can't directly test the internal stack, but we can verify it doesn't throw
        $this->assertInstanceOf(StackHandler::class, $stackHandler);
    }

    public function testHandleWithSingleMiddleware(): void
    {
        $request = new ServerRequest();
        $expectedResponse = new TextResponse('middleware response');

        $fallbackHandler = $this->createMock(RequestHandlerInterface::class);
        $fallbackHandler->expects($this->never())
            ->method('handle');

        $middleware = $this->createMock(MiddlewareInterface::class);
        $middleware->expects($this->once())
            ->method('process')
            ->with($request, $this->isInstanceOf(RequestHandlerInterface::class))
            ->willReturn($expectedResponse);

        $stackHandler = new StackHandler($fallbackHandler);
        $stackHandler->add($middleware);
        $response = $stackHandler->handle($request);

        $this->assertSame($expectedResponse, $response);
    }

    public function testHandleWithMultipleMiddleware(): void
    {
        $request = new ServerRequest();
        $finalResponse = new TextResponse('final');

        $fallbackHandler = $this->createMock(RequestHandlerInterface::class);

        $middleware1 = $this->createMock(MiddlewareInterface::class);
        $middleware2 = $this->createMock(MiddlewareInterface::class);

        // Middleware 1 should be called first and pass to next handler
        $middleware1->expects($this->once())
            ->method('process')
            ->with($request, $this->isInstanceOf(RequestHandlerInterface::class))
            ->willReturnCallback(function ($req, $handler) use ($finalResponse) {
                // Call the next handler (middleware2)
                return $handler->handle($req);
            });

        // Middleware 2 should be called second
        $middleware2->expects($this->once())
            ->method('process')
            ->with($request, $this->isInstanceOf(RequestHandlerInterface::class))
            ->willReturn($finalResponse);

        $stackHandler = new StackHandler($fallbackHandler);
        $stackHandler->add($middleware1);
        $stackHandler->add($middleware2);

        $response = $stackHandler->handle($request);

        $this->assertSame($finalResponse, $response);
    }

    public function testHandleCallsFallbackAfterAllMiddleware(): void
    {
        $request = new ServerRequest();
        $fallbackResponse = new TextResponse('fallback response');

        $fallbackHandler = $this->createMock(RequestHandlerInterface::class);
        $fallbackHandler->expects($this->once())
            ->method('handle')
            ->with($request)
            ->willReturn($fallbackResponse);

        $middleware = $this->createMock(MiddlewareInterface::class);
        $middleware->expects($this->once())
            ->method('process')
            ->with($request, $this->isInstanceOf(RequestHandlerInterface::class))
            ->willReturnCallback(function ($req, $handler) {
                // Pass through to next handler
                return $handler->handle($req);
            });

        $stackHandler = new StackHandler($fallbackHandler);
        $stackHandler->add($middleware);

        $response = $stackHandler->handle($request);

        $this->assertSame($fallbackResponse, $response);
    }

    public function testMiddlewareCanShortCircuit(): void
    {
        $request = new ServerRequest();
        $shortCircuitResponse = new TextResponse('short circuit');

        $fallbackHandler = $this->createMock(RequestHandlerInterface::class);
        $fallbackHandler->expects($this->never())
            ->method('handle');

        $middleware1 = $this->createMock(MiddlewareInterface::class);
        $middleware1->expects($this->once())
            ->method('process')
            ->willReturn($shortCircuitResponse);

        $middleware2 = $this->createMock(MiddlewareInterface::class);
        $middleware2->expects($this->never())
            ->method('process');

        $stackHandler = new StackHandler($fallbackHandler);
        $stackHandler->add($middleware1);
        $stackHandler->add($middleware2);

        $response = $stackHandler->handle($request);

        $this->assertSame($shortCircuitResponse, $response);
    }
}
