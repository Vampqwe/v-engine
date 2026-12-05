<?php

declare(strict_types=1);

$level = strtolower((string) ($_ENV['LOG_LEVEL'] ?? $_SERVER['LOG_LEVEL'] ?? 'info'));
if (!in_array($level, ['info', 'error'], true)) {
    throw new \RuntimeException('LOG_LEVEL должен быть info или error');
}

return ['level' => $level];
