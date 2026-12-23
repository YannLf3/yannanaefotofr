<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Traduction proposée dans le back office, via Azure Translator (API v3.0).
 *
 * L'appel part du serveur : la clé (config/.env) n'atteint jamais le navigateur.
 * Seuls les textes saisis dans l'admin sont envoyés, jamais de donnée de visiteur.
 */
final class Translator
{
    private const ENDPOINT = 'https://api.cognitive.microsofttranslator.com/translate?api-version=3.0&textType=html';
    /** Caractères par appel : le service en accepte 50 000, toutes langues cumulées. */
    private const CHUNK = 20000;

    /** @var (\Closure(string, list<string>, string): array{int, string})|null */
    private ?\Closure $http;

    /** @param (callable(string, list<string>, string): array{int, string})|null $http remplaçable pour les tests */
    public function __construct(private readonly string $key, private readonly string $region, ?callable $http = null)
    {
        $this->http = $http === null ? null : $http(...);
    }

    public static function configured(): bool
    {
        return (string) Config::get('translator.key') !== '';
    }

    public static function fromConfig(): self
    {
        return new self((string) Config::get('translator.key'), (string) Config::get('translator.region'));
    }

    /**
     * @param list<array{name: string, rich: bool, value: string}> $fields textes français
     * @param list<string> $to langues cibles
     * @return array<string, array<string, string>> [lang => [champ => traduction]]
     * @throws \RuntimeException si le service refuse ou ne répond pas (code = statut HTTP)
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
        $url = self::ENDPOINT . '&from=' . rawurlencode((string) (Config::get('default_lang') ?? 'fr'));
        foreach ($to as $lang) {
            $url .= '&to=' . rawurlencode($lang);
        }
        $headers = ['Ocp-Apim-Subscription-Key: ' . $this->key, 'Content-Type: application/json; charset=UTF-8'];
        if ($this->region !== '') {
            $headers[] = 'Ocp-Apim-Subscription-Region: ' . $this->region;
        }

        $chunks = [];
        $size = 0;
        foreach ($texts as $text) {
            $length = mb_strlen($text);
            if ($chunks === [] || $size + $length > self::CHUNK || count($chunks[array_key_last($chunks)]) >= 100) {
                $chunks[] = [];
                $size = 0;
            }
            $chunks[array_key_last($chunks)][] = ['Text' => $text];
            $size += $length;
        }

        foreach ($chunks as $chunk) {
            [$status, $body] = ($this->http ?? $this->send(...))($url, $headers, (string) json_encode($chunk, JSON_UNESCAPED_UNICODE));
            $items = $status === 200 ? json_decode($body, true) : null;
            if (!is_array($items) || count($items) !== count($chunk)) {
                throw new \RuntimeException('Le service de traduction a répondu ' . $status . '.', $status);
            }
            foreach ($items as $item) {
                $byLang = array_column($item['translations'] ?? [], 'text', 'to');
                foreach ($to as $lang) {
                    $result[$lang][] = (string) ($byLang[$lang] ?? '');
                }
            }
        }

        return $result;
    }

    /** @param list<string> $headers @return array{int, string} */
    private function send(string $url, array $headers, string $body): array
    {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 15,
        ]);
        $response = curl_exec($curl);

        return [(int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE), is_string($response) ? $response : ''];
    }
}
