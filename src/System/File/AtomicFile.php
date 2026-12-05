<?php

declare(strict_types=1);

namespace VEngine\System\File;

final class AtomicFile
{
    public static function replace(string $temporaryPath, string $targetPath): void
    {
        if (@rename($temporaryPath, $targetPath)) {
            return;
        }

        $directory = dirname($targetPath);
        $lock = fopen($directory . DIRECTORY_SEPARATOR . '.vengine-atomic-replace.lock', 'c');
        if ($lock === false) {
            throw new FileException('Не удалось открыть блокировку атомарной замены файла');
        }
        if (!flock($lock, LOCK_EX)) {
            fclose($lock);
            throw new FileException('Не удалось заблокировать атомарную замену файла');
        }

        try {
            if (@rename($temporaryPath, $targetPath)) {
                return;
            }
            if (!file_exists($targetPath) && !is_link($targetPath)) {
                throw new FileException("Не удалось переименовать временный файл: {$targetPath}");
            }

            $backupPath = $targetPath . '.' . bin2hex(random_bytes(8)) . '.bak';
            if (!@rename($targetPath, $backupPath)) {
                throw new FileException("Не удалось сохранить предыдущий файл перед заменой: {$targetPath}");
            }
            if (!@rename($temporaryPath, $targetPath)) {
                if (!@rename($backupPath, $targetPath)) {
                    throw new FileException("Не удалось восстановить файл после неудачной замены: {$targetPath}");
                }
                throw new FileException("Не удалось переименовать временный файл: {$targetPath}");
            }
            if (!@unlink($backupPath)) {
                throw new FileException("Файл заменён, но не удалось удалить резервную копию: {$backupPath}");
            }
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
