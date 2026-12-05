<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Sites\Corporate\App\Controllers\ApiController;
use VEngine\System\Config\ConfigInterface;
use VEngine\System\DataBase\DataBaseException;
use VEngine\System\DataBase\DataBaseInterface;
use VEngine\System\Module\ModuleRegistry;
use VEngine\System\Redis\RedisHealthCheckInterface;
use VEngine\System\Router\RouterInterface;
use VEngine\System\TimeDate\TimeDateInterface;
use VEngine\System\View\ViewInterface;

final class ApiControllerTest extends TestCase
{
    public function testReadinessReturnsUnavailableWhenDatabaseCheckFails(): void
    {
        $database = $this->createMock(DataBaseInterface::class);
        $database->method('query')->willThrowException(new DataBaseException('unavailable'));

        $config = $this->createMock(ConfigInterface::class);
        $config->method('get')->willReturn('file');

        $controller = new ApiController(
            $this->createMock(RouterInterface::class),
            $this->createMock(ViewInterface::class),
            $this->createMock(TimeDateInterface::class),
            $database,
            $config,
            $this->createMock(RedisHealthCheckInterface::class),
            new ModuleRegistry(
                dirname(__DIR__, 2) . '/modules',
                dirname(__DIR__, 2) . '/sites/Corporate/config/modules.php',
            ),
        );

        $initialOutputBufferLevel = ob_get_level();
        $previousStatus = http_response_code();
        ob_start();
        try {
            $controller->ready()->send();
            $body = ob_get_clean();

            self::assertSame(503, http_response_code());
            self::assertSame('{"status":"unavailable"}', $body);
        } finally {
            while (ob_get_level() > $initialOutputBufferLevel) {
                ob_end_clean();
            }
            if ($previousStatus !== false) {
                http_response_code($previousStatus);
            }
        }
    }

    public function testReadinessReturnsUnavailableForNativeRedisException(): void
    {
        if (!class_exists(\RedisException::class)) {
            self::markTestSkipped('Requires ext-redis.');
        }

        $statement = $this->createMock(\PDOStatement::class);
        $statement->method('fetchColumn')->willReturnOnConsecutiveCalls(1, 1);
        $database = $this->createMock(DataBaseInterface::class);
        $database->expects(self::exactly(2))->method('query')->willReturn($statement);

        $config = $this->createMock(ConfigInterface::class);
        $config->method('get')->willReturnCallback(
            static fn(string $file, string $key, mixed $default = null): mixed
                => $file === 'session' && $key === 'driver' ? 'redis' : $default,
        );
        $redis = $this->createMock(RedisHealthCheckInterface::class);
        $redis->expects(self::once())
            ->method('ping')
            ->willThrowException(new \RedisException('unavailable'));

        $controller = new ApiController(
            $this->createMock(RouterInterface::class),
            $this->createMock(ViewInterface::class),
            $this->createMock(TimeDateInterface::class),
            $database,
            $config,
            $redis,
            new ModuleRegistry(
                dirname(__DIR__, 2) . '/modules',
                dirname(__DIR__, 2) . '/sites/Corporate/config/modules.php',
            ),
        );

        $initialOutputBufferLevel = ob_get_level();
        $previousStatus = http_response_code();
        ob_start();
        try {
            $controller->ready()->send();
            $body = ob_get_clean();

            self::assertSame(503, http_response_code());
            self::assertSame('{"status":"unavailable"}', $body);
        } finally {
            while (ob_get_level() > $initialOutputBufferLevel) {
                ob_end_clean();
            }
            if ($previousStatus !== false) {
                http_response_code($previousStatus);
            }
        }
    }
}
