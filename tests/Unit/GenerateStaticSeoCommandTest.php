<?php

declare(strict_types=1);

namespace Tests\Unit;

use Modules\Seo\Console\GenerateStaticSeoCommand;
use PHPUnit\Framework\TestCase;
use VEngine\System\Config\ConfigInterface;
use VEngine\System\Console\InputInterface;
use VEngine\System\Console\OutputInterface;

final class GenerateStaticSeoCommandTest extends TestCase
{
    private string $siteRoot;

    protected function setUp(): void
    {
        $this->siteRoot = sys_get_temp_dir() . '/vengine-seo-command-' . bin2hex(random_bytes(6));
        mkdir($this->siteRoot . '/public', 0o700, true);
        file_put_contents($this->siteRoot . '/routes.json', '{"\/":"index.html","\/about":"about.html"}');
        file_put_contents($this->siteRoot . '/route_aliases.json', '{"\/about-us":"\/about"}');
    }

    protected function tearDown(): void
    {
        foreach (glob($this->siteRoot . '/public/*') ?: [] as $file) {
            unlink($file);
        }
        unlink($this->siteRoot . '/routes.json');
        unlink($this->siteRoot . '/route_aliases.json');
        rmdir($this->siteRoot . '/public');
        rmdir($this->siteRoot);
    }

    public function testCommandGeneratesSeoFilesFromCanonicalRoutes(): void
    {
        $config = $this->createMock(ConfigInterface::class);
        $config->method('env')->with('APP_URL')->willReturn('https://example.test');
        $output = $this->createMock(OutputInterface::class);
        $output->expects(self::once())->method('writeln')->with('Сгенерированы sitemap.xml и robots.txt.');

        $command = new GenerateStaticSeoCommand($this->siteRoot, $this->siteRoot . '/public', $config);

        self::assertSame(0, $command->handle(
            $this->createMock(InputInterface::class),
            $output,
        ));

        $sitemap = (string) file_get_contents($this->siteRoot . '/public/sitemap.xml');
        self::assertStringContainsString('<loc>https://example.test/about</loc>', $sitemap);
        self::assertStringNotContainsString('/about-us', $sitemap);
        self::assertFileExists($this->siteRoot . '/public/robots.txt');
    }
}
