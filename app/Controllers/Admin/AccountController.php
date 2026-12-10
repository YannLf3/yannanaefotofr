<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Models\User;

final class AccountController extends AdminController
{
    protected string $nav = 'account';
    private const MIN_LENGTH = 12;

    public function edit(Request $request): Response
    {
        return $this->view('account');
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
            return $this->view('account', ['errors' => $validator->errors()], 422);
        }

        User::updatePassword(Auth::id(), $new);
        Session::regenerate();
        Csrf::rotate();
        Auth::refreshFingerprint(); // les autres sessions de ce compte sont fermées, pas celle-ci

        return $this->redirectWith('/admin/compte', 'success', 'Mot de passe modifié.');
    }
}
