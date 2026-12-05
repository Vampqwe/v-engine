<?php

declare(strict_types=1);

use Psr\Container\ContainerInterface;
use VEngine\System\Console\ConsoleApplicationInterface;

// Модуль Captcha не регистрирует proprie CLI-команды.
// Файл оформлен по общему соглашению модулей V-engine.
return static function (ConsoleApplicationInterface $console, ContainerInterface $container): void {
    // commands can be registered here in the future
};