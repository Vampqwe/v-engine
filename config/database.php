<?php

declare(strict_types=1);

$connectTimeout = (int) ($_ENV['DB_CONNECT_TIMEOUT'] ?? $_SERVER['DB_CONNECT_TIMEOUT'] ?? 2);
if ($connectTimeout < 1 || $connectTimeout > 30) {
    throw new \RuntimeException('DB_CONNECT_TIMEOUT должен быть в диапазоне от 1 до 30 секунд');
}

$tlsValue = $_ENV['DB_TLS'] ?? $_SERVER['DB_TLS'] ?? false;
$tls = filter_var($tlsValue, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
if ($tls === null) {
    throw new \RuntimeException('DB_TLS должен быть boolean-значением');
}

$tlsCa = (string) ($_ENV['DB_TLS_CA'] ?? $_SERVER['DB_TLS_CA'] ?? '');
$tlsCertificate = (string) ($_ENV['DB_TLS_CERT'] ?? $_SERVER['DB_TLS_CERT'] ?? '');
$tlsKey = (string) ($_ENV['DB_TLS_KEY'] ?? $_SERVER['DB_TLS_KEY'] ?? '');
if (($tlsCertificate === '') !== ($tlsKey === '')) {
    throw new \RuntimeException('DB_TLS_CERT и DB_TLS_KEY должны задаваться вместе');
}

foreach (['DB_TLS_CA' => $tlsCa, 'DB_TLS_CERT' => $tlsCertificate, 'DB_TLS_KEY' => $tlsKey] as $name => $path) {
    if ($path !== '' && (!is_file($path) || !is_readable($path))) {
        throw new \RuntimeException("Файл {$name} не найден или недоступен для чтения");
    }
}

return [
    'host'      => $_ENV['DB_HOST'] ?? $_SERVER['DB_HOST'] ?? '127.0.0.1',
    'port'      => (int) ($_ENV['DB_PORT'] ?? $_SERVER['DB_PORT'] ?? 3306),
    'name'      => $_ENV['DB_NAME'] ?? $_SERVER['DB_NAME'] ?? 'v_engine',
    'user'      => $_ENV['DB_USER'] ?? $_SERVER['DB_USER'] ?? 'root',
    'password'  => $_ENV['DB_PASS'] ?? $_SERVER['DB_PASS'] ?? '',
    'connect_timeout' => $connectTimeout,
    'tls' => $tls,
    'tls_ca' => $tlsCa,
    'tls_cert' => $tlsCertificate,
    'tls_key' => $tlsKey,
    'charset'   => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
];
