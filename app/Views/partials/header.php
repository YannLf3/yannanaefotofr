<?php
/**
 * En-tête : logo (partials/logo.php), navigation, menu des langues.
 * Le lien du logo garde un nom accessible complet (nom + slogan) : le slogan n'est plus
 * affiché ici depuis le logo sur deux lignes, il reste dans le pied de page.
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
    'projects' => 'nav.projects',
    'blog'    => 'nav.blog',
    'contact' => 'nav.contact',
];
$items = array_diff_key($items, array_flip(\App\Models\Rubrics::empty()));
// Rubrique active : « gallery.category » appartient à « gallery », etc.
$section = explode('.', (string) ($routeName ?? ''))[0];
?>
<header class="site-header" data-site-header>
    <div class="site-header__inner" data-site-header-inner>
        <a class="brand" href="<?= e(route('home')) ?>" aria-label="<?= e(t('brand.home_link', ['name' => brand('name'), 'tagline' => brand('tagline')])) ?>">
            <?= $view->partial('partials/logo', ['class' => 'logo--header']) ?>
        </a>

        <nav class="site-nav" aria-label="<?= e(t('nav.label')) ?>">
            <button class="site-nav__toggle" type="button" popovertarget="site-menu" aria-controls="site-menu">
                <?= e(t('nav.menu')) ?>
            </button>
            <ul id="site-menu" class="site-nav__list" popover="auto" data-site-menu>
<?php foreach ($items as $name => $label): ?>
                <li>
                    <a class="site-nav__link" href="<?= e(route($name)) ?>"<?= $name === $section ? ' aria-current="' . ($name === ($routeName ?? '') ? 'page' : 'true') . '"' : '' ?>>
                        <?= e(t($label)) ?>
                    </a>
                </li>
<?php endforeach; ?>
            </ul>
        </nav>

        <?= $view->partial('partials/lang-menu') ?>
    </div>
</header>
