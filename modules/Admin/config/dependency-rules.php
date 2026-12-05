<?php

declare(strict_types=1);

use Modules\Admin\Services\AdminConsoleService;
use Modules\Admin\Services\AdminUserService;
use Modules\Admin\Services\EngineStatsService;
use Modules\Admin\Services\StaticPageBuilder;
use Modules\Admin\Services\StaticPageService;

return [
    AdminUserService::class => DI\autowire(AdminUserService::class),
    StaticPageBuilder::class => DI\autowire(StaticPageBuilder::class),
    StaticPageService::class => DI\autowire(StaticPageService::class)
        ->constructorParameter('siteRoot', DI\get('path.siteRoot')),
    EngineStatsService::class => DI\autowire(EngineStatsService::class)
        ->constructorParameter('siteRoot', DI\get('path.siteRoot'))
        ->constructorParameter('sitesRoot', DI\get('path.sites'))
        ->constructorParameter('storageRoot', DI\get('path.storage')),
    AdminConsoleService::class => DI\autowire(AdminConsoleService::class),
];
