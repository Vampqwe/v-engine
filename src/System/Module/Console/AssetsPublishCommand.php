<?php

declare(strict_types=1);

namespace VEngine\System\Module\Console;

use RuntimeException;
use VEngine\System\Console\Command;
use VEngine\System\Console\InputInterface;
use VEngine\System\Console\OutputInterface;
use VEngine\System\Module\ModuleRegistry;

final class AssetsPublishCommand extends Command
{
    public function __construct(
        private readonly ModuleRegistry $modules,
        private readonly string $sitePublicPath,
    ) {
        parent::__construct('assets:publish', 'Скопировать публичные assets включённых модулей в public сайта.');
    }

    public function handle(InputInterface $input, OutputInterface $output): int
    {
        $published = 0;
        foreach ($this->modules->publicFiles($this->sitePublicPath) as [$source, $target]) {
            $directory = dirname($target);
            if (!is_dir($directory) && !mkdir($directory, 0o755, true) && !is_dir($directory)) {
                throw new RuntimeException("Не удалось создать каталог assets: {$directory}");
            }

            $content = file_get_contents($source);
            if ($content === false) {
                throw new RuntimeException("Не удалось прочитать asset: {$source}");
            }

            $temporary = $target . '.' . bin2hex(random_bytes(8)) . '.tmp';
            if (file_put_contents($temporary, $content, LOCK_EX) === false) {
                throw new RuntimeException("Не удалось записать asset: {$target}");
            }
            if (!rename($temporary, $target)) {
                @unlink($temporary);
                throw new RuntimeException("Не удалось опубликовать asset: {$target}");
            }
            $published++;
        }

        $output->writeln("Опубликовано module assets: {$published}");
        return 0;
    }
}
