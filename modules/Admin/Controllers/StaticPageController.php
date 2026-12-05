<?php

declare(strict_types=1);

namespace Modules\Admin\Controllers;

use App\Controllers\AbstractController;
use Modules\Admin\Services\StaticPageException;
use Modules\Admin\Services\StaticPageService;
use VEngine\System\Http\RequestInterface;
use VEngine\System\Http\ResponseInterface;
use VEngine\System\Router\RouterInterface;
use VEngine\System\View\ViewInterface;

final class StaticPageController extends AbstractController
{
    public function __construct(
        RouterInterface $router,
        ViewInterface $view,
        private readonly StaticPageService $pages,
    ) {
        parent::__construct($router, $view);
    }

    public function index(RequestInterface $request): ResponseInterface
    {
        /** @var array<string, mixed> $adminUser */
        $adminUser = $request->attribute('admin.user', []);
        $selectedRoute = $request->query('route');
        $newPage = $request->query('new') === '1';

        return $this->view('@Admin/pages', [
            'title'     => 'Static-страницы',
            'adminUser' => $adminUser,
            'newPage'   => $newPage,
            'pageData'  => $this->pages->listing(is_string($selectedRoute) ? $selectedRoute : null, $newPage),
        ], '@Admin/layout');
    }

    public function save(RequestInterface $request): ResponseInterface
    {
        $originalRoute = $request->input('original_route');
        $route = $request->input('route');
        $file = $request->input('file');
        $content = $request->input('content');
        $mode = $request->input('mode');
        $blocks = $request->input('blocks');

        if (
            !is_string($route)
            || !is_string($file)
            || !is_string($content)
            || !is_string($mode)
            || ($originalRoute !== null && !is_string($originalRoute))
            || ($blocks !== null && !is_string($blocks))
        ) {
            $this->view->flash('error', 'Форма страницы содержит некорректные данные.');
            return $this->redirectToRoute('admin.pages');
        }

        $newFile = $request->input('new_file');
        if (is_string($newFile) && trim($newFile) !== '') {
            $file = trim($newFile);
        }

        try {
            $this->pages->save(
                is_string($originalRoute) && $originalRoute !== '' ? $originalRoute : null,
                trim($route),
                trim($file),
                $content,
                $mode,
                is_string($blocks) ? $blocks : null,
            );
            $this->view->flash('success', 'Static-страница сохранена.');
            return $this->redirect($this->router->route('admin.pages') . '?route=' . rawurlencode(trim($route)));
        } catch (StaticPageException $exception) {
            $this->view->flash('error', $exception->getMessage());
            return $this->redirectToRoute('admin.pages');
        }
    }
}
