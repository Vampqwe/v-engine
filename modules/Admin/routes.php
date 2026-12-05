<?php

declare(strict_types=1);

use App\Middleware\CsrfMiddleware;
use Modules\Admin\Controllers\AssetController;
use Modules\Admin\Controllers\AuthController;
use Modules\Admin\Controllers\ConsoleController;
use Modules\Admin\Controllers\DashboardController;
use Modules\Admin\Controllers\RevisionController;
use Modules\Admin\Controllers\StaticPageController;
use Modules\Admin\Middleware\AdminAuthMiddleware;
use Modules\Admin\Middleware\LoginRateLimitMiddleware;
use VEngine\System\Router\RouterInterface;

return static function (RouterInterface $router): void {
    $router->group(['prefix' => '/admin', 'namePrefix' => 'admin.'], static function (RouterInterface $router): void {
        // Публичные маршруты авторизации
        $router->get('/assets/css/{file:[A-Za-z0-9._-]+}', [AssetController::class, 'css'])
            ->name('assets.css');
        $router->get('/assets/js/{file:[A-Za-z0-9._-]+}', [AssetController::class, 'js'])
            ->name('assets.js');
        $router->get('/login', [AuthController::class, 'showLogin'])->name('login');
        $router->post('/login', [AuthController::class, 'login'])
            ->middleware([LoginRateLimitMiddleware::class, CsrfMiddleware::class])
            ->name('login.post');

        // Защищенные маршруты панели управления
        $router->group(['middleware' => [AdminAuthMiddleware::class]], static function (RouterInterface $router): void {
            $router->get('/', [DashboardController::class, 'index'])->name('dashboard');
            $router->get('/cli', [ConsoleController::class, 'index'])->name('cli');
            $router->get('/revision', [RevisionController::class, 'index'])->name('revision');
            $router->get('/pages', [StaticPageController::class, 'index'])->name('pages');
            $router->post('/pages/save', [StaticPageController::class, 'save'])
                ->middleware(CsrfMiddleware::class)
                ->name('pages.save');
            $router->post('/cli/run', [ConsoleController::class, 'execute'])
                ->middleware(CsrfMiddleware::class)
                ->name('cli.execute');
            $router->post('/logout', [AuthController::class, 'logout'])
                ->middleware(CsrfMiddleware::class)
                ->name('logout');
        });
    });
};
