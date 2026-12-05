<?php

declare(strict_types=1);

namespace Tests\Unit;

use PDO;
use PDOStatement;
use PHPUnit\Framework\TestCase;
use VEngine\System\DataBase\DataBaseInterface;
use VEngine\System\DataBase\Migration\MigrationRunner;
use VEngine\System\Module\ModuleRegistry;

final class MigrationRunnerTest extends TestCase
{
    private string $root;
    private string $modulesPath;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/vengine-migrations-' . bin2hex(random_bytes(6));
        $this->modulesPath = $this->root . '/modules';
        foreach (['Admin', 'Queue'] as $module) {
            mkdir($this->modulesPath . '/' . $module . '/database/migrations', 0o700, true);
        }
        mkdir($this->root . '/site/config', 0o700, true);
        file_put_contents(
            $this->root . '/site/config/modules.php',
            "<?php return ['Admin', 'Queue'];",
        );
    }

    protected function tearDown(): void
    {
        foreach (glob($this->modulesPath . '/*/database/migrations/*.sql') ?: [] as $file) {
            unlink($file);
        }
        foreach (['Admin', 'Queue'] as $module) {
            rmdir($this->modulesPath . '/' . $module . '/database/migrations');
            rmdir($this->modulesPath . '/' . $module . '/database');
            rmdir($this->modulesPath . '/' . $module);
        }
        unlink($this->root . '/site/config/modules.php');
        rmdir($this->root . '/site/config');
        rmdir($this->root . '/site');
        rmdir($this->modulesPath);
        rmdir($this->root);
    }

    public function testAppliesPendingMigrationsInVersionOrderAndSkipsAppliedVersions(): void
    {
        file_put_contents(
            $this->modulesPath . '/Admin/database/migrations/20261201000001_create_users.sql',
            'CREATE TABLE users (id INT)',
        );
        file_put_contents(
            $this->modulesPath . '/Queue/database/migrations/20261201000002_create_jobs.sql',
            'CREATE TABLE jobs (id INT)',
        );
        file_put_contents(
            $this->modulesPath . '/Admin/database/migrations/20261201000003_add_name.sql',
            'ALTER TABLE users ADD name VARCHAR(50)',
        );

        $applied = $this->statement();
        $applied->method('fetchAll')->with(PDO::FETCH_COLUMN)->willReturn([
            'Admin:20261201000001_create_users',
        ]);
        $lock = $this->statement();
        $lock->method('fetchColumn')->willReturn(1);
        $batch = $this->statement();
        $batch->method('fetchColumn')->willReturn(7);

        $queries = [];
        $database = $this->createMock(DataBaseInterface::class);
        $database->method('transaction')->willReturnCallback(
            static fn(callable $callback): mixed => $callback(null),
        );
        $database->expects(self::exactly(9))
            ->method('query')
            ->willReturnCallback(function (string $sql, array $params = []) use (
                $applied,
                $lock,
                $batch,
                &$queries,
            ): PDOStatement {
                $queries[] = [$sql, $params];
                return match (true) {
                    str_starts_with($sql, 'CREATE TABLE IF NOT EXISTS `_vengine_migrations`') => $this->statement(),
                    $sql === 'SELECT GET_LOCK(:name, :timeout)' => $lock,
                    $sql === 'SELECT `migration` FROM `_vengine_migrations`' => $applied,
                    str_starts_with($sql, 'SELECT COALESCE(MAX(`batch`)') => $batch,
                    str_starts_with($sql, 'INSERT INTO `_vengine_migrations`') => $this->statement(),
                    $sql === 'SELECT RELEASE_LOCK(:name)' => $this->statement(),
                    default => $this->statement(),
                };
            });

        $registry = new ModuleRegistry($this->modulesPath, $this->root . '/site/config/modules.php');
        $runner = new MigrationRunner($database, $registry);

        self::assertSame([
            'Queue:20261201000002_create_jobs',
            'Admin:20261201000003_add_name',
        ], $runner->migrate());
        self::assertSame(
            ['CREATE TABLE jobs (id INT)', 'ALTER TABLE users ADD name VARCHAR(50)'],
            [$queries[4][0], $queries[6][0]],
        );
        self::assertSame(7, $queries[5][1]['batch']);
    }

    private function statement(): PDOStatement
    {
        return $this->createMock(PDOStatement::class);
    }
}
