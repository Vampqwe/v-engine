<?php

declare(strict_types=1);

namespace Tests\Unit;

use DI\Container;
use Invoker\Invoker;
use PHPUnit\Framework\TestCase;
use VEngine\System\Config\Config;
use VEngine\System\Http\Request;
use VEngine\System\Http\Response;
use VEngine\System\Http\ResponseInterface;
use VEngine\System\Map\Map;
use VEngine\System\Router\MethodNotAllowedException;
use VEngine\System\Router\Router;

final class RouterDispatchTest extends TestCase
{
    public function testDispatchesRoutesFromTheMatchingHttpMethodIndex(): void
    {
        $router = new Router(new Container(), new Invoker());
        for ($index = 0; $index < 50; $index++) {
            $router->post('/route-' . $index, static fn() => Response::html('wrong method'));
        }
        $router->get('/target', static fn() => Response::html('matched'));

        $request = new Request(
            new Map(),
            new Config(dirname(__DIR__, 2), new Map()),
            ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/target'],
            [],
            [],
            '',
        );

        self::assertSame('matched', $this->capture($router->dispatch($request)));
    }

    public function testCompiledRoutesAreAddedToTheMethodIndex(): void
    {
        $source = new Router(new Container(), new Invoker());
        $source->get('/compiled', [CompiledRouteHandler::class, 'handle']);
        $compiled = $source->exportCompiled();
        self::assertNotNull($compiled);

        $router = new Router(new Container(), new Invoker());
        $router->loadCompiled($compiled);
        $request = new Request(
            new Map(),
            new Config(dirname(__DIR__, 2), new Map()),
            ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/compiled'],
            [],
            [],
            '',
        );

        self::assertSame('compiled', $this->capture($router->dispatch($request)));
    }

    public function testHeadFallsBackToGetAndSuppressesTheResponseBody(): void
    {
        $router = new Router(new Container(), new Invoker());
        $router->get('/target', static fn() => Response::html('body'));

        $response = $router->dispatch($this->makeRequest('HEAD', '/target'));

        self::assertSame('', $this->capture($response));
    }

    public function testUnsupportedMethodReportsAllowedMethods(): void
    {
        $router = new Router(new Container(), new Invoker());
        $router->get('/target', static fn() => Response::html('get'));
        $router->post('/target', static fn() => Response::html('post'));

        try {
            $router->dispatch($this->makeRequest('PUT', '/target'));
            self::fail('Unsupported method should raise a 405 exception.');
        } catch (MethodNotAllowedException $exception) {
            self::assertSame(405, $exception->getStatusCode());
            self::assertSame(['GET', 'HEAD', 'POST'], $exception->allowedMethods());
        }
    }

    public function testGetRedirectsTrailingSlashAndPreservesQueryString(): void
    {
        $router = new Router(new Container(), new Invoker());

        $response = $router->dispatch($this->makeRequest('GET', '/target/?q=one'));

        ob_start();
        try {
            $response->send();
            self::assertSame(308, http_response_code());
            self::assertSame('', (string) ob_get_contents());
        } finally {
            ob_end_clean();
        }
        $headers = new \ReflectionProperty(Response::class, 'headers');
        self::assertSame('/target?q=one', $headers->getValue($response)['Location']);
    }

    public function testPostRedirectsTrailingSlashToCanonicalUrl(): void
    {
        $router = new Router(new Container(), new Invoker());
        $response = $router->dispatch($this->makeRequest('POST', '/target/'));

        $headers = new \ReflectionProperty(Response::class, 'headers');
        ob_start();
        try {
            $response->send();
            self::assertSame(308, http_response_code());
        } finally {
            ob_end_clean();
            http_response_code(200);
        }
        self::assertSame('/target', $headers->getValue($response)['Location']);
    }

    private function makeRequest(string $method, string $uri): Request
    {
        return new Request(
            new Map(),
            new Config(dirname(__DIR__, 2), new Map()),
            ['REQUEST_METHOD' => $method, 'REQUEST_URI' => $uri],
            [],
            [],
            '',
        );
    }

    private function capture(ResponseInterface $response): string
    {
        ob_start();
        try {
            $response->send();
            return (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }
}

final class CompiledRouteHandler
{
    public static function handle(): Response
    {
        return Response::html('compiled');
    }
}
