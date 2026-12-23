<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Translator;
use App\Models\Translation;

/** « Proposer la traduction » : renvoie des textes à relire, n'enregistre rien. */
final class TranslateController extends AdminController
{
    public function translate(Request $request): Response
    {
        if (!Translator::configured()) {
            return $this->json(['error' => 'La traduction automatique n’est pas configurée.'], 503);
        }

        $data = json_decode($request->body(), true);
        $to = array_values(array_intersect(Translation::otherLangs(), (array) ($data['to'] ?? [])));
        $fields = [];
        foreach (array_slice((array) ($data['fields'] ?? []), 0, 20) as $field) {
            if (is_array($field) && is_string($field['name'] ?? null) && is_string($field['value'] ?? null) && $field['value'] !== '') {
                $fields[] = ['name' => $field['name'], 'rich' => ($field['rich'] ?? false) === true, 'value' => $field['value']];
            }
        }
        if ($to === [] || $fields === []) {
            return $this->json(['error' => 'Rien à traduire : remplissez d’abord le français.'], 422);
        }

        try {
            return $this->json(['translations' => Translator::fromConfig()->fields($fields, $to)]);
        } catch (\RuntimeException $e) {
            Logger::error($e->getMessage());
            $message = match ($e->getCode()) {
                403      => 'La clé de traduction est refusée : elle doit être identique dans le script et dans config/.env.',
                429      => 'Quota de traduction atteint : réessayez demain.',
                default  => 'Le service de traduction ne répond pas. Réessayez plus tard.',
            };

            return $this->json(['error' => $message], 502);
        }
    }
}
