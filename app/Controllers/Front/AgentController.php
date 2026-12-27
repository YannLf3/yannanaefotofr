<?php

declare(strict_types=1);

namespace App\Controllers\Front;

use App\Controllers\Controller;
use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Models\Post;
use App\Models\Project;
use App\Models\Rubrics;
use App\Models\Setting;

/**
 * Accès pour les agents IA : /llms.txt, la fiche du serveur MCP et un serveur MCP
 * minimal (HTTP « streamable », sans session). Lecture seule, et uniquement ce qui
 * est déjà visible sur le site : aucune écriture, aucun cookie.
 */
final class AgentController extends Controller
{
    private const PROTOCOL = '2025-06-18';
    private const VERSION = '1.0.0';

    public function llms(Request $request): Response
    {
        return (new Response($this->overview($this->app->i18n->default()), 200, ['Content-Type' => 'text/markdown; charset=UTF-8']))
            ->withHeader('Cache-Control', 'public, max-age=3600');
    }

    public function serverCard(Request $request): Response
    {
        $base = $this->base();

        return $this->jsonPublic([
            'name'            => 'yannanaefoto',
            'version'         => self::VERSION,
            'description'     => 'Lecture seule : pages, projets et articles de ' . brand('name') . '.',
            'protocolVersion' => self::PROTOCOL,
            'serverInfo'      => ['name' => 'yannanaefoto', 'title' => brand('name'), 'version' => self::VERSION],
            'endpoint'        => $base . '/mcp',
            'transport'       => ['type' => 'streamable-http', 'endpoint' => $base . '/mcp'],
            'capabilities'    => ['tools' => new \stdClass()],
        ]);
    }

    public function mcp(Request $request): Response
    {
        $message = json_decode($request->body(), true);
        if (!is_array($message) || !is_string($message['method'] ?? null)) {
            return $this->rpcError(null, -32600, 'Invalid Request', 400);
        }
        // Une notification n'a pas d'identifiant : accusé de réception sans corps.
        if (!array_key_exists('id', $message)) {
            return new Response('', 202);
        }
        $id = is_int($message['id']) || is_string($message['id']) ? $message['id'] : null;
        $params = is_array($message['params'] ?? null) ? $message['params'] : [];

        $result = match ($message['method']) {
            'initialize' => [
                'protocolVersion' => self::PROTOCOL,
                'capabilities'    => ['tools' => new \stdClass()],
                'serverInfo'      => ['name' => 'yannanaefoto', 'title' => brand('name'), 'version' => self::VERSION],
            ],
            'ping'       => new \stdClass(),
            'tools/list' => ['tools' => $this->tools()],
            'tools/call' => $this->call((string) (is_string($params['name'] ?? null) ? $params['name'] : ''), is_array($params['arguments'] ?? null) ? $params['arguments'] : []),
            default      => null,
        };

        if ($result === null) {
            return $this->rpcError($id, $message['method'] === 'tools/call' ? -32602 : -32601, $message['method'] === 'tools/call' ? 'Unknown tool' : 'Method not found');
        }

        return $this->jsonPublic(['jsonrpc' => '2.0', 'id' => $id, 'result' => $result]);
    }

    /** @return list<array<string, mixed>> */
    private function tools(): array
    {
        $schema = [
            'type'       => 'object',
            'properties' => ['lang' => ['type' => 'string', 'enum' => $this->app->i18n->codes(), 'description' => 'Language of the answer']],
        ];
        $tools = [];
        foreach ([
            'get_site_overview' => 'Who runs the site, main pages, projects, articles and contact.',
            'list_projects'     => 'Published photo projects with their links.',
            'list_articles'     => 'Latest blog articles with their links.',
        ] as $name => $description) {
            $tools[] = ['name' => $name, 'description' => $description, 'inputSchema' => $schema, 'annotations' => ['readOnlyHint' => true]];
        }

        return $tools;
    }

    /**
     * @param array<string, mixed> $arguments
     * @return array<string, mixed>|null null = outil inconnu
     */
    private function call(string $name, array $arguments): ?array
    {
        $lang = $arguments['lang'] ?? null;
        $lang = is_string($lang) && $this->app->i18n->isSupported($lang) ? $lang : $this->app->i18n->default();
        $this->app->i18n->setCurrent($lang);

        $text = match ($name) {
            'get_site_overview' => $this->overview($lang),
            'list_projects'     => $this->projectLines($lang),
            'list_articles'     => $this->articleLines($lang),
            default             => null,
        };

        return $text === null ? null : ['content' => [['type' => 'text', 'text' => $text !== '' ? $text : '—']]];
    }

    private function overview(string $lang): string
    {
        $this->app->i18n->setCurrent($lang);
        $base = $this->base();
        $url = fn (string $route): string => $base . $this->app->router->url($route, [], $lang);

        $text = '# ' . brand('name') . "\n\n> " . t('home.description') . "\n\n## Pages\n\n";
        foreach (['home' => brand('name'), 'about' => t('footer.about'), 'gallery' => t('nav.gallery'), 'projects' => t('nav.projects'), 'blog' => t('nav.blog'), 'contact' => t('nav.contact'), 'legal' => t('footer.legal'), 'privacy' => t('footer.privacy')] as $route => $label) {
            if (in_array($route, Rubrics::empty(), true)) {
                continue;
            }
            $text .= '- [' . $label . '](' . $url($route) . ")\n";
        }
        if (($projects = $this->projectLines($lang)) !== '') {
            $text .= "\n## " . t('nav.projects') . "\n\n" . $projects;
        }
        if (($articles = $this->articleLines($lang)) !== '') {
            $text .= "\n## " . t('nav.blog') . "\n\n" . $articles;
        }
        $email = (string) Setting::get('contact_email');
        $text .= "\n## Contact\n\n" . ($email !== '' ? '- Email: ' . $email . "\n" : '') . '- ' . $url('contact') . "\n";
        foreach (array_filter([Setting::get('social_instagram'), Setting::get('social_facebook'), Setting::get('social_x')]) as $social) {
            $text .= '- ' . $social . "\n";
        }

        return $text;
    }

    private function projectLines(string $lang): string
    {
        $lines = '';
        foreach (Project::published($lang) as $project) {
            $lines .= '- [' . $project['title'] . '](' . $this->base() . $this->app->router->url('projects.show', ['slug' => (string) $project['slug']], $lang) . '): ' . $project['summary'] . "\n";
        }

        return $lines;
    }

    private function articleLines(string $lang): string
    {
        $lines = '';
        foreach (Post::onlinePage($lang, 1)['items'] as $post) {
            $lines .= '- [' . $post['title'] . '](' . $this->base() . $this->app->router->url('blog.show', ['slug' => (string) $post['slug']], $lang) . ')'
                . ((string) $post['excerpt'] !== '' ? ': ' . $post['excerpt'] : '') . "\n";
        }

        return $lines;
    }

    private function base(): string
    {
        return rtrim((string) Config::get('app.url'), '/');
    }

    /** @param array<string, mixed> $data */
    private function jsonPublic(array $data, int $status = 200): Response
    {
        return new Response(
            (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $status,
            ['Content-Type' => 'application/json; charset=UTF-8', 'Access-Control-Allow-Origin' => '*'],
        );
    }

    private function rpcError(int|string|null $id, int $code, string $message, int $status = 200): Response
    {
        return $this->jsonPublic(['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]], $status);
    }
}
