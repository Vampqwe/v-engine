<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use VEngine\System\Router\RouterInterface;
use VEngine\System\Security\SecurityInterface;
use VEngine\System\Session\SessionInterface;
use VEngine\System\View\View;

final class ViewTest extends TestCase
{
    private string $viewsDirectory;
    private string $modulesDirectory;

    protected function setUp(): void
    {
        $this->viewsDirectory = sys_get_temp_dir() . '/vengine-view-' . bin2hex(random_bytes(6));
        $this->modulesDirectory = sys_get_temp_dir() . '/vengine-view-modules-' . bin2hex(random_bytes(6));
        mkdir($this->viewsDirectory . '/layouts', 0o700, true);
        mkdir($this->viewsDirectory . '/partials', 0o700, true);
        mkdir($this->modulesDirectory . '/Admin/views/nested', 0o700, true);
        file_put_contents(
            $this->viewsDirectory . '/TemplateManifest.php',
            "<?php\nreturn [\n"
                . "    'home' => 'page.php',\n"
                . "    'main-layout' => 'layouts/main.php',\n"
                . "    'item' => 'partials/item.php',\n"
                . "];\n",
        );

        file_put_contents(
            $this->viewsDirectory . '/page.php',
            '<section><?= $this->partial(\'item\') ?></section>',
        );
        file_put_contents(
            $this->viewsDirectory . '/layouts/main.php',
            '<html><?= $content ?></html>',
        );
        file_put_contents(
            $this->viewsDirectory . '/partials/item.php',
            '<span><?= $this->escape($label) ?></span>',
        );
        file_put_contents($this->modulesDirectory . '/Admin/views/nested/login.php', 'module template');
        file_put_contents($this->modulesDirectory . '/Admin/views/ignored.txt', 'not a template');
    }

    protected function tearDown(): void
    {
        foreach ([
            $this->viewsDirectory . '/TemplateManifest.php',
            $this->viewsDirectory . '/page.php',
            $this->viewsDirectory . '/layouts/main.php',
            $this->viewsDirectory . '/partials/item.php',
            $this->modulesDirectory . '/Admin/views/nested/login.php',
            $this->modulesDirectory . '/Admin/views/ignored.txt',
        ] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        foreach ([
            $this->viewsDirectory . '/layouts',
            $this->viewsDirectory . '/partials',
            $this->viewsDirectory,
            $this->modulesDirectory . '/Admin/views/nested',
            $this->modulesDirectory . '/Admin/views',
            $this->modulesDirectory . '/Admin',
            $this->modulesDirectory,
        ] as $directory) {
            if (is_dir($directory)) {
                rmdir($directory);
            }
        }
    }

    public function testPartialInheritsTemplateDataAndCanBeRenderedInsideLayout(): void
    {
        $security = $this->createMock(SecurityInterface::class);
        $security->method('escape')
            ->willReturnCallback(static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8'));

        $session = $this->createMock(SessionInterface::class);
        $session->method('getAllFlash')->willReturn([]);

        $view = new View(
            $this->viewsDirectory,
            $this->modulesDirectory,
            $security,
            $this->createMock(RouterInterface::class),
            $session,
        );

        self::assertSame(
            '<html><section><span>&lt;Ada&gt;</span></section></html>',
            $view->render('home', ['label' => '<Ada>'], 'main-layout'),
        );
    }

    public function testListsSiteAndModuleTemplateNames(): void
    {
        $view = new View(
            $this->viewsDirectory,
            $this->modulesDirectory,
            $this->createMock(SecurityInterface::class),
            $this->createMock(RouterInterface::class),
            $this->createMock(SessionInterface::class),
        );

        self::assertSame(
            ['@Admin/nested/login', 'home', 'item', 'main-layout'],
            $view->availableTemplates(),
        );
    }

    public function testRejectsUnregisteredPathBasedTemplateNames(): void
    {
        $view = new View(
            $this->viewsDirectory,
            $this->modulesDirectory,
            $this->createMock(SecurityInterface::class),
            $this->createMock(RouterInterface::class),
            $this->createMock(SessionInterface::class),
        );

        $this->expectException(\VEngine\System\View\ViewException::class);
        $view->render('layouts/main');
    }

    public function testRejectsManifestPathsOutsideTheSiteViewsDirectory(): void
    {
        file_put_contents(
            $this->viewsDirectory . '/TemplateManifest.php',
            "<?php\nreturn ['outside' => '../outside.php'];\n",
        );

        $this->expectException(\VEngine\System\View\ViewException::class);
        new View(
            $this->viewsDirectory,
            $this->modulesDirectory,
            $this->createMock(SecurityInterface::class),
            $this->createMock(RouterInterface::class),
            $this->createMock(SessionInterface::class),
        );
    }
}
