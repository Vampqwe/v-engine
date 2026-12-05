<?php

declare(strict_types=1);

namespace VEngine\System\View;

use Throwable;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use VEngine\System\Router\RouterInterface;
use VEngine\System\Security\SecurityInterface;
use VEngine\System\Session\SessionInterface;

final class View implements ViewInterface
{
    /** @var array<string, mixed> */
    private array $sharedData = [];
    /** @var array<string, mixed>|null */
    private ?array $cachedOldInput = null;

    /** @var array<string, string[]>|null */
    private ?array $cachedErrors = null;
    /** @var array<string, mixed>|null */
    private ?array $cachedFlash = null;
    /** @var list<array<string, mixed>> */
    private array $renderDataStack = [];
    /** @var array<string, string> */
    private array $templateManifest;

    public function __construct(
        private readonly string $viewsDir,
        private readonly string $modulesDir,
        private readonly SecurityInterface $security,
        private readonly RouterInterface $router,
        private readonly SessionInterface $session,
    ) {
        $this->templateManifest = $this->loadTemplateManifest();
    }

    public function old(string $field, mixed $default = ''): string
    {
        $this->loadCachedFlashData();

        $value = $this->cachedOldInput[$field] ?? $default;
        return $this->escape(is_scalar($value) ? (string) $value : '');
    }

    public function error(string $field): ?string
    {
        $this->loadCachedFlashData();

        $error = $this->cachedErrors[$field][0] ?? null;
        return is_string($error) ? $this->escape($error) : null;
    }

    public function share(string $key, mixed $value): void
    {
        $this->sharedData[$key] = $value;
    }

    public function availableTemplates(): array
    {
        $templates = array_keys($this->templateManifest);

        if (is_dir($this->modulesDir)) {
            foreach (new FilesystemIterator($this->modulesDir, FilesystemIterator::SKIP_DOTS) as $module) {
                if (!$module->isDir() || preg_match('/\A[A-Za-z][A-Za-z0-9_-]*\z/', $module->getFilename()) !== 1) {
                    continue;
                }

                $moduleViewsDir = $module->getPathname() . '/views';
                foreach ($this->templateNamesIn($moduleViewsDir) as $template) {
                    $templates[] = '@' . $module->getFilename() . '/' . $template;
                }
            }
        }

        sort($templates, SORT_STRING);
        return array_values(array_unique($templates));
    }

    public function render(string $template, array $data = [], ?string $layout = 'main-layout'): string
    {
        $mergedData = array_merge($this->sharedData, $data);
        $content = $this->renderFile($template, $mergedData);

        if ($layout !== null && $layout !== '') {
            $mergedData['content'] = $content;
            return $this->renderFile($layout, $mergedData);
        }

        return $content;
    }

    public function partial(string $template, array $data = []): string
    {
        $inheritedData = $this->renderDataStack === []
            ? []
            : $this->renderDataStack[array_key_last($this->renderDataStack)];

        return $this->render($template, array_replace($inheritedData, $data), null);
    }

    public function reset(): void
    {
        $this->sharedData = [];
        $this->cachedOldInput = null;
        $this->cachedErrors = null;
        $this->cachedFlash = null;
    }

    public function escape(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        return $this->security->escape((string) $value);
    }

    public function csrfField(): string
    {
        $token = $this->escape($this->security->csrfToken());
        return '<input type="hidden" name="_csrf_token" value="' . $token . '">';
    }

    public function route(string $name, array $params = []): string
    {
        return $this->escape($this->router->route($name, $params));
    }

    public function flash(string $key, mixed $default = null): mixed
    {
        $this->loadCachedFlashData();
        return $this->cachedFlash[$key] ?? $default;
    }

    private function loadCachedFlashData(): void
    {
        if ($this->cachedFlash !== null) {
            return;
        }

        $values = $this->session->getAllFlash();
        $oldInput = $values['_old_input'] ?? [];
        $errors = $values['_errors'] ?? [];
        $this->cachedFlash = $values;
        $this->cachedOldInput = is_array($oldInput) ? $oldInput : [];
        $this->cachedErrors = is_array($errors) ? $errors : [];
    }

