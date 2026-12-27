<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\RichText;
use App\Core\Session;
use App\Core\Slug;
use App\Core\Validator;
use App\Models\Message;
use App\Models\Translation;
use App\Models\TranslationReview;

/** Base des écrans du back office : layout admin, messages flash, réponses JSON. */
abstract class AdminController extends Controller
{
    /** Entrée du menu latéral à mettre en évidence. */
    protected string $nav = '';

    /** @param array<string, mixed> $data */
    protected function view(string $template, array $data = [], int $status = 200): Response
    {
        $data += [
            'user'   => Auth::user(),
            'flash'  => Session::pullFlash(),
            'unread' => Message::unreadCount(),
            'nav'    => $this->nav,
            'errors' => [],
        ];

        return $this->render('admin/' . $template, $data, $status, 'layouts/admin');
    }

    /** Redirection après un POST, avec message (schéma Post/Redirect/Get). */
    protected function redirectWith(string $path, string $type, string $message): Response
    {
        Session::flash($type, $message);

        return Response::redirect($path, 303);
    }

    protected function input(Request $request, string $key): string
    {
        return Validator::scalar($request->post[$key] ?? '');
    }

    /** @return array<string, mixed> champ tableau d'un formulaire (ex. fr[title]) */
    protected function inputArray(Request $request, string $key): array
    {
        $value = $request->post[$key] ?? [];

        return is_array($value) ? $value : [];
    }

    protected function wantsJson(Request $request): bool
    {
        return str_contains($request->header('accept'), 'application/json');
    }

    /** @param array<string, mixed> $data */
    protected function json(array $data, int $status = 200): Response
    {
        return new Response(
            (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $status,
            ['Content-Type' => 'application/json; charset=UTF-8'],
        );
    }

    protected function id(Request $request): int
    {
        return (int) ($request->attributes['id'] ?? 0);
    }

    /**
     * Lit et valide les champs traduits d'un formulaire (t[fr][title], t[en][title]…).
     *
     * Règles : en français, les champs « required » sont obligatoires. Dans une autre
     * langue, ils ne le deviennent que si au moins un champ de cette langue est rempli
     * (traduction commencée) ; sinon la langue reste « à traduire ».
     * Un slug vide est fabriqué à partir du champ indiqué par 'from' (souvent le titre).
     *
     * @param array<string, array<string, mixed>> $fields déclaration des champs (code, jamais saisie)
     * @return array<string, array<string, string|null>> [lang => [champ => valeur]]
     */
    protected function translationsInput(Request $request, array $fields, Validator $validator): array
    {
        $raw = $this->inputArray($request, 't');
        $default = $this->app->i18n->default();
        $result = [];

        foreach ($this->app->i18n->codes() as $lang) {
            $data = is_array($raw[$lang] ?? null) ? $raw[$lang] : [];
            $values = [];
            foreach ($fields as $name => $def) {
                $value = Validator::scalar($data[$name] ?? '');
                $values[$name] = ($def['type'] ?? 'text') === 'richtext' ? RichText::sanitize($value) : $value;
            }
            // Un champ « alone » (lieu d'une photo, rempli automatiquement) ne suffit pas à
            // commencer une traduction : il n'impose pas les champs obligatoires de la langue.
            $started = array_filter($values, fn ($v, $k) => $v !== '' && empty($fields[$k]['alone']), ARRAY_FILTER_USE_BOTH) !== [];

            foreach ($fields as $name => $def) {
                $type = $def['type'] ?? 'text';
                if ($type === 'slug' && $values[$name] === '' && !empty($def['from']) && $values[$def['from']] !== '') {
                    $values[$name] = Slug::from($values[$def['from']]);
                }
                $required = !empty($def['required']) && ($lang === $default || $started);
                $key = $lang . '.' . $name;
                $label = $def['label'] . ' (' . strtoupper($lang) . ')';

                if ($type === 'slug') {
                    $validator->slug($key, $values[$name], $required, $label);
                } elseif ($type === 'richtext') {
                    $validator->richText($key, $values[$name], (int) ($def['max'] ?? 0), $required, $label);
                } else {
                    $validator->text($key, $values[$name], (int) ($def['max'] ?? 255), $required, $label);
                }
                if ($values[$name] === '' && empty($def['required'])) {
                    $values[$name] = null; // colonne facultative : NULL plutôt que chaîne vide
                }
            }
            $result[$lang] = $values;
        }

        return $result;
    }

    /** Langues « à revoir » d'un formulaire de contenu (onglets des traductions). */
    protected function shareReview(string $table, mixed $id): void
    {
        $this->app->view->share('stale', $id !== null ? TranslationReview::staleLangs($table, (int) $id) : []);
    }

    /** Cases « Toujours correcte » cochées : à appeler après un enregistrement réussi. */
    protected function confirmReviewed(Request $request, string $table, int $id): void
    {
        foreach (array_intersect(Translation::otherLangs(), $this->inputArray($request, 'review_ok')) as $lang) {
            TranslationReview::confirm($table, $id, $lang);
        }
    }

    /** Erreur de doublon SQL (slug déjà pris dans cette langue). */
    protected function isDuplicate(\PDOException $e): bool
    {
        return ($e->errorInfo[1] ?? null) === 1062;
    }
}
