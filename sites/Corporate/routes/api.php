<?php

declare(strict_types=1);

use Sites\Corporate\App\Controllers\ApiController;
use Sites\Corporate\App\Middleware\AuthMiddleware;
use App\Middleware\RateLimitMiddleware;
use VEngine\System\Router\RouterInterface;

return static function (RouterInterface $router): void {
    $router->group([
        'prefix'     => '/api',
        'namePrefix' => 'api.',
    ], static function (RouterInterface $router): void {
        $router->get('/health', [ApiController::class, 'health'])->name('health');
        $router->get('/ready', [ApiController::class, 'ready'])->name('ready');

        // Защищенный маршрут с использованием AuthMiddleware
        $router->get('/profile', [ApiController::class, 'profile'])
            ->middleware([RateLimitMiddleware::class, AuthMiddleware::class])
            ->name('profile');
    });
};
