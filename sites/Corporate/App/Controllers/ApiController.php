<?php

declare(strict_types=1);

namespace Sites\Corporate\App\Controllers;

use App\Controllers\AbstractController;
use VEngine\System\Config\ConfigInterface;
use VEngine\System\DataBase\DataBaseException;
use VEngine\System\DataBase\DataBaseInterface;
use VEngine\System\Http\ResponseInterface;
use VEngine\System\Module\ModuleRegistry;
use VEngine\System\Redis\RedisHealthCheckInterface;
use VEngine\System\Redis\RedisException;
use VEngine\System\Router\RouterInterface;
use VEngine\System\TimeDate\TimeDateInterface;
use VEngine\System\View\ViewInterface;

final class ApiController extends AbstractController
{
    public function __construct(
        RouterInterface $router,
        ViewInterface $view,
        private readonly TimeDateInterface $timeDate,
        private readonly DataBaseInterface $database,
        private readonly ConfigInterface $config,
        private readonly RedisHealthCheckInterface $redis,
        private readonly ModuleRegistry $modules,
    ) {
        parent::__construct($router, $view);
    }

    public function health(): ResponseInterface
    {
        return $this->json([
            'status' => 'ok',
            'engine' => 'V-engine',
            'time'   => $this->timeDate->now(),
        ])->withHeader('Cache-Control', 'public, max-age=30');
    }

    public function ready(): ResponseInterface
    {
        try {
            if ($this->database->query('SELECT 1')->fetchColumn() === false) {
                $response = $this->json(['status' => 'unavailable'], 503);
                return $response->withHeader('Cache-Control', 'no-store');
            }
            if ($this->modules->has('Admin')) {
                $adminTable = $this->database->query(
                    "SELECT COUNT(*) FROM information_schema.tables
                     WHERE table_schema = DATABASE() AND table_name = 'admin_users'",
                )->fetchColumn();
                if ((int) $adminTable !== 1) {
                    return $this->json(['status' => 'unavailable'], 503)
                        ->withHeader('Cache-Control', 'no-store');
                }
            }

            if ($this->redisIsRequired() && !$this->redis->ping()) {
                return $this->json(['status' => 'unavailable'], 503)
                    ->withHeader('Cache-Control', 'no-store');
            }
        } catch (DataBaseException|RedisException|\RedisException) {
            return $this->json(['status' => 'unavailable'], 503)
                ->withHeader('Cache-Control', 'no-store');
        }

        return $this->json(['status' => 'ready'])
            ->withHeader('Cache-Control', 'no-store');
    }

    public function profile(): ResponseInterface
    {
        return $this->json([
            'message' => 'Доступ разрешен',
        ])->withHeader('Cache-Control', 'no-store');
    }

    private function redisIsRequired(): bool
    {
        return $this->config->get('session', 'driver', 'file') === 'redis'
            || $this->config->get('cache', 'driver', 'file') === 'redis'
            || $this->config->get('rate-limit', 'driver', 'file') === 'redis'
            || $this->config->get('queue', 'driver', 'file') === 'redis';
    }
}
