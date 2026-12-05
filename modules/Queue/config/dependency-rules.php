<?php

declare(strict_types=1);

use Modules\Events\Queue\ListenerJob;
use Modules\Queue\Driver\FileDriver as FileQueueDriver;
use Modules\Queue\Driver\RedisDriver as RedisQueueDriver;
use Modules\Queue\Driver\SyncDriver;
use Modules\Queue\FailedJobRepository;
use Modules\Queue\FailedJobRepositoryInterface;
use Modules\Queue\JobMetrics;
use Modules\Queue\JobRegistry;
use Modules\Queue\Middleware\JobMetricsMiddleware;
use Modules\Queue\Middleware\LoggingMiddleware;
use Modules\Queue\QueueDriverInterface;
use Modules\Queue\QueueInterface;
use Modules\Queue\QueuedQueue;
use Modules\Queue\Worker;
use Psr\Container\ContainerInterface;
use VEngine\System\Config\ConfigInterface;
use VEngine\System\Logger\LoggerInterface;
use VEngine\System\Module\ModuleRegistry;
use VEngine\System\Redis\RedisClient;
use VEngine\System\TimeDate\TimeDateInterface;

return [
    JobMetrics::class => DI\autowire(JobMetrics::class),
    FailedJobRepositoryInterface::class => static fn(ContainerInterface $c): FailedJobRepositoryInterface => new FailedJobRepository(
        $c->get('path.cache') . '/queue/failed',
    ),
    QueueDriverInterface::class => static function (ContainerInterface $c): QueueDriverInterface {
        /** @var ConfigInterface $config */
        $config = $c->get(ConfigInterface::class);
        return match ($config->get('queue', 'driver', 'file')) {
            'file' => new FileQueueDriver($c->get('path.cache') . '/queue'),
            'redis' => new RedisQueueDriver(
                $c->get(RedisClient::class),
                $c->get(TimeDateInterface::class),
            ),
            'sync' => throw new \LogicException('Sync queue не поддерживает queue worker'),
            default => throw new \LogicException('Неподдерживаемый QUEUE_DRIVER'),
        };
    },
    QueueInterface::class => static function (ContainerInterface $c): QueueInterface {
        /** @var ConfigInterface $config */
        $config = $c->get(ConfigInterface::class);
        $middleware = [
            new LoggingMiddleware($c->get(LoggerInterface::class)),
            new JobMetricsMiddleware($c->get(JobMetrics::class)),
        ];
        return $config->get('queue', 'driver', 'file') === 'sync'
            ? new SyncDriver($middleware, $c->get(TimeDateInterface::class))
            : new QueuedQueue($c->get(QueueDriverInterface::class), $c->get(TimeDateInterface::class));
    },
    JobRegistry::class => static function (ContainerInterface $c): JobRegistry {
        /** @var ConfigInterface $config */
        $config = $c->get(ConfigInterface::class);
        $jobClasses = $config->get('queue', 'jobs', []);
        if (in_array('Events', $c->get(ModuleRegistry::class)->names(), true)) {
            $jobClasses[] = ListenerJob::class;
        }
        return new JobRegistry(array_values(array_unique($jobClasses)), $c);
    },
    Worker::class => static function (ContainerInterface $c): Worker {
        /** @var ConfigInterface $config */
        $config = $c->get(ConfigInterface::class);
        return new Worker(
            $c->get(QueueDriverInterface::class),
            $c->get(JobRegistry::class),
            $c->get(FailedJobRepositoryInterface::class),
            [
                new LoggingMiddleware($c->get(LoggerInterface::class)),
                new JobMetricsMiddleware($c->get(JobMetrics::class)),
            ],
            $c->get(TimeDateInterface::class),
            $c->get(LoggerInterface::class),
            $config->get('queue', 'visibility_timeout', 300),
        );
    },
];
