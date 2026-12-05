<?php

declare(strict_types=1);

namespace VEngine\System\Router;

use VEngine\System\Module\ModuleRegistry;

final class StaticModuleRegistrar
{
    public function register(ModuleRegistry $modules, StaticSiteContext $context): void
    {
        foreach ($modules->files('static.php') as $moduleFile) {
            $registrar = require $moduleFile;
            if (!is_callable($registrar)) {
                throw new RouterException("Static module должен вернуть callable: {$moduleFile}");
            }

            $registrar($context);
        }
    }
}
