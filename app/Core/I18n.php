<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Langues et textes d'interface.
 *
 * - La liste des langues vient UNIQUEMENT de config('langs').
 * - Les textes d'interface (nav, boutons, segments d'URL…) sont dans
 *   resources/lang/{lang}.php. Les contenus éditoriaux, eux, sont en base.
 * - Repli : clé absente dans la langue courante → langue par défaut (FR) → la clé.
 */
final class I18n
{
    /** @var array<string, array<string, mixed>> */
    private array $messages = [];
    private string $current;

    /**
     * @param array<string, array<string, string>> $langs   config('langs')
     */
    public function __construct(
        private readonly array $langs,
        private readonly string $default,
        private readonly string $langDir,
    ) {
        if (!isset($langs[$default])) {
            throw new \LogicException("La langue par défaut « {$default} » n'est pas déclarée dans config('langs').");
        }
        $this->current = $default;
    }

    /** @return list<string> codes dans l'ordre de la config */
    public function codes(): array
    {
        return array_keys($this->langs);
    }

    /** @return array<string, string> */
    public function info(string $lang): array
    {
        return $this->langs[$lang] ?? [];
    }

    public function isSupported(string $lang): bool
    {
        return isset($this->langs[$lang]);
    }

    public function default(): string
    {
        return $this->default;
    }

    public function current(): string
    {
        return $this->current;
    }

    public function setCurrent(string $lang): void
    {
        if (!$this->isSupported($lang)) {
            throw new \InvalidArgumentException("Langue non supportée : {$lang}");
        }
        $this->current = $lang;
    }

    /**
     * Traduit une clé pointée : t('nav.home'), t('footer.copyright', ['year' => 2026]).
     * Les paramètres remplacent « :nom » dans le texte.
     *
     * @param array<string, string|int> $params
     */
    public function t(string $key, array $params = [], ?string $lang = null): string
    {
        $lang ??= $this->current;
        $text = $this->lookup($lang, $key) ?? $this->lookup($this->default, $key) ?? $key;

        foreach ($params as $name => $value) {
            $text = str_replace(':' . $name, (string) $value, $text);
        }

        return $text;
    }

    /** Segment d'URL traduit : segment('gallery', 'en') → 'gallery', ('gallery', 'fr') → 'galerie'. */
    public function segment(string $key, string $lang): string
    {
        $segment = $this->lookup($lang, 'routes.' . $key) ?? $this->lookup($this->default, 'routes.' . $key);
        if ($segment === null || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $segment)) {
            throw new \LogicException("Segment d'URL manquant ou invalide : routes.{$key} ({$lang})");
        }

        return $segment;
    }

    /**
     * Choisit la langue d'après l'en-tête Accept-Language du navigateur.
     * « fr-CA,fr;q=0.9,en;q=0.8 » → 'fr'. Aucune correspondance → langue par défaut.
     */
    public function negotiate(string $acceptLanguage): string
    {
        $candidates = [];
        foreach (explode(',', $acceptLanguage) as $i => $part) {
            $pieces = explode(';', trim($part));
            $tag = strtolower(trim($pieces[0]));
            if ($tag === '' || $tag === '*') {
                continue;
            }
            $q = 1.0;
            foreach (array_slice($pieces, 1) as $param) {
                if (preg_match('/^\s*q=([01](?:\.\d{1,3})?)\s*$/', $param, $m)) {
                    $q = (float) $m[1];
                }
            }
            if ($q > 0) {
                $candidates[] = ['tag' => $tag, 'q' => $q, 'order' => $i];
            }
        }

        // Tri par qualité décroissante, ordre d'apparition en cas d'égalité.
        usort($candidates, fn (array $a, array $b) => [$b['q'], $a['order']] <=> [$a['q'], $b['order']]);

        foreach ($candidates as $candidate) {
            $primary = explode('-', $candidate['tag'])[0];
            if ($this->isSupported($candidate['tag'])) {
                return $candidate['tag'];
            }
            if ($this->isSupported($primary)) {
                return $primary;
            }
        }

        return $this->default;
    }

    private function lookup(string $lang, string $key): ?string
    {
        if (!isset($this->messages[$lang])) {
            $file = $this->langDir . '/' . $lang . '.php';
            // $lang a déjà été validé contre la config : pas d'inclusion de chemin arbitraire.
            $this->messages[$lang] = ($this->isSupported($lang) && is_file($file)) ? (array) require $file : [];
        }

        $value = $this->messages[$lang];
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return null;
            }
            $value = $value[$segment];
        }

        return is_string($value) ? $value : null;
    }
}
