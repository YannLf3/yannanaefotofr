<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Translator;
use PHPUnit\Framework\TestCase;

final class TranslatorTest extends TestCase
{
    /** Faux service : préfixe chaque texte par le code de la langue demandée. */
    private function fake(?array &$calls = null): Translator
    {
        $calls = [];

        return new Translator('https://script.google.com/x/exec', 'cle', function (string $url, string $body) use (&$calls): array {
            $calls[] = ['url' => $url, 'body' => $body];
            $data = json_decode($body, true);
            $translations = [];
            foreach ($data['to'] as $to) {
                $translations[$to] = array_map(fn (string $text) => $to . ':' . $text, $data['texts']);
            }

            return [200, (string) json_encode(['translations' => $translations])];
        });
    }

    public function testPlainTextKeepsSpecialCharacters(): void
    {
        $result = $this->fake()->fields([['name' => 'title', 'rich' => false, 'value' => 'L’eau & le <ciel>']], ['en']);

        self::assertSame('en:L’eau & le <ciel>', $result['en']['title']);
    }

    public function testRichTextTranslatesEveryTextAndKeepsStructure(): void
    {
        $blocks = json_encode(['blocks' => [
            ['type' => 'header', 'data' => ['text' => 'Titre', 'level' => 2]],
            ['type' => 'list', 'data' => ['style' => 'unordered', 'items' => [
                ['content' => '<b>un</b>', 'items' => [['content' => 'deux', 'items' => []]]],
            ]]],
            ['type' => 'quote', 'data' => ['text' => 'cité', 'caption' => '']],
        ]]);

        $result = $this->fake($calls)->fields([['name' => 'body', 'rich' => true, 'value' => (string) $blocks]], ['en', 'es']);
        $es = json_decode($result['es']['body'], true)['blocks'];

        self::assertSame('es:Titre', $es[0]['data']['text']);
        self::assertSame('es:<b>un</b>', $es[1]['data']['items'][0]['content']);
        self::assertSame('es:deux', $es[1]['data']['items'][0]['items'][0]['content']);
        self::assertSame('es:cité', $es[2]['data']['text']);
        self::assertSame('', $es[2]['data']['caption']);
        self::assertSame('cle', json_decode($calls[0]['body'], true)['key']);
        self::assertStringNotContainsString('cle', $calls[0]['url']);
    }

    public function testLongContentIsSplitIntoSeveralCalls(): void
    {
        $fields = [];
        foreach (['a', 'b', 'c'] as $name) {
            $fields[] = ['name' => $name, 'rich' => false, 'value' => str_repeat('x', 15000)];
        }

        $this->fake($calls)->fields($fields, ['en']);

        self::assertCount(3, $calls);
    }

    public function testServiceErrorThrowsWithoutLeakingTheKey(): void
    {
        $translator = new Translator('https://script.google.com/x/exec', 'secret', fn () => [200, '{"error":"forbidden"}']);

        try {
            $translator->fields([['name' => 'a', 'rich' => false, 'value' => 'x']], ['en']);
            self::fail('Exception attendue.');
        } catch (\RuntimeException $e) {
            self::assertStringNotContainsString('secret', $e->getMessage());
            self::assertSame(403, $e->getCode());
        }
    }
}
