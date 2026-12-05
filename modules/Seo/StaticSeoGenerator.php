<?php

declare(strict_types=1);

namespace Modules\Seo;

use Modules\Seo\Exception\SeoException;
use VEngine\System\Http\RequestInterface;
use VEngine\System\Http\Response;
use VEngine\System\Http\ResponseInterface;
use VEngine\System\Router\StaticSiteContext;

final class StaticSeoGenerator
{
    /**
     * @param array<string, string> $routes
     * @param array<string, string> $aliases
     */
    public function generate(string $publicPath, string $baseUrl, array $routes, array $aliases): void
    {
        $baseUrl = $this->normalizeBaseUrl($baseUrl);
        foreach (['/sitemap.xml', '/robots.txt'] as $reservedPath) {
            if (isset($routes[$reservedPath]) || isset($aliases[$reservedPath])) {
                throw new SeoException("Static route is reserved for SEO output: {$reservedPath}");
            }
        }

        $sitemap = $this->buildSitemap($baseUrl, array_keys($routes));
        $robots = "User-agent: *\nAllow: /\nSitemap: {$baseUrl}/sitemap.xml\n";

        $this->writeAtomically($publicPath, 'sitemap.xml', $sitemap);
        $this->writeAtomically($publicPath, 'robots.txt', $robots);
    }

    public function registerRoutes(StaticSiteContext $context): void
    {
        foreach (['/sitemap.xml', '/robots.txt'] as $reservedPath) {
            if (isset($context->routes[$reservedPath]) || isset($context->aliases[$reservedPath])) {
                throw new SeoException("Static route is reserved for SEO output: {$reservedPath}");
            }
        }

        $this->registerResponseRoutes($context);
    }

    /**
     * @param list<string> $routes
     */
    private function buildSitemap(string $baseUrl, array $routes): string
    {
        sort($routes, SORT_STRING);
        $urls = '';
        foreach ($routes as $route) {
            $location = htmlspecialchars($baseUrl . $route, ENT_QUOTES | ENT_XML1, 'UTF-8');
            $urls .= "  <url>\n    <loc>{$location}</loc>\n  </url>\n";
        }

        return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
            . "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n"
            . $urls
            . "</urlset>\n";
    }

    private function normalizeBaseUrl(string $baseUrl): string
    {
        $parts = parse_url($baseUrl);
        if (
            $parts === false
            || !isset($parts['scheme'], $parts['host'])
            || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
            || (isset($parts['path']) && !in_array($parts['path'], ['', '/'], true))
            || filter_var($baseUrl, FILTER_VALIDATE_URL) === false
        ) {
            throw new SeoException('APP_URL должен быть абсолютным HTTP(S) URL сайта без пути, query или fragment');
        }

        return rtrim($baseUrl, '/');
    }

    private function writeAtomically(string $publicPath, string $filename, string $content): void
    {
        if (!is_dir($publicPath) || !is_writable($publicPath)) {
            throw new SeoException("Каталог public должен существовать и быть доступен для записи: {$publicPath}");
        }

        $target = $publicPath . DIRECTORY_SEPARATOR . $filename;
        if (is_link($target)) {
            throw new SeoException("Сгенерированный SEO-файл не может быть symlink: {$target}");
        }
        if (is_file($target) && is_readable($target) && file_get_contents($target) === $content) {
            return;
        }

        $temporary = $target . '.' . bin2hex(random_bytes(8)) . '.tmp';
        if (file_put_contents($temporary, $content, LOCK_EX) === false) {
            @unlink($temporary);
            throw new SeoException("Не удалось записать SEO-файл: {$target}");
        }
        if (!chmod($temporary, 0o644) || !rename($temporary, $target)) {
            @unlink($temporary);
            throw new SeoException("Не удалось атомарно заменить SEO-файл: {$target}");
        }
    }

    private function registerResponseRoutes(StaticSiteContext $context): void
    {
        foreach ([
            '/sitemap.xml' => ['filename' => 'sitemap.xml', 'type' => 'application/xml; charset=UTF-8'],
            '/robots.txt'  => ['filename' => 'robots.txt', 'type' => 'text/plain; charset=UTF-8'],
        ] as $path => $file) {
            $target = rtrim($context->publicPath, '/\\') . DIRECTORY_SEPARATOR . $file['filename'];
            if (is_link($target)) {
                throw new SeoException("Сгенерированный SEO-файл не может быть symlink: {$target}");
            }
            if (!is_file($target)) {
                continue;
            }
            if (!is_readable($target)) {
                throw new SeoException("Сгенерированный SEO-файл недоступен для чтения: {$target}");
            }
            $content = file_get_contents($target);
            if ($content === false) {
                throw new SeoException("Не удалось прочитать SEO-файл: {$target}");
            }

            $handler = static function (RequestInterface $request) use ($content, $file): ResponseInterface {
                return new Response(
                    $request->method() === 'HEAD' ? '' : $content,
                    200,
                    [
                        'Content-Type'   => $file['type'],
                        'Content-Length' => (string) strlen($content),
                    ],
                );
            };
            $context->router->add('GET', $path, $handler);
            $context->router->add('HEAD', $path, $handler);
        }
    }
}
