<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class InfrastructureConfigTest extends TestCase
{
    public function testDatabaseAndRedisSettingsAreReadFromEnvironment(): void
    {
        $keys = [
            'DB_HOST',
            'DB_PORT',
            'DB_PASS',
            'DB_CONNECT_TIMEOUT',
            'DB_TLS',
            'DB_TLS_CA',
            'DB_TLS_CERT',
            'DB_TLS_KEY',
            'REDIS_TIMEOUT',
            'REDIS_CONNECT_TIMEOUT',
            'REDIS_TLS',
            'REDIS_TLS_CA',
            'REDIS_TLS_CERT',
            'REDIS_TLS_KEY',
        ];
        $previous = [];
        foreach ($keys as $key) {
            $previous[$key] = [
                'envExists'    => array_key_exists($key, $_ENV),
                'envValue'     => $_ENV[$key] ?? null,
                'serverExists' => array_key_exists($key, $_SERVER),
                'serverValue'  => $_SERVER[$key] ?? null,
            ];
            unset($_ENV[$key], $_SERVER[$key]);
        }

        $_ENV['DB_HOST'] = 'database.internal';
        $_ENV['DB_PORT'] = '3307';
        $_ENV['DB_PASS'] = 'test-only-password';
        $_ENV['DB_CONNECT_TIMEOUT'] = '5';
        $_ENV['REDIS_TIMEOUT'] = '4.5';
        $_ENV['REDIS_CONNECT_TIMEOUT'] = '3';
        $_ENV['DB_TLS'] = 'true';
        $_ENV['REDIS_TLS'] = 'true';

        try {
            $database = require dirname(__DIR__, 2) . '/config/database.php';
            $redis = require dirname(__DIR__, 2) . '/config/redis.php';

            self::assertSame('database.internal', $database['host']);
            self::assertSame(3307, $database['port']);
            self::assertSame('test-only-password', $database['password']);
            self::assertSame(5, $database['connect_timeout']);
            self::assertTrue($database['tls']);
            self::assertSame(4.5, $redis['timeout']);
            self::assertSame(3.0, $redis['connect_timeout']);
            self::assertTrue($redis['tls']);
        } finally {
            foreach ($previous as $key => $state) {
                unset($_ENV[$key], $_SERVER[$key]);
                if ($state['envExists']) {
                    $_ENV[$key] = $state['envValue'];
                }
                if ($state['serverExists']) {
                    $_SERVER[$key] = $state['serverValue'];
                }
            }
        }
    }
}
