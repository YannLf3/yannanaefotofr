<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Noyau de l'application : démarrage, routage, gestion des erreurs, envoi de la réponse.
 *
 * Cycle d'une requête :
 *   public/index.php → App::boot() → run() → Router::match() → Contrôleur → Response → send()
 *
 * Toutes les erreurs remontent ici : 404/405 → page localisée ; base indisponible → 503 ;
 * le reste → 500 générique. Le détail technique va dans le journal, jamais à l'écran
 * en production (APP_DEBUG=false).
 */
final class App
{
    private static ?self $instance = null;

    /** Vrai pour une page du back office (CSP légèrement adaptée, voir securityHeaders). */
    private bool $adminRequest = false;

    public readonly I18n $i18n;
    public readonly Router $router;
    public readonly View $view;
    public readonly Vite $vite;
    public readonly string $requestId;
    /** Nonce CSP : jeton aléatoire par requête, seul moyen d'autoriser un <script> précis. */
    public readonly string $nonce;

    private function __construct(public readonly string $basePath)
    {
        $this->requestId = bin2hex(random_bytes(8));
        $this->nonce = base64_encode(random_bytes(16));
    }

    public static function boot(string $basePath): self
    {
        $app = new self($basePath);
        self::$instance = $app;

        Logger::init($basePath . '/storage/logs', $app->requestId);
        Env::load($basePath . '/config/.env');
        Config::set(require $basePath . '/config/config.php');
        date_default_timezone_set((string) Config::get('app.timezone'));
        ErrorHandler::register();

        $app->i18n = new I18n((array) Config::get('langs'), (string) Config::get('default_lang'), $basePath . '/resources/lang');
        $app->router = new Router($app->i18n);
        (require $basePath . '/config/routes.php')($app->router);

        $app->vite = new Vite(
            $basePath,
            Config::get('vite.dev_server'),
            (string) Config::get('vite.manifest'),
            (string) Config::get('vite.base'),
        );
        $app->view = new View($basePath . '/app/Views');
        $app->view->share('i18n', $app->i18n);
        $app->view->share('router', $app->router);
        $app->view->share('vite', $app->vite);
        $app->view->share('nonce', $app->nonce);

        return $app;
    }

    public static function instance(): self
    {
        return self::$instance ?? throw new \LogicException('Application non démarrée.');
    }

    public function run(): void
    {
        $request = Request::fromGlobals();

        // Sans clé secrète, les HMAC (limites de débit, visiteurs, formulaire) sont devinables :
        // en production, le site ne répond pas tant que la clé n'est pas renseignée.
        if (Config::get('app.env') === 'production' && !self::isStrongKey((string) Config::get('app.key'))) {
            Logger::error('Démarrage refusé : APP_KEY absente ou trop courte dans config/.env (32 caractères minimum, sans espace).');
            $this->send($this->errorResponse(503, $request), $request);

            return;
        }

        $this->send($this->handle($request), $request);

        // La page est partie : on libère le visiteur, puis on lance les tâches du jour.
        if (function_exists('litespeed_finish_request')) {
            litespeed_finish_request(); // Hostinger (LiteSpeed)
        } elseif (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();   // PHP-FPM
        }
        Maintenance::runIfDue($this->basePath);
    }

    /** Refuse aussi le commentaire de .env.example, lu comme valeur si la clé n'est pas remplie. */
    public static function isStrongKey(string $key): bool
    {
        return preg_match('/^\S{32,}$/', $key) === 1;
    }

    public function handle(Request $request): Response
    {
        try {
            $match = $this->router->match($request->method, $request->path);
            $route = $match['route'];
            if ($route['lang'] !== null) {
                $this->i18n->setCurrent($route['lang']);
            }
            $request->attributes = $match['params'];
            $request->routeName = $route['name'];
            $this->shareRouteContext($route['name'], $match['params'], $route['lang'] !== null);

            foreach ($route['middleware'] as $middleware) {
                $response = (new $middleware())->handle($request, $this);
                if ($response !== null) {
                    return $this->privateHeaders($response, $route);
                }
            }

            [$class, $method] = $route['handler'];
            $controller = new $class($this);
            $response = $controller->{$method}($request);

            // Mesure d'audience : pages publiques affichées avec succès uniquement.
            if ($route['lang'] !== null && $request->method === 'GET' && $response->status === 200) {
                try {
                    Analytics::recordVisit($request, $route['lang'], explode(':', $request->header('host'))[0]);
                } catch (\Throwable $e) {
                    Logger::warning('Visite non enregistrée', ['error' => $e->getMessage()]); // ne casse jamais la page
                }
            }

            return $this->agentFriendly($this->privateHeaders($response, $route), $request, $route);
        } catch (RedirectException $e) {
            return Response::redirect($e->location, 301);
        } catch (HttpException $e) {
            return $this->errorResponse($e->status, $request, $e->headers);
        } catch (\PDOException $e) {
            Logger::error('Base de données indisponible ou requête en échec', $this->exceptionContext($e, $request));

            return $this->errorResponse(503, $request);
        } catch (\Throwable $e) {
            Logger::error('Erreur non gérée', $this->exceptionContext($e, $request));

            return $this->errorResponse(500, $request, [], $e);
        }
    }

