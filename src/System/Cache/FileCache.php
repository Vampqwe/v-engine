<?php

declare(strict_types=1);

namespace VEngine\System\Cache;

use Throwable;
use FilesystemIterator;
use VEngine\System\File\AtomicFile;
use VEngine\System\File\FileException;
use VEngine\System\File\FileInterface;
use VEngine\System\TimeDate\TimeDateInterface;

final class FileCache extends AbstractCache
{
    public function __construct(
        private readonly string $cacheDir,
        private readonly FileInterface $file,
        TimeDateInterface $timeDate,
    ) {
        parent::__construct($timeDate);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $path = $this->getPath($key);
        if (!$this->file->exists($path)) {
            return $default;
        }

        try {
            $raw = $this->file->read($path);
        } catch (FileException) {
            return $default;
        }

        $payload = @unserialize($raw, ['allowed_classes' => false]);
        if (
            !is_array($payload)
            || !array_key_exists('data', $payload)
            || $this->isExpired($payload)
        ) {
            $this->delete($key);
            return $default;
        }

        return $payload['data'];
    }

    public function set(string $key, mixed $value, int $ttl = 3600): bool
    {
        if ($ttl <= 0) {
            return $this->delete($key);
        }

        $payload = serialize($this->preparePayload($value, $ttl));
        $path = $this->getPath($key);
        $directory = dirname($path);
        $this->file->ensureDirectory($directory);

        $temporaryPath = tempnam($directory, basename($path) . '.');
        if ($temporaryPath === false) {
            throw new CacheException('Не удалось создать временный файл кэша');
        }
        $realDirectory = realpath($directory);
        $realTemporaryDirectory = realpath(dirname($temporaryPath));
        if (
            $realDirectory === false
            || $realTemporaryDirectory === false
            || (
                DIRECTORY_SEPARATOR === '\\'
                    ? strcasecmp($realTemporaryDirectory, $realDirectory) !== 0
                    : $realTemporaryDirectory !== $realDirectory
            )
        ) {
            if (!unlink($temporaryPath)) {
                throw new CacheException('Не удалось удалить временный файл кэша вне целевого каталога');
            }
            throw new CacheException('Каталог кэша недоступен для атомарной записи');
        }

        try {
            $this->file->write($temporaryPath, $payload);
            try {
                AtomicFile::replace($temporaryPath, $path);
            } catch (FileException $exception) {
                throw new CacheException('Не удалось атомарно сохранить файл кэша', 0, $exception);
            }
        } catch (Throwable $e) {
            if (is_file($temporaryPath) && !unlink($temporaryPath)) {
                throw new CacheException('Не удалось удалить временный файл кэша', 0, $e);
            }
            throw $e;
        }

        return true;
    }

    public function delete(string $key): bool
    {
        $path = $this->getPath($key);
        return $this->file->exists($path) ? unlink($path) : true;
    }

    public function collectExpiredStates(int $scanLimit = 200): int
    {
        if ($scanLimit < 1) {
            throw new CacheException('Лимит просмотра кэша должен быть положительным');
        }

        if (!is_dir($this->cacheDir)) {
            return 0;
        }

        $now = $this->timeDate->timestamp();
        $removed = 0;
        $scanned = 0;

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->cacheDir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($iterator as $entry) {
            if ($entry->isDir() && !$entry->isLink()) {
                @rmdir($entry->getPathname());
                continue;
            }
            if ($scanned >= $scanLimit) {
                break;
            }
            if (!$entry->isFile() || $entry->getExtension() !== 'cache') {
                continue;
            }
            $scanned++;

            $path = $entry->getPathname();
            try {
                $raw = $this->file->read($path);
            } catch (FileException) {
                continue;
            }

            $payload = @unserialize($raw, ['allowed_classes' => false]);
            if (
                is_array($payload)
                && isset($payload['expires_at'])
                && is_int($payload['expires_at'])
                && $payload['expires_at'] < $now
            ) {
                if (@unlink($path)) {
                    $removed++;
                }
            }
        }

        return $removed;
    }

    private function getPath(string $key): string
    {
        $hash = md5($key);
        return $this->cacheDir . '/' . substr($hash, 0, 2) . '/' . $hash . '.cache';
    }
}
