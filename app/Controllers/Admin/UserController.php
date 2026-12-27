<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\User;

/**
 * Page « Comptes » : les comptes du back office (Yann, Anaé).
 *
 * - Donner un nouveau mot de passe à l'autre compte (oubli, compte verrouillé) :
 *   ses sessions ouvertes sont fermées (voir Auth) et le verrou est levé.
 * - Créer un compte.
 * Chaque action demande le mot de passe de la personne connectée : un ordinateur
 * resté ouvert ne suffit pas pour prendre la main sur un compte.
 * Pas de rôles : tous les comptes voient et modifient tout.
 */
final class UserController extends AdminController
{
    protected string $nav = 'users';
    private const MIN_LENGTH = 12;

    public function index(Request $request): Response
    {
        return $this->page();
    }

    public function resetPassword(Request $request): Response
    {
        $target = User::find($this->id($request)) ?? throw new HttpException(404);
        if ((int) $target['id'] === Auth::id()) {
            return $this->redirectWith('/admin/compte', 'info', 'Pour votre propre mot de passe, passez par « Mon compte ».');
        }

        $validator = new Validator();
        $prefix = 'reset' . (int) $target['id']; // un formulaire par compte : clés d'erreur distinctes
        $this->checkCurrentPassword($request, $validator, $prefix);
        $password = $this->newPassword($request, $validator, $prefix);

        if ($validator->fails()) {
            return $this->page($validator->errors(), (int) $target['id'], 422);
        }

        User::resetPassword((int) $target['id'], $password);
        if (($request->post['disable_totp'] ?? '') === '1') {
            User::disableTotp((int) $target['id']); // téléphone perdu et plus de code de secours
        }

        return $this->redirectWith('/admin/comptes', 'success',
            'Nouveau mot de passe enregistré pour ' . $target['display_name'] . '. Transmettez-le de vive voix ou par un canal sûr, pas par e-mail.');
    }

    public function store(Request $request): Response
    {
        $validator = new Validator();
        $email = $validator->email('new.email', $this->input($request, 'email'), true, 'E-mail');
        $name = $validator->text('new.display_name', $this->input($request, 'display_name'), 80, true, 'Prénom affiché');
        if ($email !== '' && User::findByEmail($email) !== null) {
            $validator->addError('new.email', 'Un compte existe déjà avec cet e-mail.');
        }
        $this->checkCurrentPassword($request, $validator, 'new');
        $password = $this->newPassword($request, $validator, 'new');

        if ($validator->fails()) {
            return $this->page($validator->errors(), null, 422, ['email' => $email, 'display_name' => $name]);
        }

        User::create($email, $name, $password);

        return $this->redirectWith('/admin/comptes', 'success', 'Compte créé pour ' . $name . '.');
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, string> $old valeurs du formulaire de création à réafficher
     */
    private function page(array $errors = [], ?int $openId = null, int $status = 200, array $old = []): Response
    {
        return $this->view('users', [
            'users'  => User::all(),
            'me'     => Auth::id(),
            'errors' => $errors,
            'openId' => $openId,
            'old'    => $old,
        ], $status);
    }

    /** Re-authentification, limitée en nombre d'essais (comme la connexion). */
    private function checkCurrentPassword(Request $request, Validator $validator, string $prefix): void
    {
        if (!RateLimiter::hit('reauth', $request->ip, 10, 900)) {
            $validator->addError($prefix . '.current', 'Trop d’essais. Réessayez dans 15 minutes.');

            return;
        }
        $me = User::find(Auth::id());
        $current = is_string($request->post['current'] ?? null) ? $request->post['current'] : '';
        if ($me === null || !password_verify($current, (string) $me['password_hash'])) {
            $validator->addError($prefix . '.current', 'Votre mot de passe est incorrect.');
        }
    }

    private function newPassword(Request $request, Validator $validator, string $prefix): string
    {
        $new = is_string($request->post['password'] ?? null) ? $request->post['password'] : '';
        $confirm = is_string($request->post['confirm'] ?? null) ? $request->post['confirm'] : '';
        if (mb_strlen($new) < self::MIN_LENGTH) {
            $validator->addError($prefix . '.password', 'Le mot de passe doit faire au moins ' . self::MIN_LENGTH . ' caractères. Une phrase de quatre mots fonctionne très bien.');
        } elseif (mb_strlen($new) > 200) {
            $validator->addError($prefix . '.password', 'Le mot de passe est trop long (200 caractères maximum).');
        } elseif ($new !== $confirm) {
            $validator->addError($prefix . '.confirm', 'Les deux saisies ne sont pas identiques.');
        }

        return $new;
    }
}
