<?php

declare(strict_types=1);

namespace Modules\Admin\Services;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use VEngine\System\Router\StaticRouteLoader;
use VEngine\System\Router\RouterException;

final class StaticPageService
{
    private readonly string $pagesRoot;
    private readonly string $routesFile;
    private readonly string $aliasesFile;
    private readonly StaticPageBuilder $builder;

    public function __construct(
        private readonly string $siteRoot,
        StaticPageBuilder $builder,
        private readonly StaticRouteLoader $routeLoader,
    ) {
        $this->pagesRoot = $siteRoot . '/pages';
        $this->routesFile = $siteRoot . '/routes.json';
        $this->aliasesFile = $siteRoot . '/route_aliases.json';
        $this->builder = $builder;
    }

    /**
     * @return array{
     *     routes: array<string, string>,
     *     aliases: array<string, string>,
     *     files: list<string>,
     *     selectedRoute: string,
     *     selectedFile: string,
     *     content: string,
     *     builderBlocks: list<array<string, string>>|null
     * }
     */
    public function listing(?string $selectedRoute = null, bool $newPage = false): array
    {
        $definitions = $this->definitions();
        $files = $this->pageFiles();
        $selectedRoute = $newPage
            ? ''
            : ($selectedRoute !== null && isset($definitions['routes'][$selectedRoute])
                ? $selectedRoute
                : (string) (array_key_first($definitions['routes']) ?? ''));
        $selectedFile = $selectedRoute !== '' ? $definitions['routes'][$selectedRoute] : '';
        $content = $selectedFile !== '' ? $this->readPage($selectedFile) : '';

        return [
            'routes'        => $definitions['routes'],
            'aliases'       => $definitions['aliases'],
            'files'         => $files,
            'selectedRoute' => $selectedRoute,
            'selectedFile'  => $selectedFile,
            'content'       => $content,
            'builderBlocks' => $content !== '' ? $this->builder->blocksFromHtml($content) : null,
        ];
    }

