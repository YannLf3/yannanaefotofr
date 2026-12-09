<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Requête HTTP entrante, figée à la création (pas de lecture directe de
 * $_GET/$_POST/$_SERVER ailleurs dans le code : un seul point d'entrée à auditer).
 */
final class Request
{
    /** Paramètres de route ({slug}…), renseignés par App après le routage. */
    /** @var array<string, string> */
    public array $attributes = [];

    /** Nom de la route trouvée (ex. 'gallery.category'). */
    public string $routeName = '';

    /**
     * @param array<string, mixed>  $query
     * @param array<string, mixed>  $post
     * @param array<string, string> $headers  noms en minuscules
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query,
        public readonly array $post,
        public readonly array $headers,
        public readonly string $ip,
        public readonly bool $secure,
    ) {
    }

    public static function fromGlobals(): self
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = (string) (parse_url($uri, PHP_URL_PATH) ?? '/');

        // Chemin invalide (octet nul, trop long) : on le neutralise, le routeur renverra 404.
        if (str_contains($path, "\0") || strlen($path) > 2000 || $path === '') {
            $path = '/__invalid__';
        }

        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with((string) $key, 'HTTP_')) {
                $headers[strtolower(str_replace('_', '-', substr((string) $key, 5)))] = (string) $value;
            }
        }

        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ($headers['x-forwarded-proto'] ?? '') === 'https';

        return new self(
            method: strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            path: $path,
            query: $_GET,
            post: $_POST,
            headers: $headers,
            ip: (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            secure: $secure,
        );
    }

    /**
     * Fichiers envoyés sous un nom de champ (simple ou multiple « photos[] »),
     * remis à plat en une liste homogène.
     *
     * @return list<array{name: string, tmp_name: string, error: int, size: int}>
     */
    public function files(string $field): array
    {
        $raw = $_FILES[$field] ?? null;
        if (!is_array($raw) || !isset($raw['tmp_name'])) {
            return [];
        }
        $files = [];
        foreach ((array) $raw['tmp_name'] as $i => $tmp) {
            $files[] = [
                'name'     => (string) ((array) $raw['name'])[$i],
                'tmp_name' => (string) $tmp,
                'error'    => (int) ((array) $raw['error'])[$i],
                'size'     => (int) ((array) $raw['size'])[$i],
            ];
        }

        return $files;
    }

    /** Corps brut de la requête (JSON envoyé par fetch/sendBeacon), limité à 64 Ko. */
    public function body(): string
    {
        return (string) file_get_contents('php://input', false, null, 0, 65536);
    }

    public function header(string $name, string $default = ''): string
    {
        return $this->headers[strtolower($name)] ?? $default;
    }

    /** Valeur scalaire de la query string ; un tableau (?a[]=1) est refusé. */
    public function queryString(string $key, string $default = ''): string
    {
        $value = $this->query[$key] ?? $default;

        return is_string($value) ? $value : $default;
    }
}
