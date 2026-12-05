<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use VEngine\System\Router\Route;

final class RouteTest extends TestCase
{
    public function testLiteralPunctuationIsMatchedExactly(): void
    {
        $route = new Route('GET', '/assets/{name}.json', static fn(): null => null);
        $params = [];

        self::assertTrue($route->matches('GET', '/assets/report.json', $params));
        self::assertSame(['name' => 'report'], $params);
        self::assertFalse($route->matches('GET', '/assets/reportXjson'));
    }

    public function testParameterConstraintsRemainActive(): void
    {
        $route = new Route('GET', '/users/{id:\\d+}', static fn(): null => null);

        self::assertTrue($route->matches('GET', '/users/42'));
        self::assertFalse($route->matches('GET', '/users/alice'));
    }

    public function testEncodedParameterMatchesGeneratedUriAndIsDecodedOnce(): void
    {
        $route = new Route('GET', '/hello/{name}', static fn(): null => null);
        $uri = $route->buildUri(['name' => 'John Doe']);
        $params = [];

        self::assertSame('/hello/John%20Doe', $uri);
        self::assertTrue($route->matches('GET', $uri, $params));
        self::assertSame(['name' => 'John Doe'], $params);

        self::assertTrue($route->matches('GET', '/hello/John%2520Doe', $params));
        self::assertSame(['name' => 'John%20Doe'], $params);
    }

    public function testParameterConstraintCanContainRegexDelimiter(): void
    {
        $route = new Route('GET', '/tags/{tag:[^#]+}', static fn(): null => null);

        self::assertTrue($route->matches('GET', '/tags/php'));
    }
}
