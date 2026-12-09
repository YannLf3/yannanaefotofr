<?php

declare(strict_types=1);

namespace App\Controllers\Front;

use App\Controllers\Controller;
use App\Core\Request;
use App\Core\Response;

/** Accueil. Phase 1 : squelette ; les sections branchées sur la base arrivent en phase 3. */
final class HomeController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->render('front/home', ['title' => null]);
    }
}