    public function save(
        ?string $originalRoute,
        string $route,
        string $file,
        string $content,
        string $mode,
        ?string $blocksJson,
    ): void {
        $this->validateRoute($route);
        $this->validatePageName($file);
        if ($mode === 'builder') {
            if ($blocksJson === null || strlen($blocksJson) > 262_144) {
                throw new StaticPageException('Не переданы данные визуального редактора');
            }
            try {
                $blocks = json_decode($blocksJson, true, 32, JSON_THROW_ON_ERROR);
            } catch (\JsonException $exception) {
                throw new StaticPageException('Данные визуального редактора повреждены', 0, $exception);
            }
            if (!is_array($blocks) || !array_is_list($blocks)) {
                throw new StaticPageException('Список блоков визуального редактора некорректен');
            }
            $content = $this->builder->render($blocks);
        } elseif ($mode === 'source') {
            $content = preg_replace(
                '/\A<!-- VENGINE_BUILDER_V1:[A-Za-z0-9+\/=]+ -->\r?\n/',
                '',
                $content,
                1,
            ) ?? $content;
        } else {
            throw new StaticPageException('Неизвестный режим редактирования страницы');
        }
        if (strlen($content) > 1_048_576) {
            throw new StaticPageException('Размер HTML страницы не должен превышать 1 МБ');
        }

        $lockPath = $this->routesFile . '.lock';
        $lock = fopen($lockPath, 'c');
        if ($lock === false) {
            throw new StaticPageException('Не удалось открыть блокировку конфигурации static-маршрутов');
        }
        if (!flock($lock, LOCK_EX)) {
            fclose($lock);
            throw new StaticPageException('Не удалось заблокировать конфигурацию static-маршрутов');
        }

        try {
            $definitions = $this->definitions();
            $routes = $definitions['routes'];
            if ($originalRoute !== null) {
                if (!isset($routes[$originalRoute])) {
                    throw new StaticPageException('Исходный маршрут больше не существует');
                }
                unset($routes[$originalRoute]);
            } elseif (isset($routes[$route])) {
                throw new StaticPageException('Этот URL уже используется. Выберите его в списке для редактирования.');
            }

            $routes[$route] = $file;
            try {
                $this->routeLoader->validateDefinitions($routes, $definitions['aliases']);
            } catch (RouterException $exception) {
                throw new StaticPageException($exception->getMessage(), 0, $exception);
            }
            $this->writePage($file, $content);
            $this->writeRoutes($routes);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * @return array{routes: array<string, string>, aliases: array<string, string>}
     */
    private function definitions(): array
    {
        return $this->routeLoader->loadDefinitions($this->routesFile, $this->aliasesFile);
    }

    /**
     * @return list<string>
     */
    private function pageFiles(): array
    {
        $root = realpath($this->pagesRoot);
        if ($root === false || !is_dir($root)) {
            throw new StaticPageException('Каталог static-страниц не найден');
        }

        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        );
        foreach ($iterator as $entry) {
            if ($entry->isLink() || !$entry->isFile() || strtolower($entry->getExtension()) !== 'html') {
                continue;
            }
            $realPath = $entry->getRealPath();
            if ($realPath === false || !str_starts_with($realPath, $root . DIRECTORY_SEPARATOR)) {
                continue;
            }
            $files[] = str_replace(DIRECTORY_SEPARATOR, '/', substr($realPath, strlen($root) + 1));
        }
        sort($files, SORT_STRING);
        return $files;
    }

    private function readPage(string $file): string
    {
        $path = $this->resolvePagePath($file, false);
        $content = file_get_contents($path);
        if ($content === false) {
            throw new StaticPageException('Не удалось прочитать static-страницу');
        }
        return $content;
    }

    private function writePage(string $file, string $content): void
    {
        $path = $this->resolvePagePath($file, true);
        $this->writeAtomically($path, $content);
    }

    private function resolvePagePath(string $file, bool $createDirectories): string
    {
        $this->validatePageName($file);
        $root = realpath($this->pagesRoot);
        if ($root === false || !is_dir($root)) {
            throw new StaticPageException('Каталог static-страниц не найден');
        }

        $current = $root;
        $segments = explode('/', $file);
        $filename = array_pop($segments);
        foreach ($segments as $segment) {
            $current .= DIRECTORY_SEPARATOR . $segment;
            if (is_link($current)) {
                throw new StaticPageException('Symlink-каталоги страниц запрещены');
            }
            if (!is_dir($current) && $createDirectories) {
                if (!mkdir($current, 0o755) && !is_dir($current)) {
                    throw new StaticPageException('Не удалось создать каталог static-страницы');
                }
            }
            if (!is_dir($current)) {
                throw new StaticPageException('Каталог static-страницы не найден');
            }
        }

        $target = $current . DIRECTORY_SEPARATOR . $filename;
        if (is_link($target)) {
            throw new StaticPageException('Symlink-файлы страниц запрещены');
        }
        $realParent = realpath(dirname($target));
        if (
            $realParent === false
            || ($realParent !== $root && !str_starts_with($realParent, $root . DIRECTORY_SEPARATOR))
        ) {
            throw new StaticPageException('Путь static-страницы выходит за пределы pages/');
        }
        return $target;
    }

    private function validatePageName(string $file): void
    {
        if (
            preg_match('/\A[A-Za-z0-9][A-Za-z0-9._\/-]*\.html\z/', $file) !== 1
            || str_contains($file, '\\')
        ) {
            throw new StaticPageException('Имя страницы должно быть относительным .html путём внутри pages/');
        }
        foreach (explode('/', $file) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                throw new StaticPageException('Путь страницы содержит недопустимый сегмент');
            }
        }
    }

    private function validateRoute(string $route): void
    {
        if (
            $route === ''
            || $route[0] !== '/'
            || strlen($route) > 2048
            || str_contains($route, '\\')
            || str_contains($route, '?')
            || str_contains($route, '#')
            || str_contains($route, '//')
            || str_contains($route, '{')
            || str_contains($route, '}')
            || ($route !== '/' && str_ends_with($route, '/'))
            || preg_match('/[\x00-\x20]/', $route) === 1
        ) {
            throw new StaticPageException("Некорректный URL-маршрут: {$route}");
        }
        foreach (explode('/', $route) as $segment) {
            if ($segment === '.' || $segment === '..') {
                throw new StaticPageException("URL-маршрут содержит недопустимый сегмент: {$route}");
            }
        }
        if (
            $route === '/admin'
            || str_starts_with($route, '/admin/')
            || in_array($route, ['/sitemap.xml', '/robots.txt'], true)
        ) {
            throw new StaticPageException("Этот URL зарезервирован системой: {$route}");
        }
    }

    /**
     * @param array<string, string> $routes
     */
    private function writeRoutes(array $routes): void
    {
        try {
            $json = json_encode((object) $routes, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
        } catch (\JsonException $exception) {
            throw new StaticPageException('Не удалось сериализовать static-маршруты', 0, $exception);
        }
        $this->writeAtomically($this->routesFile, $json);
    }

    private function writeAtomically(string $target, string $content): void
    {
        $temporary = $target . '.' . bin2hex(random_bytes(8)) . '.tmp';
        if (file_put_contents($temporary, $content, LOCK_EX) === false) {
            @unlink($temporary);
            throw new StaticPageException('Не удалось записать static-страницу или конфигурацию маршрутов');
        }
        if (!rename($temporary, $target)) {
            @unlink($temporary);
            throw new StaticPageException('Не удалось атомарно сохранить static-страницу или конфигурацию маршрутов');
        }
    }
}