    private function renderFile(string $template, array $data): string
    {
        $filePath = $this->resolvePath($template);

        $renderer = function (string $__path, array $__data): string {
            extract($__data, EXTR_SKIP);
            ob_start();
            try {
                require $__path;
                return (string) ob_get_clean();
            } catch (Throwable $e) {
                while (ob_get_level() > 0) {
                    ob_end_clean();
                }
                throw $e;
            }
        };

        $boundRenderer = $renderer->bindTo($this, self::class);
        $this->renderDataStack[] = $data;

        try {
            return $boundRenderer($filePath, $data);
        } finally {
            array_pop($this->renderDataStack);
        }
    }

    private function resolvePath(string $template): string
    {
        if (str_starts_with($template, '@')) {
            [$module, $subPath] = explode('/', substr($template, 1), 2);
            $cleanModule = preg_replace('/[^a-zA-Z0-9_-]/', '', $module);
            $cleanSub = str_replace(['..', '\\'], ['', '/'], trim($subPath, '/'));
            if (!str_ends_with($cleanSub, '.php')) {
                $cleanSub .= '.php';
            }
            $baseDir = $this->modulesDir . "/{$cleanModule}/views";
            $fullPath = "{$baseDir}/{$cleanSub}";
        } else {
            if (!isset($this->templateManifest[$template])) {
                throw new ViewException("Шаблон '{$template}' не зарегистрирован в TemplateManifest.php");
            }

            return $this->templateManifest[$template];
        }

        if (!is_file($fullPath) || !is_readable($fullPath)) {
            throw new ViewException("Файл шаблона не найден: {$template} ({$fullPath})");
        }

        return $fullPath;
    }

    /**
     * @return array<string, string>
     */
    private function loadTemplateManifest(): array
    {
        $manifestPath = rtrim($this->viewsDir, '/\\') . '/TemplateManifest.php';
        if (!is_file($manifestPath) || !is_readable($manifestPath)) {
            throw new ViewException("Манифест шаблонов не найден или недоступен для чтения: {$manifestPath}");
        }

        $manifest = require $manifestPath;
        if (!is_array($manifest) || $manifest === []) {
            throw new ViewException('TemplateManifest.php должен возвращать непустой массив имён и путей');
        }

        $resolvedManifest = [];
        $viewsRoot = realpath($this->viewsDir);
        if ($viewsRoot === false) {
            throw new ViewException("Каталог шаблонов недоступен: {$this->viewsDir}");
        }

        foreach ($manifest as $name => $relativePath) {
            if (
                !is_string($name)
                || preg_match('/\A[A-Za-z][A-Za-z0-9_.-]*\z/', $name) !== 1
                || !is_string($relativePath)
                || $relativePath === ''
                || str_contains($relativePath, '\\')
                || str_contains($relativePath, "\0")
                || str_starts_with($relativePath, '/')
                || !str_ends_with($relativePath, '.php')
            ) {
                throw new ViewException('Некорректная запись в TemplateManifest.php');
            }

            $segments = explode('/', $relativePath);
            foreach ($segments as $segment) {
                if ($segment === '' || $segment === '.' || $segment === '..') {
                    throw new ViewException("Некорректный путь шаблона '{$relativePath}' в TemplateManifest.php");
                }
            }

            $templatePath = realpath($viewsRoot . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $segments));
            $rootPrefix = rtrim($viewsRoot, '/\\') . DIRECTORY_SEPARATOR;
            if (
                $templatePath === false
                || !is_file($templatePath)
                || !is_readable($templatePath)
                || !str_starts_with($templatePath, $rootPrefix)
            ) {
                throw new ViewException("Шаблон '{$name}' не найден внутри каталога views");
            }

            $resolvedManifest[$name] = $templatePath;
        }

        return $resolvedManifest;
    }

    /**
     * @return list<string>
     */
    private function templateNamesIn(string $directory): array
    {
        if (!is_dir($directory)) {
            return [];
        }

        $templates = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->isLink() || $file->getExtension() !== 'php') {
                continue;
            }

            $relativePath = substr($file->getPathname(), strlen(rtrim($directory, '/\\')) + 1);
            $template = str_replace(DIRECTORY_SEPARATOR, '/', $relativePath);
            $templates[] = substr($template, 0, -4);
        }

        return $templates;
    }

}
