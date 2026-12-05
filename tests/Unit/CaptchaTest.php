<?php

declare(strict_types=1);

namespace Tests\Unit;

use Modules\Captcha\Captcha;
use Modules\Captcha\CaptchaInterface;
use PHPUnit\Framework\TestCase;
use VEngine\System\Session\SessionInterface;
use VEngine\System\Security\SecurityInterface;
use VEngine\System\TimeDate\TimeDateInterface;

final class CaptchaTest extends TestCase
{
    private SessionInterface&\PHPUnit\Framework\MockObject\MockObject $session;
    private SecurityInterface&\PHPUnit\Framework\MockObject\MockObject $security;
    private TimeDateInterface&\PHPUnit\Framework\MockObject\MockObject $time;

    protected function setUp(): void
    {
        $this->session = $this->createMock(SessionInterface::class);
        $this->security = $this->createMock(SecurityInterface::class);
        $this->time = $this->createMock(TimeDateInterface::class);
    }

    public function testGenerateReturnsSixDigitCode(): void
    {
        $storage = [];
        $this->session->method('set')
            ->willReturnCallback(function (string $key, mixed $value) use (&$storage): void {
                $storage[$key] = $value;
            });
        $this->session->method('get')
            ->willReturnCallback(function (string $key, mixed $default = null) use (&$storage): mixed {
                return $storage[$key] ?? $default;
            });
        $this->time->method('timestamp')->willReturn(1767226800);

        $captcha = new Captcha($this->session, $this->time);
        $code = $captcha->generate();

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertSame($code, $captcha->getCode());
    }

    public function testVerifyReturnsTrueForCorrectCode(): void
    {
        $storage = [
            '_vengine_captcha_code' => '123456',
            '_vengine_captcha_time' => 1767226800,
        ];
        $this->session->method('get')
            ->willReturnCallback(function (string $key, mixed $default = null) use (&$storage): mixed {
                return $storage[$key] ?? $default;
            });
        $this->session->method('remove')
            ->willReturnCallback(function (string $key) use (&$storage): void {
                unset($storage[$key]);
            });
        $this->time->method('timestamp')->willReturn(1767226800);

        $captcha = new Captcha($this->session, $this->time);

        $this->assertTrue($captcha->verify('123456'));
    }

    public function testVerifyReturnsFalseForWrongCode(): void
    {
        $storage = [
            '_vengine_captcha_code' => '123456',
            '_vengine_captcha_time' => 1767226800,
        ];
        $this->session->method('get')
            ->willReturnCallback(function (string $key, mixed $default = null) use (&$storage): mixed {
                return $storage[$key] ?? $default;
            });
        $this->session->method('remove')
            ->willReturnCallback(function (string $key) use (&$storage): void {
                unset($storage[$key]);
            });
        $this->time->method('timestamp')->willReturn(1767226800);

        $captcha = new Captcha($this->session, $this->time);

        $this->assertFalse($captcha->verify('654321'));
    }

    public function testVerifyReturnsFalseWhenCodeExpired(): void
    {
        $storage = [
            '_vengine_captcha_code' => '123456',
            '_vengine_captcha_time' => 1767226800,
        ];
        $this->session->method('get')
            ->willReturnCallback(function (string $key, mixed $default = null) use (&$storage): mixed {
                return $storage[$key] ?? $default;
            });
        $this->session->method('remove')
            ->willReturnCallback(function (string $key) use (&$storage): void {
                unset($storage[$key]);
            });
        $this->time->method('timestamp')->willReturn(1767230400); // 2026-01-01 11:00:00 (истекло)

        $captcha = new Captcha($this->session, $this->time);

        $this->assertFalse($captcha->verify('123456'));
    }

    public function testVerifyReturnsFalseWhenNoCodeStored(): void
    {
        $this->session->method('get')->willReturn(null);

        $captcha = new Captcha($this->session, $this->time);

        $this->assertFalse($captcha->verify('anything'));
    }

    public function testRefreshGeneratesNewCode(): void
    {
        $storage = [];
        $this->session->method('set')
            ->willReturnCallback(function (string $key, mixed $value) use (&$storage): void {
                $storage[$key] = $value;
            });
        $this->session->method('get')
            ->willReturnCallback(function (string $key, mixed $default = null) use (&$storage): mixed {
                return $storage[$key] ?? $default;
            });
        $this->time->expects($this->exactly(2))
            ->method('timestamp')
            ->willReturn(1767226800);

        $captcha = new Captcha($this->session, $this->time);
        $captcha->generate();
        $captcha->refresh();

        $this->assertMatchesRegularExpression('/^\d{6}$/', $captcha->getCode());
    }

    public function testGetImageUrlReturnsCaptchaRoute(): void
    {
        $captcha = new Captcha($this->session, $this->time);
        $this->assertSame('/captcha/image', $captcha->getImageUrl());
    }

    public function testImplementsInterface(): void
    {
        $captcha = new Captcha($this->session, $this->time);
        $this->assertInstanceOf(CaptchaInterface::class, $captcha);
    }
}