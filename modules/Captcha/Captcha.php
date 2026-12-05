<?php

declare(strict_types=1);

namespace Modules\Captcha;

use VEngine\System\Session\SessionInterface;
use VEngine\System\TimeDate\TimeDateInterface;

final class Captcha implements CaptchaInterface
{
    private const SESSION_KEY = '_vengine_captcha_code';
    private const TIME_KEY    = '_vengine_captcha_time';
    private const TTL_SECONDS = 300; // 5 минут
    private const CODE_LENGTH = 6;

    public function __construct(
        private readonly SessionInterface $session,
        private readonly TimeDateInterface $timeDate,
    ) {}

    public function generate(): string
    {
        $code = str_pad((string) random_int(0, 999999), self::CODE_LENGTH, '0', STR_PAD_LEFT);

        $this->session->set(self::SESSION_KEY, $code);
        $this->session->set(self::TIME_KEY, $this->timeDate->timestamp());

        return $code;
    }

    public function verify(string $input): bool
    {
        $stored = $this->session->get(self::SESSION_KEY);
        $time   = $this->session->get(self::TIME_KEY, 0);

        if (!is_string($stored) || $stored === '') {
            return false;
        }

        $now = $this->timeDate->timestamp();
        if ($now - (int) $time > self::TTL_SECONDS) {
            $this->session->remove(self::SESSION_KEY);
            $this->session->remove(self::TIME_KEY);
            return false;
        }

        $valid = hash_equals($stored, $input);

        // Капча одноразовая — удаляем после любой проверки
        $this->session->remove(self::SESSION_KEY);
        $this->session->remove(self::TIME_KEY);

        return $valid;
    }

    public function getImageUrl(): string
    {
        return '/captcha/image';
    }

    public function refresh(): void
    {
        $this->generate();
    }

    public function getCode(): ?string
    {
        return $this->session->get(self::SESSION_KEY);
    }
}