<?php

declare(strict_types=1);

namespace VEngine\System\DataBase;

use PDO;
use PDOException;
use PDOStatement;
use Throwable;
use VEngine\System\Config\ConfigInterface;
use VEngine\System\Logger\LoggerInterface;
use VEngine\System\Monitoring\RequestMetrics;

final class DataBase implements DataBaseInterface
{
    private ?PDO $pdo = null;
    private LoggerInterface $logger;
    public function __construct(
        private readonly ConfigInterface $config,
        private readonly RequestMetrics $metrics,
        LoggerInterface $logger,
    ) {
        $this->logger = $logger->forModule('DataBase');
    }
    public function connection(): PDO
    {
        if ($this->pdo === null) {
            $host = $this->config->get('database', 'host', '127.0.0.1');
            $port = $this->config->get('database', 'port', 3306);
            $name = $this->config->get('database', 'name', 'v_engine');
            $user = $this->config->get('database', 'user', 'root');
            $pass = $this->config->get('database', 'password', '');
            $charset = $this->config->get('database', 'charset', 'utf8mb4');
            $timeout = $this->config->get('database', 'connect_timeout', 2);
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => $timeout,
            ];
            if ($this->config->get('database', 'tls', false)) {
                if (!defined(PDO::class . '::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
                    throw new DataBaseException('Текущая сборка PDO MySQL не поддерживает TLS');
                }
                $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
                foreach ([
                    'tls_ca'   => PDO::MYSQL_ATTR_SSL_CA,
                    'tls_cert' => PDO::MYSQL_ATTR_SSL_CERT,
                    'tls_key'  => PDO::MYSQL_ATTR_SSL_KEY,
                ] as $configKey => $pdoOption) {
                    $path = $this->config->get('database', $configKey, '');
                    if ($path !== '') {
                        $options[$pdoOption] = $path;
                    }
                }
            }
            $dsn = "mysql:host={$host};port={$port};dbname={$name};charset={$charset}";
            try {
                $this->pdo = new PDO($dsn, $user, $pass, $options);
            } catch (PDOException $e) {
                $this->logger->error('Ошибка подключения к MySQL', ['error' => $e->getMessage()]);
                throw new DataBaseException('Не удалось подключиться к базе данных', 0, $e);
            }
        }
        return $this->pdo;
    }
    public function query(string $sql, array $params = []): PDOStatement
    {
        $startedAt = hrtime(true);
        try {
            $stmt = $this->connection()->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            $this->logger->error('Ошибка выполнения SQL', ['sql' => $sql, 'error' => $e->getMessage()]);
            throw new DataBaseException('Ошибка выполнения запроса к БД', 0, $e);
        } finally {
            $this->metrics->record('db', hrtime(true) - $startedAt);
        }
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        /** @var list<array<string, mixed>> */
        return $this->query($sql, $params)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->query($sql, $params)->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    public function fetchColumn(string $sql, array $params = [], int $column = 0): mixed
    {
        return $this->query($sql, $params)->fetchColumn($column);
    }

    public function execute(string $sql, array $params = []): int
    {
        return $this->query($sql, $params)->rowCount();
    }

    public function transaction(callable $callback): mixed
    {
        $pdo = $this->connection();

        if ($pdo->inTransaction()) {
            return $callback($pdo);
        }

        try {
            $pdo->beginTransaction();
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (Throwable $e) {
            try {
                $pdo->rollBack();
            } catch (PDOException) {
            }
            throw $e;
        }
    }
}
