<?php

declare(strict_types=1);

namespace VEngine\System\Cache\Console;

use VEngine\System\Cache\FileCache;
use VEngine\System\Console\Command;
use VEngine\System\Console\InputInterface;
use VEngine\System\Console\OutputInterface;

final class CacheGcCommand extends Command
{
    public function __construct(private readonly FileCache $cache)
    {
        parent::__construct(
            'cache:gc',
            'Удалить просроченные записи файлового кэша.',
            options: [
                'limit' => [
                    'description' => 'Максимум просматриваемых файлов за запуск.',
                    'value'       => true,
                ],
            ],
        );
    }

    public function handle(InputInterface $input, OutputInterface $output): int
    {
        $limitValue = $input->option('limit', '200');
        $limit = filter_var($limitValue, FILTER_VALIDATE_INT);
        if ($limit === false || $limit < 1 || $limit > 10000) {
            throw new \InvalidArgumentException('Опция --limit должна быть числом от 1 до 10000');
        }

        $removed = $this->cache->collectExpiredStates($limit);
        $output->writeln("Удалено просроченных записей кэша: {$removed}");
        return 0;
    }
}
