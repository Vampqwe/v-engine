<?php

declare(strict_types=1);

use Modules\Admin\Console\CreateAdminCommand;
use Psr\Container\ContainerInterface;
use VEngine\System\Console\ConsoleApplicationInterface;

return static function (ConsoleApplicationInterface $console, ContainerInterface $container): void {
    $console->register($container->get(CreateAdminCommand::class));
};
