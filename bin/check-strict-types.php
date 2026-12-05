<?php

declare(strict_types=1);

$roots = ['app', 'config', 'modules', 'sites', 'src', 'tests'];
$failures = [];

foreach ($roots as $root) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
    );
    foreach ($iterator as $file) {
        if (!$file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }
        if (str_contains(str_replace('\\', '/', $file->getPathname()), '/views/')) {
            continue;
        }
        $contents = file_get_contents($file->getPathname());
        if ($contents === false || !preg_match('/^<\?php\s*\R*declare\s*\(\s*strict_types\s*=\s*1\s*\)\s*;/', $contents)) {
            $failures[] = $file->getPathname();
        }
    }
}

if ($failures !== []) {
    fwrite(STDERR, "Файлы без declare(strict_types=1):\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, "  {$failure}\n");
    }
    exit(1);
}

echo "Все PHP-файлы содержат declare(strict_types=1).\n";
