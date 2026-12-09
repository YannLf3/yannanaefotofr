<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Réponse HTTP. Les contrôleurs RENVOIENT une Response au lieu de faire des
 * echo/header() : l'application ajoute ensuite les en-têtes de sécurité en un
 * seul endroit (App::send).
 */
final class Response
{
    /** @param array<string, string> $headers */
    public function __construct(
        public string $body = '',
        public int $status = 200,
        public array $headers = [],
    ) {
    }

    public static function html(string $body, int $status = 200): self
    {
        return new self($body, $status, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /**
     * Redirection vers un chemin INTERNE uniquement (commence par un seul « / »).
     * Empêche les redirections ouvertes du type //site-malveillant.example.
     */
    public static function redirect(string $path, int $status = 302): self
    {
        if (!str_starts_with($path, '/') || str_starts_with($path, '//') || preg_match('/[\r\n]/', $path)) {
            throw new \InvalidArgumentException('Redirection externe ou invalide refusée.');
        }

        return new self('', $status, ['Location' => $path]);
    }

    public function withHeader(string $name, string $value): self
    {
        if (preg_match('/[\r\n]/', $name . $value)) {
            throw new \InvalidArgumentException('En-tête invalide.'); // pas de découpage de réponse (CRLF)
        }
        $this->headers[$name] = $value;

        return $this;
    }
}
