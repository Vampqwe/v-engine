<?php

declare(strict_types=1);

use Modules\Captcha\Controllers\CaptchaController;
use VEngine\System\Router\RouterInterface;

return static function (RouterInterface $router): void {
    $router->get('/captcha/image', [CaptchaController::class, 'image'])->name('captcha.image');
};