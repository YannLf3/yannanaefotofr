<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\Photo;

/**
 * Balise <picture> responsive pour une photo de la médiathèque.
 *
 * - AVIF d'abord (si généré), WebP ensuite : le navigateur prend le premier qu'il sait lire.
 * - srcset avec les largeurs réelles + sizes fourni par la vue : le navigateur choisit
 *   le fichier le plus léger pour la place réellement occupée.
 * - width/height = dimensions du fichier : le navigateur réserve la place avant le
 *   chargement, la page ne « saute » pas (CLS).
 * - Couleur dominante en fond pendant le chargement. La CSP du site interdit les
 *   attributs style="" ; on écrit donc une règle .ph-ID dans un <style nonce> unique
 *   émis par le layout (Picture::styles()).
 */
final class Picture
{
    /** @var array<int, string> id de photo => couleur '#rrggbb' */
    private static array $colors = [];

    /** @var array<int, float> id de photo => rapport largeur / hauteur */
    private static array $ratios = [];

    /** @var array<int, array{0: int, 1: int}> id de photo => point focal (%) quand il n'est pas au centre */
    private static array $focals = [];

    /**
     * @param array<string, mixed> $photo  ligne de la table photos (id, file_key, width, height, dominant_color, has_avif)
     * @param array{alt?: string, class?: string, eager?: bool, priority?: bool, imgClass?: string, reveal?: bool} $opts
     *        alt : '' pour une image décorative ; eager : image visible au premier écran ;
     *        priority : l'image principale de la page (LCP) ;
     *        reveal : apparition au scroll (rideau + zoom, voir resources/js/modules/motion.js)
     */
    public static function render(array $photo, string $sizes, array $opts = []): string
    {
        $id = (int) $photo['id'];
        $color = (string) ($photo['dominant_color'] ?? '');
        // Valeur relue en base : on la revalide avant de l'écrire dans du CSS.
        if (preg_match('/^#[0-9a-f]{6}$/i', $color)) {
            self::$colors[$id] = strtolower($color);
        }
        // Point focal choisi dans le BO : le recadrage (object-fit: cover) le garde visible
        $focalX = (int) ($photo['focal_x'] ?? 50);
        $focalY = (int) ($photo['focal_y'] ?? 50);
        if (($focalX !== 50 || $focalY !== 50) && $focalX >= 0 && $focalX <= 100 && $focalY >= 0 && $focalY <= 100) {
            self::$focals[$id] = [$focalX, $focalY];
        }

        $eager = !empty($opts['eager']) || !empty($opts['priority']);
        $class = trim('picture ph-' . $id . ' ' . ($opts['class'] ?? ''));
        $avif = !empty($photo['has_avif'])
            ? '<source type="image/avif" srcset="' . e(Photo::srcset($photo, 'avif')) . '" sizes="' . e($sizes) . '">'
            : '';

        $attrs = [
            'src'      => Photo::url((string) $photo['file_key'], 1280),
            'srcset'   => Photo::srcset($photo),
            'sizes'    => $sizes,
            'width'    => (string) (int) $photo['width'],
            'height'   => (string) (int) $photo['height'],
            'alt'      => (string) ($opts['alt'] ?? ''),
            'loading'  => $eager ? 'eager' : 'lazy',
            'decoding' => $eager ? 'sync' : 'async',
        ];
        if (!empty($opts['priority'])) {
            $attrs['fetchpriority'] = 'high';
        }
        if (!empty($opts['imgClass'])) {
            $attrs['class'] = (string) $opts['imgClass'];
        }

        $img = '<img';
        foreach ($attrs as $name => $value) {
            $img .= ' ' . $name . '="' . e($value) . '"';
        }
        $img .= '>';

        $reveal = !empty($opts['reveal']) ? ' data-reveal="image"' : '';

        return '<picture class="' . e($class) . '"' . $reveal . '>' . $avif . '<source type="image/webp" srcset="'
            . e((string) $attrs['srcset']) . '" sizes="' . e($sizes) . '">' . $img . '</picture>';
    }

    /**
     * URL absolue de la variante 1280 px (Open Graph, JSON-LD).
     *
     * @param array<string, mixed> $photo
     */
    public static function absoluteUrl(array $photo): string
    {
        return rtrim((string) Config::get('app.url'), '/') . Photo::url((string) $photo['file_key'], 1280);
    }

    /**
     * Classe « ar-ID » qui expose le rapport largeur/hauteur de la photo dans la
     * variable CSS --ar (grille justifiée de la galerie : chaque photo prend une
     * largeur proportionnelle à son format, sans être recadrée).
     *
     * @param array<string, mixed> $photo
     */
    public static function ratioClass(array $photo): string
    {
        $id = (int) $photo['id'];
        $height = max(1, (int) $photo['height']);
        self::$ratios[$id] = round((int) $photo['width'] / $height, 4);

        return 'ar-' . $id;
    }

    /** Règles CSS générées (couleurs de fond, formats), à placer dans le <head> (balise <style nonce>). */
    public static function styles(): string
    {
        $css = '';
        foreach (self::$colors as $id => $color) {
            $css .= '.ph-' . $id . '{background-color:' . $color . '}';
        }
        foreach (self::$focals as $id => [$x, $y]) {
            $css .= '.ph-' . $id . ' img{object-position:' . $x . '% ' . $y . '%}'; // entiers 0-100 revérifiés
        }
        foreach (self::$ratios as $id => $ratio) {
            $css .= '.ar-' . $id . '{--ar:' . $ratio . '}'; // nombre calculé en PHP : rien d'injectable
        }

        return $css;
    }
}
