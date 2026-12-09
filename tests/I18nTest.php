<?php

declare(strict_types=1);

namespace Tests;

use App\Core\I18n;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class I18nTest extends TestCase
{
    private function i18n(): I18n
    {
        $config = require __DIR__ . '/../config/config.php';

        return new I18n($config['langs'], $config['default_lang'], __DIR__ . '/../resources/lang');
    }

    /** @return iterable<string, array{string, string}> */
    public static function acceptLanguageCases(): iterable
    {
        yield 'français canadien'        => ['fr-CA,fr;q=0.9,en;q=0.8', 'fr'];
        yield 'anglais prioritaire'      => ['en-US,en;q=0.9,fr;q=0.5', 'en'];
        yield 'espagnol'                 => ['es-ES', 'es'];
        yield 'qualité plus forte après' => ['de;q=0.9,es;q=0.95', 'es'];
        yield 'langue non gérée'         => ['de-DE,it;q=0.8', 'fr'];
        yield 'q=0 ignoré'               => ['en;q=0,es;q=0.1', 'es'];
        yield 'en-tête vide'             => ['', 'fr'];
        yield 'en-tête farfelu'          => [';;;,q=abc,*', 'fr'];
    }

    #[DataProvider('acceptLanguageCases')]
    public function testNegotiate(string $header, string $expected): void
    {
        self::assertSame($expected, $this->i18n()->negotiate($header));
    }

    public function testTranslationFallsBackToDefaultThenKey(): void
    {
        $i18n = $this->i18n();
        $i18n->setCurrent('en');

        self::assertSame('Home', $i18n->t('nav.home'));
        self::assertSame('© 2026 X. All rights reserved.', $i18n->t('footer.copyright', ['year' => 2026, 'name' => 'X']));
        self::assertSame('cle.inexistante', $i18n->t('cle.inexistante'));
    }

    public function testEveryLanguageDefinesEverySegment(): void
    {
        $i18n = $this->i18n();
        foreach ($i18n->codes() as $lang) {
            foreach (['about', 'gallery', 'projects', 'blog', 'tag', 'contact', 'legal', 'privacy'] as $key) {
                self::assertMatchesRegularExpression('/^[a-z0-9-]+$/', $i18n->segment($key, $lang));
            }
        }
    }

    public function testUnsupportedLanguageIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->i18n()->setCurrent('it');
    }
}
