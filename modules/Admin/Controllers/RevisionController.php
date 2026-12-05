<?php

declare(strict_types=1);

namespace Modules\Admin\Controllers;

use VEngine\System\Http\RequestInterface;
use VEngine\System\Http\ResponseInterface;
use Modules\Admin\Services\SiteRevisionService;
use VEngine\System\View\ViewInterface;
use VEngine\System\Router\RouterInterface;
use App\Controllers\AbstractController;

final class RevisionController extends AbstractController
{
    public function __construct(
        RouterInterface $router,
        ViewInterface $view,
    ) {
        parent::__construct($router, $view);
    }

    public function index(RequestInterface $request): ResponseInterface
    {
        $root = dirname(__DIR__, 3);
        $currentSiteName = $_ENV['APP_SITE'] ?? $_SERVER['APP_SITE'] ?? 'Corporate';
        $engineMode = $_ENV['ENGINE_MODE'] ?? $_SERVER['ENGINE_MODE'] ?? 'default';

        $sitesRoot = $root . '/sites';
        $siteRoot = $sitesRoot . '/' . $currentSiteName;

        $revisionService = new SiteRevisionService(
            sitesRoot: $sitesRoot,
            siteRoot: $siteRoot,
            currentSiteName: $currentSiteName,
            engineMode: $engineMode,
        );

        $data = $revisionService->collect();

        return $this->view('@Admin/revision', [
            'title'     => 'Ревизия сайтов',
            'sites'     => $data['sites'],
            'current_site' => $data['current_site'],
            'site_count' => $data['site_count'],
        ], '@Admin/layout');
    }
}
