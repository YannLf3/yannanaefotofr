<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Traduction proposée dans le back office, via un script Google Apps Script
 * déployé par le propriétaire du site (docs/traduction-apps-script.gs).
 *
 * L'appel part du serveur : l'adresse et la clé (config/.env) n'atteignent jamais
 * le navigateur. Seuls les textes saisis dans l'admin sont envoyés.
 */
final class Translator
{
    /** Caractères par appel, pour qu'un long article tienne dans le délai d'exécution. */
    private const CHUNK = 20000;

    /** @var (\Closure(string, string): array{int, string})|null */
    private ?\Closure $http;

    /** @param (callable(string, string): array{int, string})|null $http remplaçable pour les tests */
    public function __construct(private readonly string $url, private readonly string $key, ?callable $http = null)
    {
        $this->http = $http === null ? null : $http(...);
    }

    public static function configured(): bool
    {
        return str_starts_with((string) Config::get('translator.url'), 'https://script.google.com/')
            && (string) Config::get('translator.key') !== '';
    }

    public static function fromConfig(): self
    {
        return new self((string) Config::get('translator.url'), (string) Config::get('translator.key'));
    }

    /**
     * @param list<array{name: string, rich: bool, value: string}> $fields textes français
     * @param list<string> $to langues cibles
     * @return array<string, array<string, string>> [lang => [champ => traduction]]
     * @throws \RuntimeException si le service échoue (code 403 : clé refusée, 429 : quota, sinon statut HTTP)
     */
    public function fields(array $fields, array $to): array
    {
        $texts = [];
        $documents = [];
        foreach ($fields as $i => $field) {
            if ($field['rich']) {
                $clean = RichText::sanitize($field['value']);
                $documents[$i] = $clean === '' ? [] : (array) json_decode($clean, true);
                $this->walk($documents[$i], function (string &$text) use (&$texts): void {
                    $texts[] = $text;
                });
            } else {
                $texts[] = htmlspecialchars($field['value'], ENT_NOQUOTES);
            }
        }

        $translated = $this->translate($texts, $to);

        $result = [];
        foreach ($to as $lang) {
            $next = 0;
            foreach ($fields as $i => $field) {
                if ($field['rich']) {
                    $document = $documents[$i];
                    $this->walk($document, function (string &$text) use ($translated, $lang, &$next): void {
                        $text = $translated[$lang][$next++];
                    });
                    // Ce que renvoie un service extérieur est nettoyé comme une saisie.
                    $result[$lang][$field['name']] = RichText::sanitize((string) json_encode($document, JSON_UNESCAPED_UNICODE));
                } else {
                    $result[$lang][$field['name']] = trim(html_entity_decode($translated[$lang][$next++], ENT_QUOTES | ENT_HTML5));
                }
            }
        }

        return $result;
    }

    /** Applique $apply à chaque texte non vide des blocs Editor.js, toujours dans le même ordre. */
    private function walk(array &$node, \Closure $apply): void
    {
        foreach ($node as $key => &$value) {
            if (is_array($value)) {
                $this->walk($value, $apply);
            } elseif (is_string($value) && $value !== '' && in_array($key, ['text', 'caption', 'content'], true)) {
                $apply($value);
            }
        }
    }

    /**
     * @param list<string> $texts
     * @param list<string> $to
     * @return array<string, list<string>>
     */
    private function translate(array $texts, array $to): array
    {
        $result = array_fill_keys($to, []);

        $chunks = [];
        $size = 0;
        foreach ($texts as $text) {
            $length = mb_strlen($text);
            if ($chunks === [] || $size + $length > self::CHUNK || count($chunks[array_key_last($chunks)]) >= 100) {
                $chunks[] = [];
                $size = 0;
            }
            $chunks[array_key_last($chunks)][] = $text;
            $size += $length;
        }

        foreach ($chunks as $chunk) {
            // La clé voyage dans le corps, jamais dans l'adresse (journaux, proxys).
            $body = (string) json_encode([
                'key'   => $this->key,
                'from'  => (string) (Config::get('default_lang') ?? 'fr'),
                'to'    => $to,
                'texts' => $chunk,
            ], JSON_UNESCAPED_UNICODE);
            [$status, $response] = ($this->http ?? $this->send(...))($this->url, $body);
            $data = $status === 200 ? json_decode($response, true) : null;

            foreach ($to as $lang) {
                $translated = $data['translations'][$lang] ?? null;
                if (!is_array($translated) || count($translated) !== count($chunk)) {
                    // Apps Script répond toujours 200 : la cause est dans le champ « error ».
                    $code = match ($data['error'] ?? null) {
                        'forbidden' => 403,
                        'quota'     => 429,
                        default     => $status,
                    };
                    throw new \RuntimeException('Le service de traduction a échoué (' . $code . ').', $code);
                }
                array_push($result[$lang], ...array_map('strval', array_values($translated)));
            }
        }

        return $result;
    }

    /** @return array{int, string} */
    private function send(string $url, string $body): array
    {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json; charset=UTF-8'],
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_RETURNTRANSFER => true,
            // Apps Script répond par une redirection vers script.googleusercontent.com (HTTPS seulement).
            CURLOPT_FOLLOWLOCATION  => true,
            CURLOPT_MAXREDIRS       => 3,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 60,
        ]);
        $response = curl_exec($curl);

        return [(int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE), is_string($response) ? $response : ''];
    }
}
