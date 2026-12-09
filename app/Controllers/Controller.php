<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Response;

/** Base commune des contrôleurs : accès à l'application et rendu de vue. */
abstract class Controller
{
    public function __construct(protected readonly App $app)
    {
    }

    /** @param array<string, mixed> $data */
    protected function render(string $template, array $data = [], int $status = 200, ?string $layout = 'layouts/front'): Response
    {
        return Response::html($this->app->view->render($template, $data, $layout), $status);
    }
}
