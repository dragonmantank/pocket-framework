<?php

declare(strict_types=1);

namespace PocketFramework\Framework\Tests\Router\Middleware;

use PHPUnit\Framework\TestCase;
use PocketFramework\Framework\Router\Middleware\ProcessController;
use Laminas\Diactoros\Response\TextResponse;
use Laminas\Diactoros\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class ProcessControllerTest extends TestCase
{
    public function testHandleInvokesController(): void
    {
        $request = new ServerRequest();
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

        $processController = new ProcessController($controller, []);
        $response = $processController->handle($request);

        $this->assertSame($expectedResponse, $response);
    }

    public function testHandlePassesVarsToController(): void
    {
        $request = new ServerRequest();
        $vars = ['id' => 123, 'slug' => 'test-slug'];

        $capturedVars = null;
        $controller = function (ServerRequestInterface $request, $id, $slug) use (&$capturedVars) {
            $capturedVars = ['id' => $id, 'slug' => $slug];
            return new TextResponse('response');
        };

        $processController = new ProcessController($controller, $vars);
        $processController->handle($request);

        $this->assertSame($vars, $capturedVars);
    }

    public function testHandleWithNoVars(): void
    {
        $request = new ServerRequest();
        $expectedResponse = new TextResponse('no vars');

        $controller = function (ServerRequestInterface $request) use ($expectedResponse) {
            return $expectedResponse;
        };

        $processController = new ProcessController($controller, []);
        $response = $processController->handle($request);

        $this->assertSame($expectedResponse, $response);
    }

    public function testHandleWithMultipleVars(): void
    {
        $request = new ServerRequest();
        $vars = ['param1', 'param2', 'param3'];
        $receivedParams = [];

        $controller = function (ServerRequestInterface $request, ...$params) use (&$receivedParams) {
            $receivedParams = $params;
            return new TextResponse('response');
        };

        $processController = new ProcessController($controller, $vars);
        $processController->handle($request);

        $this->assertSame($vars, $receivedParams);
    }
}
