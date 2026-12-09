<?php

declare(strict_types=1);

namespace App\Core;

/** Le routeur demande une redirection permanente vers l'URL normalisée (interne). */
final class RedirectException extends \RuntimeException
{
    public function __construct(public readonly string $location)
    {
        parent::__construct('Redirection vers ' . $location);
    }
}
