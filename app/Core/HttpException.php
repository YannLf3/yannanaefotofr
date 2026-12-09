<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Erreur HTTP « attendue » (404, 405…). Attrapée par App, qui affiche la page
 * d'erreur localisée correspondante. Le message n'est jamais montré au visiteur.
 */
final class HttpException extends \RuntimeException
{
    /** @param array<string, string> $headers */
    public function __construct(
        public readonly int $status,
        string $message = '',
        public readonly array $headers = [],
    ) {
        parent::__construct($message, $status);
    }
}
