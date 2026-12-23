<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Version Markdown d'une page publique, servie quand un agent envoie
 * « Accept: text/markdown ». Convertit le contenu de <main> : titres, textes,
 * listes, liens, images (description). Formulaires, boîtes de dialogue et
 * éléments décoratifs sont ignorés.
 */
final class Markdown
{
    private const SKIP = ['script', 'style', 'svg', 'form', 'dialog', 'button', 'template', 'noscript', 'canvas', 'nav'];
    private const BLOCK = ['p', 'div', 'section', 'article', 'header', 'footer', 'figure', 'figcaption', 'ul', 'ol', 'dl', 'dt', 'dd', 'address'];

    public static function fromHtml(string $html, string $baseUrl): string
    {
        $doc = new \DOMDocument();
        $previous = libxml_use_internal_errors(true); // balises HTML5 inconnues de libxml
        $doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $main = $doc->getElementsByTagName('main')->item(0);
        if ($main === null) {
            return '';
        }
        $title = trim((string) $doc->getElementsByTagName('title')->item(0)?->textContent);
        $text = self::node($main, rtrim($baseUrl, '/'));
        $text = (string) preg_replace(["/[ \t]+\n/", "/\n[ \t]+/", "/\n{3,}/"], ["\n", "\n", "\n\n"], $text);

        return ($title !== '' ? "---\ntitle: " . str_replace("\n", ' ', $title) . "\n---\n\n" : '') . trim($text) . "\n";
    }

    private static function node(\DOMNode $node, string $base): string
    {
        if ($node instanceof \DOMText) {
            return (string) preg_replace('/\s+/u', ' ', $node->textContent);
        }
        if (!$node instanceof \DOMElement) {
            return '';
        }
        $tag = strtolower($node->tagName);
        if (in_array($tag, self::SKIP, true) || $node->getAttribute('aria-hidden') === 'true' || $node->hasAttribute('hidden')) {
            return '';
        }
        if ($tag === 'img') {
            $alt = trim($node->getAttribute('alt'));

            return $alt === '' ? '' : '![' . $alt . '](' . self::absolute($node->getAttribute('src'), $base) . ')';
        }

        $inner = '';
        foreach ($node->childNodes as $child) {
            $inner .= self::node($child, $base);
        }
        $trimmed = trim($inner);

        return match (true) {
            preg_match('/^h([1-6])$/', $tag, $m) === 1 => "\n\n" . str_repeat('#', (int) $m[1]) . ' ' . preg_replace('/\s+/u', ' ', $trimmed) . "\n\n",
            $tag === 'br' => "\n",
            $tag === 'hr' => "\n\n---\n\n",
            $tag === 'a' => $trimmed === '' ? '' : '[' . preg_replace('/\s+/u', ' ', $trimmed) . '](' . self::absolute($node->getAttribute('href'), $base) . ')',
            $tag === 'li' => "\n- " . $trimmed,
            $tag === 'blockquote' => "\n\n> " . str_replace("\n", "\n> ", $trimmed) . "\n\n",
            ($tag === 'strong' || $tag === 'b') && $trimmed !== '' => '**' . $trimmed . '**',
            ($tag === 'em' || $tag === 'i') && $trimmed !== '' => '*' . $trimmed . '*',
            in_array($tag, self::BLOCK, true) => "\n\n" . $trimmed . "\n\n",
            default => $inner,
        };
    }

    private static function absolute(string $url, string $base): string
    {
        return str_starts_with($url, '/') && !str_starts_with($url, '//') ? $base . $url : $url;
    }
}
