<?php

declare(strict_types=1);

namespace VEngine\System\Cache\Console;

use VEngine\System\Cache\CacheInterface;
use VEngine\System\Cache\FailoverCache;
use VEngine\System\Console\Command;
use VEngine\System\Console\InputInterface;
use VEngine\System\Console\OutputInterface;

final class CacheFailoverReplayCommand extends Command
{
    public function __construct(private readonly CacheInterface $cache)
    {
        parent::__construct(
            'cache:failover-replay',
            'Восстановить отложенные записи файлового Redis-failover-кэша.',
        );
    }

    public function handle(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->cache instanceof FailoverCache) {
            throw new \LogicException('Replay доступен только с CACHE_REDIS_FALLBACK=true');
        }

        $complete = $this->cache->replayPendingWrites();
        $output->writeln($complete
            ? 'Failover-журнал полностью восстановлен.'
            : 'Failover-журнал восстановлен частично; запустите replay повторно.');
        return $complete ? 0 : 2;
    }
}
