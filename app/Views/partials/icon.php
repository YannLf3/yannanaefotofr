<?php
/**
 * Icônes du site public : tracés SVG maison, trait 1,5 px sur une grille 20 × 20,
 * couleur héritée du texte (currentColor). Toujours décoratives : le texte voisin
 * (ou un libellé masqué) porte le sens, d'où aria-hidden.
 *
 * @var string $name
 */
$paths = [
    'arrow'    => '<path d="M4 10h12M11 5l5 5-5 5"/>',
    'external' => '<path d="M7 4h9v9M16 4L5 15"/>',
    'heart'    => '<path d="M10 16.5s-6.5-3.9-6.5-8.4A3.6 3.6 0 0110 6a3.6 3.6 0 016.5 2.1c0 4.5-6.5 8.4-6.5 8.4z" fill="currentColor"/>',
    'check'    => '<path d="M4 10.5l4 4 8-9"/>',
    'close'    => '<path d="M5 5l10 10M15 5L5 15"/>',
    'prev'     => '<path d="M12.5 4.5L7 10l5.5 5.5"/>',
    'next'     => '<path d="M7.5 4.5L13 10l-5.5 5.5"/>',
    'down'     => '<path d="M10 4v12M5 11l5 5 5-5"/>',
];
?>
<svg class="icon icon--<?= e($name) ?>" aria-hidden="true" focusable="false" width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><?= $paths[$name] ?? '' ?></svg>
