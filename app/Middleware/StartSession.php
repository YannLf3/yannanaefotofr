<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\App;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class StartSession implements Middleware
{
    public function handle(Request $request, App $app): ?Response
    {
        Session::start($request->secure, $app->basePath . '/storage/sessions');

        return null;
    }
}
