<?php
/**
 * Accueil (maquette V4). Ordre : hero, grille du nom, À propos, galerie en bandes,
 * citation, projets, soutien.
 *
 * Hero : l'image fixe du refuge (public/3d/) est dans le HTML. C'est elle que voient les
 * visiteurs qui refusent les animations, et c'est l'élément LCP (fetchpriority="high",
 * jamais loading="lazy"). La scène three.js (hero-3d.js) vient en fondu par-dessus.
 *
 * Un bloc sans contenu indispensable (photo absente, aucun projet) n'est pas affiché :
 * pas de cadre vide sur le site.
 *
 * @var array<string, array<string, mixed>>  $s           contenus des sections home.*
 * @var list<array<string, mixed>>           $categories
 * @var list<array<string, mixed>>           $projects
 * @var array<int, array<string, mixed>>     $photos      photos indexées par id
 * @var string                               $donationUrl
 */
use App\Core\Picture;

$photo = fn (?int $id): ?array => $id !== null ? ($photos[$id] ?? null) : null;
$hero = $s['hero'];
$about = $s['about'];
$quote = $s['quote'];
$donate = $s['donate'];
$gridPhoto = $photo($s['name_grid']['photo_id']);
$aboutPhoto = $photo($about['photo_id']);
$donatePhoto = $photo($donate['photo_id']);
?>
<section class="hero" aria-labelledby="hero-title">
    <div class="hero__scene" data-hero-scene>
        <picture>
            <source media="(orientation: portrait)" srcset="/3d/refuge-fallback-portrait.webp" width="720" height="1280">
            <img class="hero__still" src="/3d/refuge-fallback.webp" width="1920" height="1198" alt="" fetchpriority="high">
        </picture>
    </div>
    <div class="hero__content container">
        <p data-reveal="up" class="hero__kicker"><?= e($hero['kicker']) ?></p>
        <h1 data-reveal="lines" class="hero__title" id="hero-title"><?= em($hero['title']) ?></h1>
        <a data-reveal="up" class="hero__hint" href="#a-propos">
            <?= $view->partial('partials/icon', ['name' => 'down']) ?>
            <span><?= e($hero['scroll_hint']) ?></span>
        </a>
    </div>
</section>

<?php if ($gridPhoto !== null): ?>
<div class="name-grid">
    <?= Picture::render($gridPhoto, '100vw', ['alt' => (string) $gridPhoto['alt'], 'class' => 'name-grid__photo']) ?>
    <div class="name-grid__words" aria-hidden="true">
<?php for ($i = 0; $i < 24; $i++): ?>
        <span><?= e(brand('name')) ?></span>
<?php endfor; ?>
    </div>
</div>
<?php endif; ?>

<section class="about-home section" id="a-propos" aria-labelledby="about-title">
    <div class="container about-home__grid">
        <div class="about-home__text">
            <h2 data-reveal="lines" class="section-title" id="about-title"><?= em($about['title']) ?></h2>
            <p data-reveal="up" class="about-home__lead"><?= e($about['lead']) ?></p>
            <div class="prose" data-reveal="up"><?= richtext($about['body']) ?></div>
            <a data-reveal="up" class="link-cta" href="<?= e(route('gallery')) ?>">
                <span><?= e($about['link_label']) ?></span>
                <?= $view->partial('partials/icon', ['name' => 'arrow']) ?>
            </a>
        </div>
<?php if ($aboutPhoto !== null): ?>
        <div class="about-home__media">
            <?= Picture::render($aboutPhoto, '(min-width: 64rem) 40vw, 100vw', ['alt' => (string) $aboutPhoto['alt'], 'reveal' => true]) ?>
        </div>
<?php endif; ?>
    </div>
</section>

<section class="bands-section section section--dark" aria-labelledby="gallery-title">
    <div class="container">
        <h2 data-reveal="lines" class="section-title" id="gallery-title"><?= em($s['gallery']['title']) ?></h2>
        <p data-reveal="up" class="bands-section__intro"><?= e(t('home.gallery_intro')) ?></p>
    </div>
    <ul class="bands" data-reveal="bands" role="list">
<?php foreach ($categories as $cat): $cover = $photo($cat['cover_id'] !== null ? (int) $cat['cover_id'] : null); ?>
        <li class="band band--<?= e($cat['code']) ?>">
            <a class="band__link" href="<?= e(route('gallery.category', ['slug' => (string) $cat['slug']])) ?>">
<?php if ($cover !== null): ?>
                <?= Picture::render($cover, '(min-width: 48rem) 34vw, 100vw', ['alt' => '', 'class' => 'band__media']) ?>
<?php endif; ?>
                <span class="band__name"><?= e($cat['name']) ?></span>
            </a>
        </li>
<?php endforeach; ?>
    </ul>
</section>

<?php if ($quote['text'] !== ''): ?>
<section class="quote section">
    <figure class="container quote__figure">
        <blockquote data-reveal="lines" class="quote__text"><p><?= e($quote['text']) ?></p></blockquote>
        <figcaption data-reveal="up" class="quote__author">— <cite><?= e($quote['author']) ?></cite></figcaption>
    </figure>
</section>
<?php endif; ?>

<?php if ($projects !== []): ?>
<section class="projects-home section" aria-labelledby="projects-title">
    <div class="container">
        <h2 data-reveal="lines" class="section-title" id="projects-title"><?= em($s['projects']['title']) ?></h2>
        <ul data-reveal="grid" class="project-grid" role="list">
<?php foreach ($projects as $project): ?>
            <li><?= $view->partial('partials/project-card', ['project' => $project, 'photos' => $photos, 'headingTag' => 'h3']) ?></li>
<?php endforeach; ?>
        </ul>
        <a data-reveal="up" class="link-cta projects-home__all" href="<?= e(route('projects')) ?>">
            <span><?= e(t('home.projects_all')) ?></span>
            <?= $view->partial('partials/icon', ['name' => 'arrow']) ?>
        </a>
    </div>
</section>
<?php endif; ?>

<section class="donate" aria-labelledby="donate-title">
<?php if ($donatePhoto !== null): ?>
    <?= Picture::render($donatePhoto, '100vw', ['alt' => '', 'class' => 'donate__bg']) ?>
<?php endif; ?>
    <div data-reveal="up" class="donate__card">
        <span class="donate__icon"><?= $view->partial('partials/icon', ['name' => 'heart']) ?></span>
        <h2 class="donate__title" id="donate-title"><?= e($donate['title']) ?></h2>
        <div class="donate__body"><?= richtext($donate['body']) ?></div>
<?php if ($donate['perk_1'] . $donate['perk_2'] . $donate['perk_3'] !== ''): ?>
        <ul class="donate__perks" role="list">
<?php foreach (['perk_1', 'perk_2', 'perk_3'] as $perk): if ($donate[$perk] !== ''): ?>
            <li><?= $view->partial('partials/icon', ['name' => 'check']) ?><span><?= e($donate[$perk]) ?></span></li>
<?php endif; endforeach; ?>
        </ul>
<?php endif; ?>
<?php if ($donationUrl !== ''): ?>
        <a class="button button--light donate__button" href="<?= e($donationUrl) ?>" target="_blank" rel="noopener" data-donate-link>
            <span><?= e($donate['button_label']) ?></span>
            <?= $view->partial('partials/icon', ['name' => 'external']) ?>
            <span class="visually-hidden"><?= e(t('a11y.external_link')) ?></span>
        </a>
<?php endif; ?>
<?php if ($donate['footnote'] !== ''): ?>
        <p class="donate__footnote"><?= e($donate['footnote']) ?></p>
<?php endif; ?>
    </div>
</section>
