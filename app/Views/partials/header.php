<?php
/**
 * En-tête : nom du site (pas de logo pour l'instant, décision Q5), navigation, menu des langues.
 *
 * Navigation (guide « navbar ») : une seule liste de liens. Par défaut — et sans
 * JavaScript — elle est repliée derrière le bouton « Menu » (popover natif).
 * site-nav.js mesure l'espace : si tous les liens tiennent sur une ligne, il ajoute
 * .is-wide et retire l'attribut popover pour afficher la liste en ligne.
 *
 * @var string $routeName
 * @var string $lang
 */
$items = [
    'home'    => 'nav.home',
    'about'   => 'nav.about',
    'gallery' => 'nav.gallery',
    'blog'    => 'nav.blog',
    'contact' => 'nav.contact',
];
?>
<header class="site-header" data-site-header>
    <div class="site-header__inner" data-site-header-inner>
        <a class="brand" href="<?= e(route('home')) ?>" aria-label="<?= e(t('brand.home_link')) ?>">
            <span class="brand__name"><?= e(t('brand.name')) ?></span>
            <span class="brand__tagline"><?= e(t('brand.tagline')) ?></span>
        </a>

        <nav class="site-nav" aria-label="<?= e(t('nav.label')) ?>">
            <button class="site-nav__toggle" type="button" popovertarget="site-menu" aria-controls="site-menu">
                <?= e(t('nav.menu')) ?>
            </button>
            <ul id="site-menu" class="site-nav__list" popover="auto" data-site-menu>
<?php foreach ($items as $name => $label): ?>
                <li>
                    <a class="site-nav__link" href="<?= e(route($name)) ?>"<?= ($routeName ?? '') === $name ? ' aria-current="page"' : '' ?>>
                        <?= e(t($label)) ?>
                    </a>
                </li>
<?php endforeach; ?>
            </ul>
        </nav>

        <?= $view->partial('partials/lang-menu') ?>
    </div>
</header>
