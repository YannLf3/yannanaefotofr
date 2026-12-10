<?php

declare(strict_types=1);

namespace App\Controllers\Front;

use App\Controllers\Controller;
use App\Core\HttpException;
use App\Core\RedirectException;
use App\Core\Request;

/**
 * Base des pages publiques dont l'URL contient un slug traduit (catégorie, projet,
 * article, tag). Deux listes d'URL par page :
 * - alternates : la page dans chaque langue, pour le menu des langues. Sans traduction,
 *   on garde le slug français (la page affiche alors le texte français) ;
 * - hreflangs : seulement les langues réellement traduites. Ce sont elles qu'on annonce
 *   aux moteurs de recherche ; une page de repli pointe sa balise canonique vers le français.
 */
abstract class FrontController extends Controller
{
    /**
     * @param array<string, string> $slugs  lang => slug (langues traduites, FR inclus)
     * @param array<string, string> $params autres paramètres de la route
     */
    protected function shareSlugAlternates(string $route, array $slugs, array $params = [], string $param = 'slug'): void
    {
        $default = $this->app->i18n->default();
        $alternates = [];
        $hreflangs = [];
        foreach ($this->app->i18n->codes() as $lang) {
            $slug = $slugs[$lang] ?? $slugs[$default] ?? null;
            if ($slug === null) {
                continue;
            }
            $url = $this->app->router->url($route, $params + [$param => $slug], $lang);
            $alternates[$lang] = $url;
            if (isset($slugs[$lang])) {
                $hreflangs[$lang] = $url;
            }
        }
        $this->app->view->share('alternates', $alternates);
        $this->app->view->share('hreflangs', $hreflangs);
    }

    /**
     * Le slug de l'URL n'est pas celui attendu dans cette langue (lien ancien, slug
     * d'une autre langue) : redirection permanente vers la bonne adresse.
     *
     * @param array<string, string> $params
     */
    protected function redirectIfSlugDiffers(string $given, string $expected, string $route, array $params = [], string $param = 'slug'): void
    {
        if ($given !== $expected) {
            throw new RedirectException($this->app->router->url($route, $params + [$param => $expected]));
        }
    }

    /**
     * Aperçu depuis le BO (route /admin/…/{id}/apercu, réservée aux comptes connectés) :
     * langue lue dans ?langue=, menu des langues pointant vers l'aperçu dans chaque
     * langue, bandeau « Aperçu » avec un lien de retour vers la fiche du BO.
     *
     * @return array{0: int, 1: string} id et langue
     */
    protected function startPreview(Request $request, string $previewPath, string $editPath): array
    {
        $lang = $request->queryString('langue', $this->app->i18n->default());
        if (!$this->app->i18n->isSupported($lang)) {
            $lang = $this->app->i18n->default();
        }
        $this->app->i18n->setCurrent($lang);
        $alternates = [];
        foreach ($this->app->i18n->codes() as $code) {
            $alternates[$code] = $previewPath . '?langue=' . $code;
        }
        $this->app->view->share('lang', $lang);
        $this->app->view->share('alternates', $alternates);
        $this->app->view->share('hreflangs', []);
        $this->app->view->share('preview', ['edit' => $editPath]);

        return [(int) ($request->attributes['id'] ?? 0), $lang];
    }

    protected function notFound(): never
    {
        throw new HttpException(404, 'Page introuvable');
    }

    /** Numéro de page lu dans ?page=, entier ≥ 1 (toute autre valeur → 1). */
    protected function pageNumber(Request $request): int
    {
        $page = filter_var($request->queryString('page', '1'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]);

        return $page === false ? 1 : $page;
    }
}
