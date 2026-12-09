<?php

declare(strict_types=1);

namespace Tests;

use App\Core\HttpException;
use App\Core\I18n;
use App\Core\RedirectException;
use App\Core\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        $config = require __DIR__ . '/../config/config.php';
        $i18n = new I18n($config['langs'], $config['default_lang'], __DIR__ . '/../resources/lang');
        $this->router = new Router($i18n);
        $this->router->global('GET', '/', 'root', ['C', 'root']);
        $this->router->localized('GET', '/', 'home', ['C', 'home']);
        $this->router->localized('GET', '/{@gallery}', 'gallery', ['C', 'gallery']);
        $this->router->localized('GET', '/{@gallery}/{slug}', 'gallery.category', ['C', 'category']);
        $this->router->localized(['GET', 'POST'], '/{@contact}', 'contact', ['C', 'contact']);
    }

    public function testLocalizedRoutesAreCompiledForEachLanguage(): void
    {
        self::assertSame('home', $this->router->match('GET', '/fr/')['route']['name']);
        self::assertSame('gallery', $this->router->match('GET', '/en/gallery')['route']['name']);
        self::assertSame('es', $this->router->match('GET', '/es/galeria')['route']['lang']);
    }

    public function testParametersAreExtracted(): void
    {
        $match = $this->router->match('GET', '/fr/galerie/montagne');
        self::assertSame(['slug' => 'montagne'], $match['params']);
    }

    public function testSegmentOfAnotherLanguageIsNotFound(): void
    {
        $this->expectException(HttpException::class);
        $this->router->match('GET', '/fr/gallery'); // segment anglais sous /fr/
    }

    public function testInvalidSlugIsNotFound(): void
    {
        try {
            $this->router->match('GET', '/fr/galerie/../../etc');
            self::fail('Un slug invalide ne doit pas correspondre.');
        } catch (HttpException $e) {
            self::assertSame(404, $e->status);
        }
    }

    public function testWrongMethodGives405WithAllowHeader(): void
    {
        try {
            $this->router->match('DELETE', '/fr/contact');
            self::fail('405 attendu');
        } catch (HttpException $e) {
            self::assertSame(405, $e->status);
            self::assertStringContainsString('POST', $e->headers['Allow']);
        }
    }

    public function testHeadIsServedLikeGet(): void
    {
        self::assertSame('home', $this->router->match('HEAD', '/en/')['route']['name']);
    }

    public function testLanguageRootWithoutSlashRedirects(): void
    {
        try {
            $this->router->match('GET', '/en');
            self::fail('Redirection attendue');
        } catch (RedirectException $e) {
            self::assertSame('/en/', $e->location);
        }
    }

    public function testTrailingSlashRedirectsToCanonicalUrl(): void
    {
        try {
            $this->router->match('GET', '/fr/galerie/');
            self::fail('Redirection attendue');
        } catch (RedirectException $e) {
            self::assertSame('/fr/galerie', $e->location);
        }
    }

    public function testUrlGenerationPerLanguage(): void
    {
        self::assertSame('/es/galeria/montana', $this->router->url('gallery.category', ['slug' => 'montana'], 'es'));
        self::assertSame('/en/', $this->router->url('home', [], 'en'));
    }

    public function testUrlGenerationRejectsUnsafeParameter(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->router->url('gallery.category', ['slug' => '"><script>'], 'fr');
    }
}
