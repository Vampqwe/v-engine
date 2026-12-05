<?php

declare(strict_types=1);

namespace VEngine\System\Module;

final class ModuleRegistry
{
    /**
     * @var list<string>
     */
    private array $enabledModules;

    public function __construct(
        private readonly string $modulesPath,
        private readonly string $siteConfigPath,
    ) {
        $configuredModules = is_file($this->siteConfigPath) ? require $this->siteConfigPath : [];
        if (!is_array($configuredModules) || !array_is_list($configuredModules)) {
            throw new ModuleRegistryException("Список модулей сайта должен быть списком строк: {$this->siteConfigPath}");
        }

        $enabledModules = [];
        foreach ($configuredModules as $module) {
            if (
                !is_string($module)
                || preg_match('/\A[A-Za-z][A-Za-z0-9_-]*\z/', $module) !== 1
                || !is_dir($this->modulesPath . '/' . $module)
            ) {
                throw new ModuleRegistryException('Некорректное имя или отсутствующий модуль в конфигурации сайта');
            }
            if (in_array($module, $enabledModules, true)) {
                throw new ModuleRegistryException("Модуль указан более одного раза: {$module}");
            }
            $enabledModules[] = $module;
        }

        $this->enabledModules = $enabledModules;
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return $this->enabledModules;
    }

    public function has(string $name): bool
    {
        return in_array($name, $this->enabledModules, true);
    }

    /**
     * @return list<string>
     */
    public function files(string $relativePath): array
    {
        $files = [];
        foreach ($this->enabledModules as $module) {
            $path = $this->modulesPath . '/' . $module . '/' . ltrim($relativePath, '/');
            if (is_file($path)) {
                $files[] = $path;
            }
        }

        sort($files, SORT_STRING);
        return $files;
    }

    public function modulePath(string $name): string
    {
        if (!in_array($name, $this->enabledModules, true)) {
            throw new ModuleRegistryException("Модуль не включён для выбранного сайта: {$name}");
        }

        return $this->modulesPath . '/' . $name;
    }

    public function publicFiles(string $sitePublicPath): array
    {
        $files = [];
        foreach ($this->enabledModules as $module) {
            $source = $this->modulesPath . '/' . $module . '/public';
            if (!is_dir($source)) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::SELF_FIRST,
            );
            foreach ($iterator as $entry) {
                if (!$entry->isFile()) {
                    continue;
                }
                $relative = substr($entry->getPathname(), strlen($source) + 1);
                $target = rtrim($sitePublicPath, '/\\') . '/' . str_replace('\\', '/', $relative);
                $files[] = [$entry->getPathname(), $target];
            }
        }

        return $files;
    }

    public function siteConfigPath(): string
    {
        return $this->siteConfigPath;
    }
}
