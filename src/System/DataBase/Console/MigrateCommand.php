<?php

declare(strict_types=1);

namespace VEngine\System\DataBase\Console;

use VEngine\System\Console\Command;
use VEngine\System\Console\InputInterface;
use VEngine\System\Console\OutputInterface;
use VEngine\System\DataBase\Migration\MigrationRunner;

final class MigrateCommand extends Command
{
    public function __construct(private readonly MigrationRunner $migrations)
    {
        parent::__construct('migrate', 'Применить новые SQL-миграции включённых модулей.');
    }

    public function handle(InputInterface $input, OutputInterface $output): int
    {
        $migrated = $this->migrations->migrate();
        if ($migrated === []) {
            $output->writeln('Новых миграций нет.');
            return 0;
        }

        foreach ($migrated as $migration) {
            $output->writeln("Применена миграция: {$migration}");
        }

        return 0;
    }
}
