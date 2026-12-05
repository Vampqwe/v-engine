<?php

declare(strict_types=1);

namespace Modules\Events;

use VEngine\System\Module\ModuleRegistry;

final class ModuleEventRegistrar
{
    public function register(ModuleRegistry $modules, EventsInterface $events): void
    {
        foreach ($modules->files('module.php') as $moduleFile) {
            $registrar = require $moduleFile;
            if (!is_callable($registrar)) {
                throw new EventException("Файл модуля должен вернуть callable для регистрации listeners: {$moduleFile}");
            }

            $registrar($events);
        }
    }
}
