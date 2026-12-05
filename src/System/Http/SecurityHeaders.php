<?php

declare(strict_types=1);

namespace VEngine\System\Http;

final class SecurityHeaders
{
    /**
     * @var array<string, string>
     */
    private const HEADERS = [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'DENY',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
    ];

    public static function apply(ResponseInterface $response): ResponseInterface
    {
        foreach (self::HEADERS as $name => $value) {
            $response = $response->withHeader($name, $value);
        }

        return $response;
    }

    public static function send(): void
    {
        if (headers_sent()) {
            return;
        }

        foreach (self::HEADERS as $name => $value) {
            header("{$name}: {$value}");
        }
    }
}
