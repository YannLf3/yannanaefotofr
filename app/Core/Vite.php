<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Pont entre PHP et Vite.
 *
 * - Dev  (VITE_DEV_SERVER défini) : balises vers le serveur Vite (rechargement à chaud).
 * - Prod : lecture de public/build/.vite/manifest.json, qui associe chaque
 *   fichier source à son fichier compilé avec hash (ex. front-3f9a1c2b.js).
 *   Le hash change à chaque modification → cache navigateur « immutable » sans risque.
 */
final class Vite
{
    /** @var array<string, array<string, mixed>>|null */
    private ?array $manifest = null;

    public function __construct(
        private readonly string $basePath,
        private readonly ?string $devServer,
        private readonly string $manifestPath,
        private readonly string $publicBase,
    ) {
    }

    public function isDev(): bool
    {
        return $this->devServer !== null;
    }

    public function devOrigin(): ?string
    {
        return $this->devServer;
    }

    /** Feuille de style d'une entrée CSS. */
    public function css(string $entry): string
    {
        if ($this->isDev()) {
            return '<link rel="stylesheet" href="' . e($this->devServer . '/' . $entry) . '">';
        }

        return '<link rel="stylesheet" href="' . e($this->publicBase . $this->chunk($entry)['file']) . '">';
    }

    /** Module JS d'une entrée (+ le client Vite en dev). Attribut nonce pour la CSP. */
    public function js(string $entry, string $nonce): string
    {
        if ($this->isDev()) {
            return '<script type="module" nonce="' . e($nonce) . '" src="' . e($this->devServer . '/@vite/client') . '"></script>'
                . '<script type="module" nonce="' . e($nonce) . '" src="' . e($this->devServer . '/' . $entry) . '"></script>';
        }

        $chunk = $this->chunk($entry);
        $tags = '<script type="module" nonce="' . e($nonce) . '" src="' . e($this->publicBase . $chunk['file']) . '"></script>';
        foreach ($chunk['imports'] ?? [] as $import) {
            $tags .= '<link rel="modulepreload" href="' . e($this->publicBase . $this->chunk((string) $import)['file']) . '">';
        }

        return $tags;
    }

    /**
     * <link rel="preload"> pour les polices utilisées au-dessus de la ligne de flottaison.
     * On cherche dans les assets de l'entrée CSS les fichiers dont le nom contient $needle.
     *
     * @param list<string> $needles ex. ['Satoshi-Regular', 'cormorant-garamond-latin-400-normal']
     */
    public function preloadFonts(string $cssEntry, array $needles): string
    {
        if ($this->isDev()) {
            return '';
        }

        $tags = '';
        foreach ($this->chunk($cssEntry)['assets'] ?? [] as $asset) {
            foreach ($needles as $needle) {
                if (str_contains((string) $asset, $needle) && str_ends_with((string) $asset, '.woff2')) {
                    $tags .= '<link rel="preload" href="' . e($this->publicBase . $asset) . '" as="font" type="font/woff2" crossorigin>';
                }
            }
        }

        return $tags;
    }

    /** @return array<string, mixed> */
    private function chunk(string $entry): array
    {
        if ($this->manifest === null) {
            $file = $this->basePath . '/' . $this->manifestPath;
            if (!is_file($file)) {
                throw new \RuntimeException('Manifest Vite absent : lancer « npm run build » (ou définir VITE_DEV_SERVER en dev).');
            }
            $this->manifest = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        }

        return $this->manifest[$entry] ?? throw new \RuntimeException("Entrée Vite inconnue : {$entry}");
    }
}
