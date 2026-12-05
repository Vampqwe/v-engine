<?php

declare(strict_types=1);

namespace Tests\Unit;

use Modules\Captcha\CaptchaInterface;
use Modules\Captcha\Controllers\CaptchaController;
use PHPUnit\Framework\TestCase;
use VEngine\System\Http\Response;
use VEngine\System\Http\ResponseInterface;

final class CaptchaControllerTest extends TestCase
{
    public function testCaptchaImageUsesAnImageResponseWithoutGd(): void
    {
        $captcha = $this->createMock(CaptchaInterface::class);
        $captcha->method('generate')->willReturn('123456');
        $controller = new CaptchaController($captcha);

        $response = $controller->image();
        $headers = new \ReflectionProperty(Response::class, 'headers');
        $body = new \ReflectionProperty(Response::class, 'body');
        $responseHeaders = $headers->getValue($response);
        $responseBody = $body->getValue($response);

        self::assertInstanceOf(ResponseInterface::class, $response);
        if (extension_loaded('gd')) {
            self::assertSame('image/png', $responseHeaders['Content-Type']);
            self::assertStringStartsWith("\x89PNG\r\n\x1a\n", $responseBody);
            return;
        }

        self::assertSame('image/svg+xml; charset=UTF-8', $responseHeaders['Content-Type']);
        self::assertStringContainsString('<svg', $responseBody);
        self::assertStringContainsString('123456', $responseBody);
    }
}