    /**
     * Pages publiques : annonce /llms.txt (en-tête Link) et sert le Markdown aux
     * agents qui le demandent. Les navigateurs ne le demandent jamais.
     *
     * @param array<string, mixed> $route
     */
    private function agentFriendly(Response $response, Request $request, array $route): Response
    {
        if ($route['lang'] === null && $route['name'] !== 'root') {
            return $response;
        }
        $response->withHeader('Link', '</llms.txt>; rel="describedby"; type="text/markdown", </sitemap.xml>; rel="sitemap"; type="application/xml"');
        if ($route['lang'] === null || $response->status !== 200 || !in_array($request->method, ['GET', 'HEAD'], true)) {
            return $response;
        }
        $response->withHeader('Vary', 'Accept');
        if (str_contains($request->header('accept'), 'text/markdown')) {
            $response->body = Markdown::fromHtml($response->body, (string) Config::get('app.url'));
            $response->withHeader('Content-Type', 'text/markdown; charset=UTF-8');
        }

        return $response;
    }

    /**
     * Partage avec les vues le contexte de la route : nom, paramètres, et les URL
     * équivalentes dans chaque langue (menu des langues + balises hreflang).
     * Un contrôleur peut remplacer 'alternates' quand les slugs diffèrent selon la langue.
     *
     * @param array<string, string> $params
     */
    public function shareRouteContext(string $name, array $params, bool $localized): void
    {
        $alternates = [];
        if ($localized) {
            foreach ($this->i18n->codes() as $lang) {
                $alternates[$lang] = $this->router->url($name, $params, $lang);
            }
        }
        $this->view->share('routeName', $name);
        $this->view->share('alternates', $alternates);
        $this->view->share('lang', $this->i18n->current());
    }

