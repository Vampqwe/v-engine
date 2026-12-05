<?php

declare(strict_types=1);

namespace Tests\Unit;

use Modules\Admin\Services\StaticPageBuilder;
use Modules\Admin\Services\StaticPageException;
use Modules\Admin\Services\StaticPageService;
use PHPUnit\Framework\TestCase;
use VEngine\System\Router\StaticRouteLoader;

final class StaticPageServiceTest extends TestCase
{
    private string $siteRoot;
    private StaticPageService $pages;

    protected function setUp(): void
    {
        $this->siteRoot = sys_get_temp_dir() . '/vengine-page-service-' . bin2hex(random_bytes(6));
        mkdir($this->siteRoot . '/pages', 0o700, true);
        file_put_contents($this->siteRoot . '/pages/index.html', '<h1>Home</h1>');
        file_put_contents($this->siteRoot . '/pages/about.html', '<h1>About</h1>');
        file_put_contents($this->siteRoot . '/routes.json', json_encode((object) ['/' => 'index.html']));
        file_put_contents($this->siteRoot . '/route_aliases.json', json_encode((object) []));
        $this->pages = new StaticPageService(
            $this->siteRoot,
            new StaticPageBuilder(),
            new StaticRouteLoader(),
        );
    }

    protected function tearDown(): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->siteRoot, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($iterator as $entry) {
            $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }
        rmdir($this->siteRoot);
    }

    public function testCreatesStaticRouteAndPageFromBuilderBlocks(): void
    {
        $blocks = json_encode([
            ['type' => 'hero', 'title' => '<script>alert(1)</script>', 'text' => 'Welcome'],
            ['type' => 'button', 'label' => 'Contact', 'href' => '/contact'],
        ], JSON_THROW_ON_ERROR);

        $this->pages->save(null, '/new-page', 'new.html', '', 'builder', $blocks);

        $listing = $this->pages->listing('/new-page');
        self::assertSame('new.html', $listing['selectedFile']);
        self::assertCount(2, $listing['builderBlocks']);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $listing['content']);
        self::assertStringNotContainsString('<script>alert(1)</script>', $listing['content']);
        self::assertSame('<h1>Home</h1>', file_get_contents($this->siteRoot . '/pages/index.html'));
    }

    public function testUpdatesRouteBindingAndPreservesAliases(): void
    {
        file_put_contents($this->siteRoot . '/route_aliases.json', json_encode((object) ['/home' => '/']));

        $this->pages->save('/', '/', 'about.html', '<h1>Changed</h1>', 'source', null);

        $listing = $this->pages->listing('/');
        self::assertSame(['/' => 'about.html'], $listing['routes']);
        self::assertSame(['/home' => '/'], $listing['aliases']);
        self::assertSame('<h1>Changed</h1>', $listing['content']);
    }

    public function testRejectsTraversalAndAdminRouteWrites(): void
    {
        try {
            $this->pages->save(null, '/safe', '../outside.html', 'x', 'source', null);
            self::fail('Expected unsafe page path to be rejected');
        } catch (StaticPageException) {
            self::assertFileDoesNotExist(dirname($this->siteRoot) . '/outside.html');
        }

        $this->expectException(StaticPageException::class);
        $this->pages->save(null, '/admin/login', 'new.html', 'x', 'source', null);
    }

    public function testRejectsUnsafeBuilderLinks(): void
    {
        $blocks = json_encode([
            ['type' => 'button', 'label' => 'Bad', 'href' => 'javascript:alert(1)'],
        ], JSON_THROW_ON_ERROR);

        $this->expectException(StaticPageException::class);
        $this->pages->save(null, '/bad-link', 'bad.html', '', 'builder', $blocks);
    }

    public function testProtectsSystemRoutesFromStaticPageOverrides(): void
    {
        $this->expectException(StaticPageException::class);
        $this->pages->save(null, '/sitemap.xml', 'bad.html', 'x', 'source', null);
    }

    public function testReportsInvalidRoutesAsPageValidationErrors(): void
    {
        $this->expectException(StaticPageException::class);
        $this->pages->save(null, '/invalid/../path', 'bad.html', 'x', 'source', null);
    }
}
