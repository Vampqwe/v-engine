<?php

declare(strict_types=1);

namespace Modules\Captcha\Controllers;

use Modules\Captcha\CaptchaInterface;
use VEngine\System\Http\Response;
use VEngine\System\Http\ResponseInterface;

final class CaptchaController
{
    public function __construct(
        private readonly CaptchaInterface $captcha,
    ) {}

    public function image(): ResponseInterface
    {
        $code = $this->captcha->generate();

        if (extension_loaded('gd')) {
            return $this->renderPng($code);
        }

        return $this->renderSvg($code);
    }

    private function renderSvg(string $code): ResponseInterface
    {
        $escapedCode = htmlspecialchars($code, ENT_QUOTES | ENT_XML1, 'UTF-8');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="160" height="54" viewBox="0 0 160 54">'
            . '<rect width="160" height="54" rx="6" fill="#f8f8f8"/>'
            . '<path d="M8 42L150 12M14 8l132 36" stroke="#aaa" stroke-width="1"/>'
            . '<text x="80" y="36" text-anchor="middle" fill="#282828" '
            . 'font-family="monospace" font-size="28" font-weight="700">'
            . $escapedCode
            . '</text></svg>';

        return new Response(
            body: $svg,
            statusCode: 200,
            headers: [
                'Content-Type'  => 'image/svg+xml; charset=UTF-8',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
                'Pragma'        => 'no-cache',
                'Expires'       => '0',
            ],
        );
    }

    private function renderPng(string $code): ResponseInterface
    {
        $width  = 160;
        $height = 54;

        $image = imagecreatetruecolor($width, $height);

        $bg          = imagecolorallocate($image, 248, 248, 248);
        $border      = imagecolorallocate($image, 200, 200, 200);
        $textColor   = imagecolorallocate($image, 40, 40, 40);
        $noiseColor  = imagecolorallocate($image, 170, 170, 170);

        imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, $bg);
        imagerectangle($image, 0, 0, $width - 1, $height - 1, $border);

        // Шумовые пиксели
        for ($i = 0; $i < 200; $i++) {
            imagesetpixel(
                $image,
                mt_rand(0, $width - 1),
                mt_rand(0, $height - 1),
                $noiseColor,
            );
        }

        // Шумовые линии
        for ($i = 0; $i < 4; $i++) {
            imageline(
                $image,
                mt_rand(0, $width),
                mt_rand(0, $height),
                mt_rand(0, $width),
                mt_rand(0, $height),
                $noiseColor,
            );
        }

        // Текст кода (встроенный шрифт GD, не требует внешнего TTF)
        $textWidth  = imagefontwidth(5) * strlen($code);
        $textHeight = imagefontheight(5);
        $textX = (int) (($width - $textWidth) / 2);
        $textY = (int) (($height - $textHeight) / 2);

        imagestring($image, 5, $textX, $textY, $code, $textColor);

        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);

        return new Response(
            body: $png,
            statusCode: 200,
            headers: [
                'Content-Type'   => 'image/png',
                'Cache-Control'  => 'no-store, no-cache, must-revalidate',
                'Pragma'         => 'no-cache',
                'Expires'        => '0',
            ],
        );
    }
}