    /**
     * Pages du BO : jamais en cache (navigateur ni proxy) et jamais indexées.
     *
     * @param array<string, mixed> $route
     */
    private function privateHeaders(Response $response, array $route): Response
    {
        if (in_array(\App\Middleware\StartSession::class, $route['middleware'], true)) {
            $this->adminRequest = true;
            $response->withHeader('Cache-Control', 'no-store')->withHeader('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }

    /** @param array<string, string> $headers */
    private function errorResponse(int $status, Request $request, array $headers = [], ?\Throwable $e = null): Response
    {
        // Langue déduite du préfixe de l'URL (/en/xxx → en), sinon langue par défaut.
        $first = explode('/', trim($request->path, '/'))[0];
        $this->i18n->setCurrent($this->i18n->isSupported($first) ? $first : $this->i18n->default());
        $this->shareRouteContext('home', [], true);

        $template = in_array($status, [404, 405], true) ? 'front/errors/404' : 'front/errors/' . ($status === 503 ? '503' : '500');
        $debug = (bool) Config::get('app.debug') && $e !== null ? $e::class . ' : ' . $e->getMessage() . ' (' . $e->getFile() . ':' . $e->getLine() . ')' : null;

        try {
            // 404 : layout complet (lit la base pour le footer). 500/503 : layout minimal, sans base.
            $layout = $template === 'front/errors/404' ? 'layouts/front' : 'layouts/minimal';
            $body = $this->view->render($template, ['status' => $status, 'debug' => $debug, 'noindex' => true, 'title' => t('errors.' . ($status === 405 ? 404 : $status) . '_title')], $layout);
        } catch (\Throwable $renderError) {
            Logger::error('Échec du rendu de la page d\'erreur', $this->exceptionContext($renderError, $request));
            $body = '<!doctype html><meta charset="utf-8"><title>Erreur</title><p>Service momentanément indisponible.</p>';
            $status = $status === 404 ? 503 : $status;
        }

        $response = Response::html($body, $status);
        foreach ($headers as $name => $value) {
            $response->withHeader($name, $value);
        }
        if ($status === 503) {
            $response->withHeader('Retry-After', '300');
        }

        return $response;
    }

    private function send(Response $response, Request $request): void
    {
        http_response_code($response->status);
        // expose_php est souvent actif chez l'hébergeur : ne pas annoncer la version de PHP
        header_remove('X-Powered-By');
        foreach ($this->securityHeaders($request) + $response->headers as $name => $value) {
            header($name . ': ' . $value);
        }
        if ($response->file !== null) {
            if ($response->deleteFile) {
                // Téléchargement interrompu par le navigateur : PHP doit quand même
                // aller jusqu'à la suppression (une sauvegarde contient des données privées)
                ignore_user_abort(true);
            }
            if ($request->method !== 'HEAD') {
                while (ob_get_level() > 0) {
                    ob_end_clean(); // envoi direct, sans tamponner tout le fichier
                }
                readfile($response->file);
            }
            if ($response->deleteFile) {
                @unlink($response->file);
            }

            return;
        }
        if ($request->method !== 'HEAD') {
            echo $response->body;
        }
    }

    /**
     * En-têtes de sécurité envoyés sur TOUTES les réponses PHP.
     * La CSP n'autorise que nos propres fichiers + les <script> portant le nonce du jour :
     * un script injecté (XSS) sans nonce ne s'exécute pas.
     *
     * @return array<string, string>
     */
    private function securityHeaders(Request $request): array
    {
        $dev = $this->vite->devOrigin(); // serveur Vite autorisé uniquement en dev
        $devWs = $dev !== null ? preg_replace('#^http#', 'ws', $dev) : null;

        $csp = [
            "default-src 'self'",
            // 'wasm-unsafe-eval' : autorise seulement la compilation de WebAssembly (le décodeur
            // Draco du relief 3D), pas eval() ni new Function() en JavaScript.
            "script-src 'self' 'nonce-{$this->nonce}' 'wasm-unsafe-eval'" . ($dev ? " {$dev}" : ''),
            // Le décodeur Draco tourne dans un worker créé depuis un blob: (three.js DRACOLoader)
            "worker-src 'self' blob:",
            // 'unsafe-inline' pour les styles, toléré seulement :
            // - en dev (Vite injecte le CSS via <style>) ;
            // - sur le BO : l'éditeur Editor.js injecte ses propres <style>. Pages authentifiées,
            //   et une injection de CSS ne peut pas exécuter de code : risque jugé faible.
            // Le site public n'accepte que nos fichiers + la balise <style> portant le nonce
            // (couleurs de fond des photos, écrites par Picture::styles()). Pas d'attribut style="".
            "style-src 'self'" . ($dev ? " {$dev}" : '') . ($dev || $this->adminRequest ? " 'unsafe-inline'" : " 'nonce-{$this->nonce}'"),
            "img-src 'self' data: blob:",
            "font-src 'self'" . ($dev ? " {$dev}" : ''),
            // blob: : les textures embarquées dans le GLB du hero sont lues par three.js
            // (GLTFLoader) via fetch() sur une URL blob: que la page crée elle-même.
            // Une URL blob: ne peut pas désigner une ressource d'un autre site.
            "connect-src 'self' blob:" . ($dev ? " {$dev} {$devWs}" : ''),
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ];
        if ($request->secure) {
            $csp[] = 'upgrade-insecure-requests';
        }

        $headers = [
            'Content-Security-Policy'      => implode('; ', $csp),
            'X-Content-Type-Options'       => 'nosniff',
            'Referrer-Policy'              => 'strict-origin-when-cross-origin',
            'Permissions-Policy'           => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
            'Cross-Origin-Opener-Policy'   => 'same-origin',
            'X-Frame-Options'              => 'DENY',
            'X-Request-Id'                 => $this->requestId,
        ];
        if ($request->secure && Config::get('app.env') === 'production') {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        return $headers;
    }

    /** @return array<string, mixed> */
    private function exceptionContext(\Throwable $e, Request $request): array
    {
        return [
            'exception' => $e::class,
            'error'     => $e->getMessage(),
            'at'        => $e->getFile() . ':' . $e->getLine(),
            'method'    => $request->method,
            'path'      => $request->path,
        ];
    }
}
