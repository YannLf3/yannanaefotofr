<?php

declare(strict_types=1);

namespace Tests;

use App\Core\RichText;
use PHPUnit\Framework\TestCase;

final class RichTextTest extends TestCase
{
    public function testKeepsAllowedFormattingAndDropsDangerousMarkup(): void
    {
        $json = json_encode(['blocks' => [
            ['type' => 'paragraph', 'data' => ['text' => 'Un <b>sommet</b> <img src=x onerror=alert(1)> <a href="javascript:alert(1)">piège</a> <a href="https://example.org">lien</a>']],
            ['type' => 'header', 'data' => ['text' => 'Titre', 'level' => 1]],
            ['type' => 'script', 'data' => ['text' => 'alert(1)']],
            ['type' => 'list', 'data' => ['style' => 'ordered', 'items' => [['content' => 'Un', 'items' => []], 'Deux']]],
        ]]);

        $html = RichText::toHtml(RichText::sanitize((string) $json));

        self::assertStringContainsString('<b>sommet</b>', $html);
        self::assertStringNotContainsString('onerror', $html);
        self::assertStringNotContainsString('<img', $html);
        self::assertStringNotContainsString('javascript:', $html);
        self::assertStringContainsString('href="https://example.org"', $html);
        self::assertStringContainsString('<h2>Titre</h2>', $html, 'h1 ramené à h2');
        self::assertStringNotContainsString('alert(1)</', $html);
        self::assertStringContainsString('<ol><li>Un</li><li>Deux</li></ol>', $html);
    }

    public function testInvalidJsonGivesEmptyContent(): void
    {
        self::assertSame('', RichText::sanitize('pas du json'));
        self::assertSame('', RichText::toHtml(null));
    }

    public function testPlainTextIsShortened(): void
    {
        $json = RichText::sanitize((string) json_encode(['blocks' => [['type' => 'paragraph', 'data' => ['text' => str_repeat('mot ', 100)]]]]));

        self::assertLessThanOrEqual(160, mb_strlen(RichText::plainText($json)));
    }
}
