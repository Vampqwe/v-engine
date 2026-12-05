<?php

declare(strict_types=1);

namespace VEngine\System\DataBase;

use PDO;
use PDOStatement;

interface DataBaseInterface
{
    public function connection(): PDO;

    public function query(string $sql, array $params = []): PDOStatement;

    /**
     * @return list<array<string, mixed>>
     */
    public function fetchAll(string $sql, array $params = []): array;

    /**
     * @return array<string, mixed>|null
     */
    public function fetchOne(string $sql, array $params = []): ?array;

    public function fetchColumn(string $sql, array $params = [], int $column = 0): mixed;

    public function execute(string $sql, array $params = []): int;

    public function transaction(callable $callback): mixed;
}
