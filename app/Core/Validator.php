<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Validation des saisies du BO. Principe : liste blanche — on dit ce qui est
 * valide, tout le reste est refusé avec un message compréhensible par Anaé.
 * Les erreurs sont rangées par nom de champ pour s'afficher sous le bon champ.
 */
final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    /** Valeur scalaire d'un formulaire : un tableau (champ[]=…) est refusé. */
    public static function scalar(mixed $value): string
    {
        return is_string($value) ? trim(str_replace("\r\n", "\n", $value)) : '';
    }

    public function text(string $field, string $value, int $max, bool $required, string $label): string
    {
        if ($required && $value === '') {
            $this->errors[$field] = "« {$label} » est obligatoire.";
        } elseif (mb_strlen($value) > $max) {
            $this->errors[$field] = "« {$label} » est trop long ({$max} caractères maximum).";
        } elseif (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $value)) {
            $this->errors[$field] = "« {$label} » contient des caractères invalides.";
        }

        return $value;
    }

    /** Texte riche déjà nettoyé par RichText::sanitize ; la limite porte sur le texte, pas sur le JSON. */
    public function richText(string $field, string $value, int $max, bool $required, string $label): string
    {
        if ($required && $value === '') {
            $this->errors[$field] = "« {$label} » est obligatoire.";
        } elseif ($max > 0 && RichText::length($value) > $max) {
            $this->errors[$field] = "« {$label} » est trop long ({$max} caractères maximum, mise en forme non comptée).";
        }

        return $value;
    }

    public function slug(string $field, string $value, bool $required, string $label = 'Adresse de la page'): string
    {
        if ($value === '' && !$required) {
            return '';
        }
        if (!Slug::valid($value)) {
            $this->errors[$field] = "« {$label} » : lettres minuscules sans accent, chiffres et tirets uniquement (ex. paysages-des-dolomites).";
        }

        return $value;
    }

    /** URL https obligatoire (lien Patreon, réseaux sociaux). */
    public function httpsUrl(string $field, string $value, bool $required, string $label): string
    {
        if ($value === '') {
            if ($required) {
                $this->errors[$field] = "« {$label} » est obligatoire.";
            }

            return '';
        }
        $parts = parse_url($value);
        if (filter_var($value, FILTER_VALIDATE_URL) === false || strlen($value) > 500
            || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user'])) {
            $this->errors[$field] = "« {$label} » doit être une adresse complète commençant par https://";
        }

        return $value;
    }

    public function email(string $field, string $value, bool $required, string $label): string
    {
        if ($value === '' && !$required) {
            return '';
        }
        if (filter_var($value, FILTER_VALIDATE_EMAIL) === false || strlen($value) > 190) {
            $this->errors[$field] = "« {$label} » n'est pas une adresse e-mail valide.";
        }

        return $value;
    }

    /** @param list<string> $allowed */
    public function in(string $field, string $value, array $allowed, string $label): string
    {
        if (!in_array($value, $allowed, true)) {
            $this->errors[$field] = "Valeur invalide pour « {$label} ».";
        }

        return $value;
    }

    public function addError(string $field, string $message): void
    {
        $this->errors[$field] = $message;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }
}
