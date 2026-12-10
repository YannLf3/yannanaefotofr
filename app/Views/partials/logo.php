<?php
/**
 * Logo (piste B, choisie par Yann le 10/12/2026) : le nom sur deux lignes, coupé par
 * une ligne de crête terracotta, comme l'horizon d'un paysage.
 *
 * Texte réel (nom modifiable dans le BO, polices déjà chargées par le site) : net à
 * toutes les tailles et sans fichier en plus. La crête est un petit SVG étiré à la
 * largeur du nom. Les versions figées en tracés (favicons, /logo.svg) sont produites
 * par docs/brand/build-logo.py — voir docs/design-system.md, « Logo ».
 *
 * Décoratif pour les lecteurs d'écran : le lien ou le bloc qui l'entoure porte le nom.
 *
 * @var string|null $class modificateur de taille (logo--header, logo--footer)
 */
$words = preg_split('/\s+/u', trim(brand('name'))) ?: [];
$cut = (int) ceil(count($words) / 2);
$top = implode(' ', array_slice($words, 0, $cut));
$bottom = implode(' ', array_slice($words, $cut));
?>
<span class="logo<?= !empty($class) ? ' ' . e($class) : '' ?>" aria-hidden="true">
    <span class="logo__top"><?= e($top) ?></span>
    <svg class="logo__ridge" viewBox="0 0 200 14" preserveAspectRatio="none" focusable="false"><path d="M0 13 L38 13 L58 4 L70 9 L84 1 L104 11 L118 7 L134 13 L200 13" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" vector-effect="non-scaling-stroke"/></svg>
<?php if ($bottom !== ''): ?>
    <span class="logo__bottom"><?= e($bottom) ?></span>
<?php endif; ?>
</span>
