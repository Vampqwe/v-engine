<?php

declare(strict_types=1);

namespace Tests\Unit;

use Modules\Admin\Services\SiteRevisionService;
use PHPUnit\Framework\TestCase;

final class SiteRevisionServiceTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/vengine-revision-' . bin2hex(random_bytes(6));
        mkdir($this->root . '/sites/TestSite/views/partials', 0o700, true);
        mkdir($this->root . '/sites/TestSite/pages', 0o700, true);
        mkdir($this->root . '/sites/TestSite/public', 0o700, true);
        mkdir($this->root . '/sites/TestSite/routes', 0o700, true);
        mkdir($this->root . '/sites/TestSite/config', 0o700, true);

        file_put_contents(
            $this->root . '/sites/TestSite/views/partials/header.php',
            "<?php\n",
        );
        file_put_contents(
            $this->root . '/sites/TestSite/config/modules.php',
            "<?php\nreturn ['Admin'];\n",
        );
    }

    protected function tearDown(): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->root, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($iterator as $file) {
            if ($file->isDir()) {
                rmdir($file->getPathname());
            } else {
                unlink($file->getPathname());
            }
        }
        rmdir($this->root);
    }

    public function testCollectsNestedTemplateFiles(): void
    {
        $service = new SiteRevisionService(
            sitesRoot: $this->root . '/sites',
            siteRoot: $this->root . '/sites/TestSite',
            currentSiteName: 'TestSite',
            engineMode: 'default',
        );

        $data = $service->collect();

        self::assertSame(1, $data['sites']['TestSite']['template_count']);
        self::assertSame(['Admin'], $data['sites']['TestSite']['modules']);
    }
}
