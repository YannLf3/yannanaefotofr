<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Routeur avec préfixe de langue et segments d'URL traduits.
 *
 * Une route « localisée » est déclarée UNE fois avec des segments symboliques :
 *     $router->localized('GET', '/{@gallery}/{slug}', 'gallery.category', [...]);
 * puis compilée pour chaque langue de la config :
 *     /fr/galerie/{slug}   /en/gallery/{slug}   /es/galeria/{slug}
 * - {@clé}  = segment traduit, lu dans resources/lang/{lang}.php → routes.clé
 * - {param} = paramètre dynamique, limité aux slugs [a-z0-9-] (rien d'autre ne passe)
 *
 * Aucune liste de langues ici : on boucle sur I18n::codes().
 */
final class Router
{
    private const PARAM_REGEX = '[a-z0-9]+(?:-[a-z0-9]+)*';

    /** @var list<array{methods: list<string>, name: string, lang: ?string, path: string, regex: string, handler: array{0: class-string, 1: string}, middleware: list<class-string>}> */
    private array $routes = [];

    public function __construct(private readonly I18n $i18n)
    {
    }

    /**
     * @param string|list<string>          $methods
     * @param array{0: class-string, 1: string} $handler
     */
    public function localized(string|array $methods, string $path, string $name, array $handler, array $middleware = []): void
    {
        foreach ($this->i18n->codes() as $lang) {
            $translated = preg_replace_callback(
                '/\{@([a-z_]+)\}/',
                fn (array $m) => $this->i18n->segment($m[1], $lang),
                $path,
            );
            // L'accueil d'une langue est « /fr/ » (avec slash) ; les autres pages n'en ont pas.
            $full = '/' . $lang . ($translated === '/' ? '/' : $translated);
            $this->add((array) $methods, $name, $lang, $full, $handler, $middleware);
        }
    }

    /**
     * Route sans préfixe de langue (/, /sitemap.xml, /admin/…).
     *
     * @param string|list<string>          $methods
     * @param array{0: class-string, 1: string} $handler
     */
    public function global(string|array $methods, string $path, string $name, array $handler, array $middleware = []): void
    {
        $this->add((array) $methods, $name, null, $path, $handler, $middleware);
    }

    /**
     * Trouve la route correspondant à la requête.
     *
     * @return array{route: array{methods: list<string>, name: string, lang: ?string, path: string, regex: string, handler: array{0: class-string, 1: string}, middleware: list<class-string>}, params: array<string, string>}
     * @throws HttpException 404 (aucune route) ou 405 (mauvaise méthode)
     * @throws RedirectException quand l'URL doit être normalisée (slash final)
     */
    public function match(string $method, string $path): array
    {
        $allowed = [];
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $m)) {
                continue;
            }
            $methods = $route['methods'];
            if (in_array('GET', $methods, true)) {
                $methods[] = 'HEAD'; // HEAD est servi comme GET (sans corps)
            }
            if (!in_array($method, $methods, true)) {
                $allowed = array_merge($allowed, $methods);
                continue;
            }

            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);

            return ['route' => $route, 'params' => $params];
        }

        if ($allowed !== []) {
            throw new HttpException(405, 'Méthode non autorisée', ['Allow' => implode(', ', array_unique($allowed))]);
        }

        // Normalisation : /fr → /fr/ et /fr/nous/ → /fr/nous (301, une seule URL par page).
        $trimmed = rtrim($path, '/');
        if ($this->i18n->isSupported(ltrim($path, '/'))) {
            throw new RedirectException($path . '/');
        }
        if ($trimmed !== '' && $trimmed !== $path && $this->matchesAny($trimmed)) {
            throw new RedirectException($trimmed);
        }

        throw new HttpException(404, 'Page introuvable');
    }

    /**
     * Génère l'URL (chemin) d'une route nommée.
     *
     * @param array<string, string> $params
     */
    public function url(string $name, array $params = [], ?string $lang = null): string
    {
        $lang ??= $this->i18n->current();
        foreach ($this->routes as $route) {
            if ($route['name'] !== $name || ($route['lang'] !== null && $route['lang'] !== $lang)) {
                continue;
            }

            return preg_replace_callback('/\{([a-z_]+)\}/', function (array $m) use ($params, $name): string {
                $value = $params[$m[1]] ?? throw new \InvalidArgumentException("Paramètre « {$m[1]} » manquant pour la route {$name}");
                if (!preg_match('/^' . self::PARAM_REGEX . '$/', $value)) {
                    throw new \InvalidArgumentException("Valeur invalide pour « {$m[1]} » : {$value}");
                }

                return $value;
            }, $route['path']);
        }

        throw new \InvalidArgumentException("Route inconnue : {$name} ({$lang})");
    }

    public function has(string $name): bool
    {
        foreach ($this->routes as $route) {
            if ($route['name'] === $name) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<string>                 $methods
     * @param array{0: class-string, 1: string} $handler
     */
    private function add(array $methods, string $name, ?string $lang, string $path, array $handler, array $middleware = []): void
    {
        // Les parties fixes sont échappées ; seuls les {param} deviennent des groupes nommés.
        $regex = preg_replace_callback(
            '/\\\\\{([a-z_]+)\\\\\}/',
            fn (array $m) => '(?P<' . $m[1] . '>' . self::PARAM_REGEX . ')',
            preg_quote($path, '#'),
        );

        $this->routes[] = [
            'methods' => array_map('strtoupper', $methods),
            'name'    => $name,
            'lang'    => $lang,
            'path'    => $path,
            'regex'   => '#^' . $regex . '$#',
            'handler' => $handler,
            'middleware' => $middleware, // filtres (App\Middleware) exécutés avant le contrôleur
        ];
    }

    private function matchesAny(string $path): bool
    {
        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $path)) {
                return true;
            }
        }

        return false;
    }
}
