<?php

declare(strict_types=1);

use Modules\Events\Events;
use Modules\Events\EventsInterface;
use Modules\Events\ModuleEventRegistrar;
use Modules\Queue\QueueInterface;
use Psr\Container\ContainerInterface;
use VEngine\System\Module\ModuleRegistry;

return [
    EventsInterface::class => static function (ContainerInterface $c): EventsInterface {
        $events = new Events($c, $c->get(QueueInterface::class));
        (new ModuleEventRegistrar())->register($c->get(ModuleRegistry::class), $events);
        return $events;
    },
];
