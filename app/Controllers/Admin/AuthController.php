<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class AuthController extends AdminController
{
    private const GENERIC_ERROR = 'E-mail ou mot de passe incorrect. Après 5 essais manqués depuis cette connexion, patientez 15 minutes.';

    public function showLogin(Request $request): Response
    {
        if (Auth::user() !== null) {
            return Response::redirect('/admin');
        }

        return $this->render('admin/login', ['flash' => Session::pullFlash(), 'email' => ''], 200, 'layouts/admin-bare');
    }

    public function login(Request $request): Response
    {
        $email = $this->input($request, 'email');

        if (!RateLimiter::hit('login', $request->ip, 20, 900)) {
            Session::flash('error', 'Trop de tentatives depuis cette connexion. Réessayez dans 15 minutes.');

            return $this->render('admin/login', ['flash' => Session::pullFlash(), 'email' => $email], 429, 'layouts/admin-bare');
        }

        // Compté avant la vérification (des requêtes simultanées ne passent pas entre les
        // mailles), puis effacé si elle réussit : seuls les échecs consomment le quota.
        $failures = Auth::failureKey($request->ip, $email);
        if (!RateLimiter::hit('login-fail', $failures, 5, 900)) {
            Session::flash('error', self::GENERIC_ERROR);

            return $this->render('admin/login', ['flash' => Session::pullFlash(), 'email' => $email], 429, 'layouts/admin-bare');
        }

        if (!Auth::attempt($email, (string) ($request->post['password'] ?? ''))) {
            Session::flash('error', self::GENERIC_ERROR);

            return $this->render('admin/login', ['flash' => Session::pullFlash(), 'email' => $email], 422, 'layouts/admin-bare');
        }

        RateLimiter::clear('login-fail', $failures);

        return Response::redirect('/admin', 303);
    }

    public function logout(Request $request): Response
    {
        Auth::logout();

        return Response::redirect('/admin/connexion', 303);
    }
}
