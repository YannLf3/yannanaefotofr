<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Csrf;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Totp;
use App\Core\Validator;
use App\Models\User;

final class AccountController extends AdminController
{
    protected string $nav = 'account';
    private const MIN_LENGTH = 12;
    private const SETUP = 'totp_setup'; // secret proposé, pas encore confirmé par un code

    public function edit(Request $request): Response
    {
        return $this->page();
    }

    /** Étape 1 : mot de passe vérifié, on affiche un secret à entrer dans l'application. */
    public function prepareTotp(Request $request): Response
    {
        if ($error = $this->passwordError($request)) {
            return $this->page(['totp_password' => $error], 422);
        }
        Session::set(self::SETUP, Totp::newSecret());

        return $this->redirectWith('/admin/compte#double-authentification', 'info', 'Ajoutez la clé dans votre application, puis saisissez le code affiché.');
    }

    /** Étape 2 : un premier code prouve que l'application est bien réglée. */
    public function enableTotp(Request $request): Response
    {
        $secret = Session::get(self::SETUP);
        if (!is_string($secret)) {
            return $this->redirectWith('/admin/compte', 'info', 'Recommencez l’activation.');
        }
        $step = Totp::matchingStep($secret, str_replace(' ', '', $this->input($request, 'code')));
        if ($step === null) {
            return $this->page(['totp_code' => 'Code incorrect. Vérifiez la clé saisie et l’heure de votre téléphone.'], 422);
        }
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
            $hex = bin2hex(random_bytes(5));
            $codes[] = substr($hex, 0, 5) . '-' . substr($hex, 5);
        }
        User::enableTotp(Auth::id(), Totp::encrypt($secret, (string) Config::get('app.key')), $step, $codes);
        Session::forget(self::SETUP);

        return $this->page([], 200, $codes); // affichés cette seule fois
    }

    public function disableTotp(Request $request): Response
    {
        if ($error = $this->passwordError($request)) {
            return $this->page(['totp_password' => $error], 422);
        }
        User::disableTotp(Auth::id());

        return $this->redirectWith('/admin/compte', 'success', 'Double authentification désactivée.');
    }

    /**
     * @param array<string, string> $errors
     * @param list<string> $recovery codes de secours qui viennent d'être créés
     */
    private function page(array $errors = [], int $status = 200, array $recovery = []): Response
    {
        $enabled = User::totp(Auth::id()) !== null;
        $secret = $enabled ? null : Session::get(self::SETUP);

        return $this->view('account', [
            'errors'   => $errors,
            'enabled'  => $enabled,
            'secret'   => $secret,
            'uri'      => $secret !== null ? Totp::uri($secret, (string) (Auth::user()['email'] ?? ''), brand('name')) : null,
            'recovery' => $recovery,
        ], $status);
    }

    private function passwordError(Request $request): ?string
    {
        if (!RateLimiter::hit('reauth', $request->ip, 10, 900)) {
            return 'Trop d’essais. Réessayez dans 15 minutes.';
        }
        $user = User::find(Auth::id());
        $current = is_string($request->post['current'] ?? null) ? $request->post['current'] : '';

        return $user !== null && password_verify($current, (string) $user['password_hash']) ? null : 'Votre mot de passe est incorrect.';
    }

    public function update(Request $request): Response
    {
        $current = (string) ($request->post['current'] ?? '');
        $new = (string) ($request->post['password'] ?? '');
        $confirm = (string) ($request->post['confirm'] ?? '');
        $user = User::find(Auth::id());
        $validator = new Validator();

        if ($user === null || !password_verify($current, (string) $user['password_hash'])) {
            $validator->addError('current', 'Le mot de passe actuel est incorrect.');
        }
        if (mb_strlen($new) < self::MIN_LENGTH) {
            $validator->addError('password', 'Le nouveau mot de passe doit faire au moins ' . self::MIN_LENGTH . ' caractères. Une phrase de quatre mots fonctionne très bien.');
        } elseif (mb_strlen($new) > 200) {
            $validator->addError('password', 'Le nouveau mot de passe est trop long (200 caractères maximum).');
        } elseif ($new !== $confirm) {
            $validator->addError('confirm', 'Les deux saisies ne sont pas identiques.');
        }

        if ($validator->fails()) {
            return $this->page($validator->errors(), 422);
        }

        User::updatePassword(Auth::id(), $new);
        Session::regenerate();
        Csrf::rotate();
        Auth::refreshFingerprint(); // les autres sessions de ce compte sont fermées, pas celle-ci

        return $this->redirectWith('/admin/compte', 'success', 'Mot de passe modifié.');
    }
}
