<?php

declare(strict_types=1);

namespace Modules\Seo\Console;

use Modules\Seo\Exception\SeoException;
use Modules\Seo\StaticSeoGenerator;
use VEngine\System\Config\ConfigInterface;
use VEngine\System\Console\Command;
use VEngine\System\Console\InputInterface;
use VEngine\System\Console\OutputInterface;
use VEngine\System\Router\StaticRouteLoader;

final class GenerateStaticSeoCommand extends Command
{
    public function __construct(
        private readonly string $siteRoot,
        private readonly string $publicPath,
        private readonly ConfigInterface $config,
    ) {
        parent::__construct('seo:generate', 'Сгенерировать sitemap.xml и robots.txt для static-сайта.');
    }

    public function handle(InputInterface $input, OutputInterface $output): int
    {
        $baseUrl = $this->config->env('APP_URL');
        if (!is_string($baseUrl) || $baseUrl === '') {
            throw new SeoException('APP_URL обязателен для генерации static SEO-файлов');
        }

        $definitions = (new StaticRouteLoader())->loadDefinitions(
            $this->siteRoot . '/routes.json',
            $this->siteRoot . '/route_aliases.json',
        );
        (new StaticSeoGenerator())->generate(
            $this->publicPath,
            $baseUrl,
            $definitions['routes'],
            $definitions['aliases'],
        );

        $output->writeln('Сгенерированы sitemap.xml и robots.txt.');
        return 0;
    }
}
