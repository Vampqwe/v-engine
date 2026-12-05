<?php

declare(strict_types=1);

namespace Modules\Admin\Services;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class SiteRevisionService
{
    private const REQUIRED_DEFAULT_DIRS = ['App', 'routes', 'views', 'public'];
    private const REQUIRED_STATIC_DIRS  = ['pages', 'public'];

    public function __construct(
        private readonly string $sitesRoot,
        private readonly string $siteRoot,
        private readonly string $currentSiteName,
        private readonly string $engineMode,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function collect(): array
    {
        $sites = $this->scanSites();
        $current = $this->currentSiteInfo();

        return [
            'current_site' => $current,
            'sites'        => $sites,
            'site_count'   => count($sites),
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function scanSites(): array
    {
        $directories = glob($this->sitesRoot . '/*', GLOB_ONLYDIR) ?: [];
        usort($directories, static fn(string $a, string $b): int => strcmp(basename($a), basename($b)));

        $sites = [];
        foreach ($directories as $siteDir) {
            $siteName = basename($siteDir);
            $sites[$siteName] = $this->inspectSite($siteName, $siteDir);
        }

        return $sites;
    }

    /**
     * @return array<string, mixed>
     */
    private function inspectSite(string $siteName, string $siteDir): array
    {
        $modulesConfigPath = $siteDir . '/config/modules.php';
        $modules = $this->loadModules($modulesConfigPath);

        $envPath = $siteDir . '/.env';
        $engineMode = $this->detectEngineMode($siteDir, $envPath);

        $missingDirs = [];
        $required = $engineMode === 'static' ? self::REQUIRED_STATIC_DIRS : self::REQUIRED_DEFAULT_DIRS;
        foreach ($required as $dir) {
            if (!is_dir($siteDir . '/' . $dir)) {
                $missingDirs[] = $dir;
            }
        }

        $routeFiles = is_dir($siteDir . '/routes')
            ? array_map('basename', glob($siteDir . '/routes/*.php') ?: [])
            : [];

        $templateFiles = [];
        $viewsDir = $siteDir . '/views';
        if (is_dir($viewsDir)) {
            $manifest = $viewsDir . '/TemplateManifest.php';
            if (is_file($manifest)) {
                $templates = require $manifest;
                if (is_array($templates)) {
                    $templateFiles = array_values($templates);
                }
            } else {
                $templateFiles = $this->templateFiles($viewsDir);
            }
        }

        $pageFiles = [];
        $pagesDir = $siteDir . '/pages';
        if (is_dir($pagesDir)) {
            $pageFiles = array_map('basename', glob($pagesDir . '/*.html') ?: []);
        }

        $publicFiles = [];
        $publicDir = $siteDir . '/public';
        if (is_dir($publicDir)) {
            $publicFiles = array_map('basename', glob($publicDir . '/*.*') ?: []);
        }

        $routesJson = $siteDir . '/routes.json';
        $routeAliasesJson = $siteDir . '/route_aliases.json';

        return [
            'name'             => $siteName,
            'active'           => $siteName === $this->currentSiteName,
            'engine_mode'      => $engineMode,
            'modules'          => $modules,
            'module_count'     => count($modules),
            'missing_dirs'     => $missingDirs,
            'route_files'      => $routeFiles,
            'route_file_count' => count($routeFiles),
            'template_count'   => count($templateFiles),
            'page_count'       => count($pageFiles),
            'public_files'     => $publicFiles,
            'has_routes_json'  => is_file($routesJson),
            'has_aliases_json' => is_file($routeAliasesJson),
            'paths'            => [
                'site'   => $siteDir,
                'views'  => is_dir($viewsDir),
                'public' => is_dir($publicDir),
                'pages'  => is_dir($pagesDir),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function currentSiteInfo(): array
    {
        $modulesConfigPath = $this->siteRoot . '/config/modules.php';
        $modules = $this->loadModules($modulesConfigPath);

        return [
            'name'         => $this->currentSiteName,
            'active'       => true,
            'engine_mode'  => $this->engineMode,
            'modules'      => $modules,
            'module_count' => count($modules),
            'path'         => $this->siteRoot,
        ];
    }

    /**
     * @param string $path
     * @return list<string>
     */
    private function loadModules(string $path): array
    {
        if (!is_file($path)) {
            return [];
        }

        $modules = require $path;
        if (!is_array($modules) || !array_is_list($modules)) {
            return [];
        }

        return array_values(array_filter($modules, static fn($m): bool => is_string($m)));
    }

    /**
     * @return list<string>
     */
    private function templateFiles(string $viewsDir): array
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($viewsDir, FilesystemIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $files[] = $file->getFilename();
            }
        }

        sort($files, SORT_STRING);
        return array_values(array_unique($files));
    }

    private function detectEngineMode(string $siteDir, string $envPath): string
    {
        if (is_file($envPath)) {
            $envContents = file_get_contents($envPath);
            if ($envContents !== false) {
                foreach (explode("\n", $envContents) as $line) {
                    $line = trim($line);
                    if (str_starts_with($line, 'ENGINE_MODE=')) {
                        $value = trim(substr($line, strlen('ENGINE_MODE=')));
                        if ($value === 'static') {
                            return 'static';
                        }
                        if ($value === 'default') {
                            return 'default';
                        }
                    }
                }
            }
        }

        if (is_dir($siteDir . '/pages') && is_file($siteDir . '/routes.json')) {
            return 'static';
        }

        return 'default';
    }
}