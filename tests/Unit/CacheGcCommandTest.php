<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use VEngine\System\Cache\Console\CacheGcCommand;
use VEngine\System\Cache\FileCache;
use VEngine\System\Console\ArrayInput;
use VEngine\System\Console\BufferedOutput;
use VEngine\System\File\File;
use VEngine\System\TimeDate\TimeDate;

final class CacheGcCommandTest extends TestCase
{
    public function testGcCommandReportsRemovedExpiredEntries(): void
    {
        $directory = sys_get_temp_dir() . '/vengine-cache-gc-' . bin2hex(random_bytes(6));
        mkdir($directory, 0o700, true);

        try {
            $cache = new FileCache($directory, new File(), new TimeDate());
            self::assertTrue($cache->set('expired', 'value', 1));
            $hash = md5('expired');
            $path = $directory . '/' . substr($hash, 0, 2) . '/' . $hash . '.cache';
            $payload = unserialize(file_get_contents($path), ['allowed_classes' => false]);
            $payload['expires_at'] = time() - 1;
            file_put_contents($path, serialize($payload));

            $command = new CacheGcCommand($cache);
            $input = new ArrayInput([], ['limit' => '200']);
            $output = new BufferedOutput();

            self::assertSame(0, $command->handle($input, $output));
            self::assertStringContainsString('Удалено просроченных записей кэша: 1', $output->content());
        } finally {
            if (is_dir($directory)) {
                $iterator = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
                    \RecursiveIteratorIterator::CHILD_FIRST,
                );
                foreach ($iterator as $entry) {
                    $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
                }
                rmdir($directory);
            }
        }
    }
}
