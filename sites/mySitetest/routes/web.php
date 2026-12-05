<?php

declare(strict_types=1);

use Sites\mySitetest\App\PageControllers\Home;
use VEngine\System\Router\RouterInterface;

return static function (RouterInterface $router): void {
    $router->get('/', [Home::class, 'head'])->name('index');
};
