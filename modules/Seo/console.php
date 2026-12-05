<?php

declare(strict_types=1);

use Modules\Seo\Console\GenerateStaticSeoCommand;
use Psr\Container\ContainerInterface;
use VEngine\System\Config\ConfigInterface;
use VEngine\System\Console\ConsoleApplicationInterface;

return static function (ConsoleApplicationInterface $console, ContainerInterface $container): void {
    $console->register(new GenerateStaticSeoCommand(
        $container->get('path.siteRoot'),
        $container->get('path.public'),
        $container->get(ConfigInterface::class),
    ));
};
