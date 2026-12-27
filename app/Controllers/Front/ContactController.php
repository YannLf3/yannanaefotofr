<?php

declare(strict_types=1);

namespace App\Controllers\Front;

use App\Core\Config;
use App\Core\Notifier;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\RichText;
use App\Models\Message;
use App\Models\Section;
use App\Models\Setting;

/**
 * Formulaire de contact. Fonctionne sans JavaScript ; les messages arrivent dans
 * le BO (« Messages »). Un avertissement sans données personnelles peut être envoyé
 * à l'équipe (voir Notifier).
 *
 * Le site public ne pose AUCUN cookie, donc pas de jeton CSRF en session. À la place :
 *  1. Jeton sans état « horodatage.signature » : HMAC-SHA256 de l'heure d'affichage avec
 *     APP_KEY. Impossible à fabriquer sans la clé ; il expire après 2 h.
 *  2. En-tête Origin vérifié : un autre site ne peut pas poster à notre place.
 *  3. Pot de miel : un champ caché que seuls les robots remplissent.
 *  4. Envoi trop rapide (< 3 s après l'affichage) : robot, ignoré.
 *  5. Limite : 5 messages par heure et par connexion (IP hachée, jamais stockée).
 * Après l'envoi : redirection (motif PRG) pour qu'un rechargement ne renvoie pas le message.
 */
final class ContactController extends FrontController
{
    private const TOKEN_MIN_AGE = 3;
    private const TOKEN_MAX_AGE = 7200;
    private const MAX_PER_HOUR = 5;

    public function show(Request $request): Response
    {
        return $this->form($request, [], ['name' => '', 'email' => '', 'message' => ''], $request->queryString('sent') === '1');
    }

    public function send(Request $request): Response
    {
        $host = explode(':', $request->header('host'))[0];
        $origin = $request->header('origin');
        if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== $host) {
            return new Response('', 403);
        }

        $input = [
            'name'    => trim($this->field($request, 'name')),
            'email'   => trim($this->field($request, 'email')),
            'message' => trim(str_replace("\r\n", "\n", $this->field($request, 'message'))),
        ];
        $sentUrl = route('contact') . '?sent=1';

        // Robot probable : on fait comme si tout s'était bien passé, sans rien enregistrer.
        $age = $this->tokenAge($this->field($request, 'token'));
        if ($this->field($request, 'website') !== '' || ($age !== null && $age < self::TOKEN_MIN_AGE)) {
            return Response::redirect($sentUrl, 303);
        }

        $errors = [];
        if ($age === null || $age > self::TOKEN_MAX_AGE) {
            $errors['form'] = t('contact.error_expired');
        }
        if ($input['name'] === '' || mb_strlen($input['name']) > 120) {
            $errors['name'] = t('contact.error_name');
        }
        if (mb_strlen($input['email']) > 254 || filter_var($input['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = t('contact.error_email');
        }
        $length = mb_strlen($input['message']);
        if ($length < 10 || $length > 5000) {
            $errors['message'] = t('contact.error_message');
        }
        if ($errors !== []) {
            return $this->form($request, $errors, $input, false, 422);
        }

        // Compté seulement pour un envoi valide : une faute de frappe ne consomme pas le quota.
        if (!RateLimiter::hit('contact', $request->ip, self::MAX_PER_HOUR, 3600)) {
            return $this->form($request, ['form' => t('contact.error_rate')], $input, false, 429);
        }

        Message::create($input['name'], $input['email'], $input['message'], $this->app->i18n->current());
        Notifier::newMessage();

        return Response::redirect($sentUrl, 303);
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, string> $values
     */
    private function form(Request $request, array $errors, array $values, bool $sent, int $status = 200): Response
    {
        $lang = $this->app->i18n->current();
        $section = Section::content('contact.intro', $lang);

        return $this->render('front/contact', [
            'title'       => ($errors !== [] ? t('contact.errors_title') . ' — ' : '') . t('nav.contact'),
            // Texte d'intro du BO s'il existe, sinon une description fixe (jamais de page sans)
            'description' => RichText::plainText((string) $section['body']) ?: t('contact.description'),
            // La page « message envoyé » n'a rien à faire dans les moteurs
            'noindex'     => $sent,
            'section'     => $section,
            'errors'      => $errors,
            'values'      => $values,
            'sent'        => $sent,
            'token'       => $this->token(),
            'directEmail' => (string) Setting::get('contact_email'),
            'contentLang' => $section['translated'] ? null : $this->app->i18n->default(),
        ], $status);
    }

    private function field(Request $request, string $name): string
    {
        $value = $request->post[$name] ?? '';

        return is_string($value) ? $value : '';
    }

    /** Jeton « horodatage.signature » (voir le commentaire de la classe). */
    private function token(): string
    {
        $time = (string) time();

        return $time . '.' . hash_hmac('sha256', 'contact|' . $time, (string) Config::get('app.key'));
    }

    /** Âge du jeton en secondes, ou null s'il est absent ou falsifié. */
    private function tokenAge(string $token): ?int
    {
        if (preg_match('/^(\d{10})\.([0-9a-f]{64})$/', $token, $m) !== 1) {
            return null;
        }
        $expected = hash_hmac('sha256', 'contact|' . $m[1], (string) Config::get('app.key'));
        if (!hash_equals($expected, $m[2])) { // comparaison à temps constant
            return null;
        }
        $age = time() - (int) $m[1];

        return $age >= 0 ? $age : null;
    }
}
