<?php

declare(strict_types=1);

namespace PocketFramework\Framework\Tests\Router\Middleware;

use PHPUnit\Framework\TestCase;
use PocketFramework\Framework\Router\Middleware\ProcessMethod;
use Laminas\Diactoros\Response\TextResponse;
use Laminas\Diactoros\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class ProcessMethodTest extends TestCase
{
    public function testHandleInvokesControllerMethod(): void
    {
        $request = new ServerRequest();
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

        $processMethod = new ProcessMethod($controller, 'testMethod', []);
        $response = $processMethod->handle($request);

        $this->assertSame($expectedResponse, $response);
    }

    public function testHandlePassesVarsToMethod(): void
    {
        $request = new ServerRequest();
        $vars = ['id' => 456, 'name' => 'test-name'];

        $controller = new class {
            public array $receivedVars = [];

            public function testMethod(ServerRequestInterface $request, $id, $name): ResponseInterface
            {
                $this->receivedVars = ['id' => $id, 'name' => $name];
                return new TextResponse('response');
            }
        };

        $processMethod = new ProcessMethod($controller, 'testMethod', $vars);
        $processMethod->handle($request);

        $this->assertSame($vars, $controller->receivedVars);
    }

    public function testHandleWithNoVars(): void
    {
        $request = new ServerRequest();
        $expectedResponse = new TextResponse('no vars method');

        $controller = new class($expectedResponse) {
            public function __construct(private ResponseInterface $response)
            {
            }

            public function noVarsMethod(ServerRequestInterface $request): ResponseInterface
            {
                return $this->response;
            }
        };

        $processMethod = new ProcessMethod($controller, 'noVarsMethod', []);
        $response = $processMethod->handle($request);

        $this->assertSame($expectedResponse, $response);
    }

    public function testHandleWithMultipleVars(): void
    {
        $request = new ServerRequest();
        $vars = ['value1', 'value2', 'value3'];

        $controller = new class {
            public array $params = [];

            public function multiVarMethod(ServerRequestInterface $request, ...$args): ResponseInterface
            {
                $this->params = $args;
                return new TextResponse('multi var response');
            }
        };

        $processMethod = new ProcessMethod($controller, 'multiVarMethod', $vars);
        $processMethod->handle($request);

        $this->assertSame($vars, $controller->params);
    }

    public function testHandleWithDifferentMethodNames(): void
    {
        $request = new ServerRequest();

        $controller = new class {
            public function methodOne(ServerRequestInterface $request): ResponseInterface
            {
                return new TextResponse('method one');
            }

            public function methodTwo(ServerRequestInterface $request): ResponseInterface
            {
                return new TextResponse('method two');
            }
        };

        $processMethod1 = new ProcessMethod($controller, 'methodOne', []);
        $response1 = $processMethod1->handle($request);

        $processMethod2 = new ProcessMethod($controller, 'methodTwo', []);
        $response2 = $processMethod2->handle($request);

        $this->assertSame('method one', (string) $response1->getBody());
        $this->assertSame('method two', (string) $response2->getBody());
    }
}
