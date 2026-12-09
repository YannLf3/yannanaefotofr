<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Moteur de vues en PHP natif.
 *
 * - Les gabarits sont dans app/Views/ ; une vue de page est insérée dans un layout
 *   via la variable $content.
 * - Règle d'or : TOUTE donnée affichée passe par e() (échappement HTML). Un oubli
 *   d'échappement = une faille XSS. Le seul HTML « brut » autorisé vient du code
 *   (partials, balises Vite), jamais de la base ni de l'utilisateur.
 */
final class View
{
    /** @var array<string, mixed> données partagées par toutes les vues (lang, router, nonce…) */
    private array $shared = [];

    public function __construct(private readonly string $viewsPath)
    {
    }

    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    /** @param array<string, mixed> $data */
    public function render(string $template, array $data = [], ?string $layout = 'layouts/front'): string
    {
        $content = $this->renderFile($template, $data);
        if ($layout === null) {
            return $content;
        }

        return $this->renderFile($layout, $data + ['content' => $content]);
    }

    /** @param array<string, mixed> $data */
    public function partial(string $template, array $data = []): string
    {
        return $this->renderFile($template, $data);
    }

    /** @param array<string, mixed> $data */
    private function renderFile(string $template, array $data): string
    {
        // Nom de gabarit contrôlé par le code : on refuse quand même « .. » par prudence.
        if (!preg_match('#^[a-z0-9/_-]+$#', $template)) {
            throw new \InvalidArgumentException("Nom de vue invalide : {$template}");
        }
        $file = $this->viewsPath . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("Vue introuvable : {$template}");
        }

        $vars = $data + $this->shared;
        $vars['view'] = $this;

        // Fonction anonyme isolée : le gabarit ne voit que $vars (et pas $this, $file…).
        $render = static function (string $__file, array $__vars): string {
            extract($__vars, EXTR_SKIP);
            ob_start();
            try {
                require $__file;
            } catch (\Throwable $e) {
                ob_end_clean();
                throw $e;
            }

            return (string) ob_get_clean();
        };

        return $render($file, $vars);
    }
}
