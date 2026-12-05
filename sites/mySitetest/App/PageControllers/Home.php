<?php

declare(strict_types=1);

namespace Sites\mySitetest\App\PageControllers;

use App\Controllers\AbstractController;
use VEngine\System\Http\ResponseInterface;

final class Home extends AbstractController
{
    public function head(): ResponseInterface
    {
        return $this->view('home', [
            'title'       => 'VampqweHub — Социальная сеть',
            'description' => 'Социальная сеть',
        ]);
    }

    public function header(): ResponseInterface
    {
        return $this->view('header', [], null);
    }
}
