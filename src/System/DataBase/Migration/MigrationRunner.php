<?php

declare(strict_types=1);

namespace VEngine\System\DataBase\Migration;

use PDO;
use RuntimeException;
use VEngine\System\DataBase\DataBaseInterface;
use VEngine\System\Module\ModuleRegistry;

final class MigrationRunner
{
    private const LOCK_NAME = 'v_engine_schema_migrations';

    public function __construct(
        private readonly DataBaseInterface $database,
        private readonly ModuleRegistry $modules,
    ) {}

    /**
     * @return list<string> Applied migration identifiers.
     */
    public function migrate(): array
    {
        $this->database->query(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `_vengine_migrations` (
                `migration` VARCHAR(190) NOT NULL PRIMARY KEY,
                `module` VARCHAR(64) NOT NULL,
                `batch` INT UNSIGNED NOT NULL,
                `applied_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL);

        $lockResult = $this->database->query(
            'SELECT GET_LOCK(:name, :timeout)',
            ['name' => self::LOCK_NAME, 'timeout' => 30],
        )->fetchColumn();
        if ((int) $lockResult !== 1) {
            throw new RuntimeException('Не удалось получить блокировку миграций БД');
        }

        try {
            return $this->applyPendingMigrations();
        } finally {
            $this->database->query('SELECT RELEASE_LOCK(:name)', ['name' => self::LOCK_NAME]);
        }
    }

    /**
     * @return list<string>
     */
    private function applyPendingMigrations(): array
    {
        $applied = $this->database
            ->query('SELECT `migration` FROM `_vengine_migrations`')
            ->fetchAll(PDO::FETCH_COLUMN);
        $applied = array_fill_keys(array_map('strval', $applied), true);

        $files = [];
        foreach ($this->modules->names() as $module) {
            $modulePath = $this->modules->modulePath($module);
            foreach (glob($modulePath . '/database/migrations/*.sql') ?: [] as $file) {
                $files[] = [$module, $file];
            }
        }
        usort(
            $files,
            static fn(array $left, array $right): int => strcmp(basename($left[1]), basename($right[1])),
        );

        $batch = null;
        $migrated = [];
        foreach ($files as [$module, $file]) {
            $name = basename($file);
            if (preg_match('/\A\d{14}_[a-z0-9][a-z0-9_-]*\.sql\z/', $name) !== 1) {
                throw new RuntimeException("Некорректное имя миграции: {$file}");
            }
            $identifier = $module . ':' . substr($name, 0, -4);
            if (isset($applied[$identifier])) {
                continue;
            }

            $sql = file_get_contents($file);
            if ($sql === false || trim($sql) === '') {
                throw new RuntimeException("Миграция пуста или недоступна для чтения: {$file}");
            }

            $batch ??= (int) $this->database
                ->query('SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `_vengine_migrations`')
                ->fetchColumn();

            $this->database->transaction(function () use ($sql, $identifier, $module, $batch): void {
                $this->database->query($sql);
                $this->database->query(
                    'INSERT INTO `_vengine_migrations` (`migration`, `module`, `batch`) VALUES (:migration, :module, :batch)',
                    ['migration' => $identifier, 'module' => $module, 'batch' => $batch],
                );
            });
            $migrated[] = $identifier;
        }

        return $migrated;
    }
}
