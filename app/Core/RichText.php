<?php

declare(strict_types=1);

namespace App\Core;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Texte riche du BO (éditeur Editor.js → JSON de blocs) : récit des projets, corps
 * des articles, textes longs des pages (config/sections.php) et intro des catégories.
 *
 * Aucun HTML libre n'est stocké : on garde une liste de blocs typés
 * (paragraphe, intertitre, liste, citation, séparateur). Seul le texte À L'INTÉRIEUR
 * d'un bloc peut contenir du gras, de l'italique et des liens ; ce petit HTML passe
 * par symfony/html-sanitizer (liste blanche : b, strong, i, em, a[href], br ;
 * liens http/https/mailto seulement → pas de « javascript: »).
 * Nettoyé à l'enregistrement ET au rendu (défense en profondeur).
 *
 * Ancien format : avant le 10/12/2026, les textes des pages étaient saisis en texte brut
 * (ligne vide = paragraphe, « ## » = intertitre, *mot* = italique). normalize() les
 * convertit en blocs à la lecture : rien à migrer en base, le premier enregistrement
 * depuis le BO les réécrit au nouveau format.
 */
final class RichText
{
    private const MAX_BLOCKS = 500;
    private const MAX_DEPTH = 3;

    private static ?HtmlSanitizer $sanitizer = null;

    /** Valide et nettoie le JSON envoyé par l'éditeur. Renvoie un JSON sûr (éventuellement vide). */
    public static function sanitize(string $json): string
    {
        $data = json_decode($json, true);
        $clean = [];
        foreach (array_slice(is_array($data['blocks'] ?? null) ? $data['blocks'] : [], 0, self::MAX_BLOCKS) as $block) {
            $block = self::cleanBlock(is_array($block) ? $block : []);
            if ($block !== null) {
                $clean[] = $block;
            }
        }

        return $clean === [] ? '' : (string) json_encode(['blocks' => $clean], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** Valeur stockée (JSON de blocs, ou texte brut de l'ancien format) → JSON de blocs. */
    public static function normalize(?string $value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        $data = json_decode($value, true);

        return is_array($data) && is_array($data['blocks'] ?? null) ? $value : self::fromPlainText($value);
    }

    /** Texte brut de l'ancien format → JSON de blocs nettoyé. */
    public static function fromPlainText(string $text): string
    {
        $blocks = [];
        foreach (preg_split('/\n\s*\n/', trim(str_replace("\r\n", "\n", $text))) ?: [] as $block) {
            $block = trim($block);
            if (str_starts_with($block, '## ')) {
                // Seule la première ligne est l'intertitre, la suite reste un paragraphe.
                [$heading, $block] = array_pad(explode("\n", $block, 2), 2, '');
                $blocks[] = ['type' => 'header', 'data' => ['text' => self::plainInline(substr($heading, 3)), 'level' => 2]];
                $block = trim($block);
            }
            if ($block !== '') {
                $blocks[] = ['type' => 'paragraph', 'data' => ['text' => str_replace("\n", '<br>', self::plainInline($block))]];
            }
        }

        return self::sanitize((string) json_encode(['blocks' => $blocks], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /** Nombre de caractères du texte, sans la mise en forme (limites de longueur du BO). */
    public static function length(?string $value): int
    {
        return mb_strlen(self::text($value));
    }

    /** HTML prêt à afficher sur le site. */
    public static function toHtml(?string $json): string
    {
        $data = json_decode(self::normalize($json), true);
        $html = '';
        foreach (is_array($data['blocks'] ?? null) ? $data['blocks'] : [] as $block) {
            $block = self::cleanBlock(is_array($block) ? $block : []);
            if ($block === null) {
                continue;
            }
            $d = $block['data'];
            $html .= match ($block['type']) {
                'paragraph' => '<p>' . $d['text'] . '</p>',
                'header'    => sprintf('<h%1$d>%2$s</h%1$d>', $d['level'], $d['text']),
                'list'      => self::listHtml($d['style'], $d['items']),
                'quote'     => '<figure class="rt-quote"><blockquote><p>' . $d['text'] . '</p></blockquote>'
                               . ($d['caption'] !== '' ? '<figcaption>' . $d['caption'] . '</figcaption>' : '') . '</figure>',
                'delimiter' => '<hr>',
            };
        }

        return $html;
    }

    /** Texte brut (extrait, meta description). */
    public static function plainText(?string $json, int $max = 160): string
    {
        $text = self::text($json);

        return mb_strlen($text) > $max ? rtrim(mb_substr($text, 0, $max - 1)) . '…' : $text;
    }

    private static function text(?string $json): string
    {
        $text = strip_tags(str_replace('<', ' <', self::toHtml($json)));

        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    /** Ligne de l'ancien format : échappée, *mot* → italique. */
    private static function plainInline(string $text): string
    {
        $html = htmlspecialchars(trim($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return (string) preg_replace('/\*([^*\n]{1,80})\*/u', '<i>$1</i>', $html);
    }

    /** @param array<string, mixed> $block @return array{type: string, data: array<string, mixed>}|null */
    private static function cleanBlock(array $block): ?array
    {
        $data = is_array($block['data'] ?? null) ? $block['data'] : [];

        switch ($block['type'] ?? '') {
            case 'paragraph':
                $text = self::inline($data['text'] ?? '');

                return $text === '' ? null : ['type' => 'paragraph', 'data' => ['text' => $text]];
            case 'header':
                $text = self::inline($data['text'] ?? '');
                $level = min(3, max(2, (int) ($data['level'] ?? 2))); // h1 réservé au titre de la page

                return $text === '' ? null : ['type' => 'header', 'data' => ['text' => $text, 'level' => $level]];
            case 'list':
                $items = self::listItems($data['items'] ?? [], 1);

                return $items === [] ? null : ['type' => 'list', 'data' => [
                    'style' => ($data['style'] ?? '') === 'ordered' ? 'ordered' : 'unordered',
                    'items' => $items,
                ]];
            case 'quote':
                $text = self::inline($data['text'] ?? '');

                return $text === '' ? null : ['type' => 'quote', 'data' => ['text' => $text, 'caption' => self::inline($data['caption'] ?? '')]];
            case 'delimiter':
                return ['type' => 'delimiter', 'data' => []];
            default:
                return null; // type de bloc inconnu : ignoré
        }
    }

    /**
     * Accepte les deux formats d'Editor.js (liste de chaînes, ou objets {content, items}).
     *
     * @return list<array{content: string, items: list<mixed>}>
     */
    private static function listItems(mixed $items, int $depth): array
    {
        $clean = [];
        foreach (is_array($items) ? $items : [] as $item) {
            $content = is_array($item) ? ($item['content'] ?? '') : $item;
            $children = is_array($item) && $depth < self::MAX_DEPTH ? self::listItems($item['items'] ?? [], $depth + 1) : [];
            $content = self::inline($content);
            if ($content !== '' || $children !== []) {
                $clean[] = ['content' => $content, 'items' => $children];
            }
        }

        return $clean;
    }

    /** @param list<array{content: string, items: list<mixed>}> $items */
    private static function listHtml(string $style, array $items): string
    {
        $tag = $style === 'ordered' ? 'ol' : 'ul';
        $html = "<{$tag}>";
        foreach ($items as $item) {
            $html .= '<li>' . $item['content'] . ($item['items'] !== [] ? self::listHtml($style, $item['items']) : '') . '</li>';
        }

        return $html . "</{$tag}>";
    }

    private static function inline(mixed $html): string
    {
        if (!is_string($html) || trim($html) === '') {
            return '';
        }
        self::$sanitizer ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig())
                ->allowElement('b')
                ->allowElement('strong')
                ->allowElement('i')
                ->allowElement('em')
                ->allowElement('br')
                ->allowElement('a', ['href'])
                ->allowLinkSchemes(['https', 'http', 'mailto'])
                ->forceAttribute('a', 'rel', 'noopener noreferrer')
                ->withMaxInputLength(20000),
        );

        return trim(self::$sanitizer->sanitize($html));
    }
}
