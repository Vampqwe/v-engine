<?php

declare(strict_types=1);

use Modules\Captcha\Captcha;
use Modules\Captcha\CaptchaInterface;
use Modules\Captcha\Controllers\CaptchaController;

return [
    CaptchaInterface::class => DI\autowire(Captcha::class),
    CaptchaController::class => DI\autowire(CaptchaController::class),
];