<?php

declare(strict_types=1);

namespace Modules\Admin\Controllers;

use VEngine\System\Http\Response;
use VEngine\System\Http\ResponseInterface;

final class AssetController
{
    public function css(string $file): ResponseInterface
    {
        return $this->serveFile('css', $file, 'text/css; charset=UTF-8');
    }

    public function js(string $file): ResponseInterface
    {
        return $this->serveFile('js', $file, 'application/javascript; charset=UTF-8');
    }

    private function serveFile(string $subdir, string $file, string $contentType): ResponseInterface
    {
        $extension = $subdir === 'css' ? 'css' : 'js';
        if (
            basename($file) !== $file
            || preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]*\.' . $extension . '\z/', $file) !== 1
        ) {
            return new Response('', 404, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        $baseDir = dirname(__DIR__, 1) . '/public/assets/' . $subdir;
        $target  = $baseDir . '/' . $file;

        $realBase = realpath($baseDir);
        $realTarget = is_file($target) ? realpath($target) : false;

        if (
            $realBase === false
            || $realTarget === false
            || !str_starts_with($realTarget, $realBase . DIRECTORY_SEPARATOR)
            || !is_file($realTarget)
        ) {
            return new Response('', 404, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        $content = file_get_contents($realTarget);
        if ($content === false) {
            return new Response('', 500, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        return new Response($content, 200, ['Content-Type' => $contentType]);
    }
}
