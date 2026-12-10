<?php
/**
 * Page d'une catégorie : grille justifiée (chaque photo garde son format, aucune
 * n'est recadrée) + visionneuse <dialog>.
 *
 * Sans JavaScript, chaque vignette est un lien vers la grande image : tout reste
 * consultable. Avec JavaScript, lightbox.js ouvre la visionneuse à la place.
 *
 * @var array<string, mixed>        $category
 * @var list<array<string, mixed>>  $photos
 * @var list<array<string, mixed>>  $others
 * @var string|null                 $contentLang
 */
$langAttr = $contentLang !== null ? ' lang="' . e($contentLang) . '"' : '';
?>
<header class="page-head container"<?= $langAttr ?>>
    <a class="link-cta page-head__back" href="<?= e(route('gallery')) ?>">
        <?= $view->partial('partials/icon', ['name' => 'arrow']) ?>
        <span><?= e(t('gallery.all')) ?></span>
    </a>
    <h1 data-reveal="lines" class="page-head__title"><?= e($category['name']) ?></h1>
<?php if ((string) $category['intro'] !== ''): ?>
    <div data-reveal="up" class="page-head__intro prose"><?= paragraphs((string) $category['intro']) ?></div>
<?php endif; ?>
</header>

<section class="container gallery" aria-labelledby="gallery-photos-title">
    <h2 class="visually-hidden" id="gallery-photos-title"><?= e(tc('home.photo_count', count($photos))) ?></h2>
<?php if ($photos === []): ?>
    <p class="empty-state"><?= e(t('gallery.empty')) ?></p>
<?php else: ?>
    <?= $view->partial('partials/photo-grid', ['photos' => $photos, 'webgl' => true]) ?>
<?php endif; ?>
</section>

<?php if ($others !== []): ?>
<nav class="container other-categories" aria-labelledby="other-categories-title">
    <h2 class="other-categories__title" id="other-categories-title"><?= e(t('gallery.others')) ?></h2>
    <ul role="list">
<?php foreach ($others as $cat): ?>
        <li><a href="<?= e(route('gallery.category', ['slug' => (string) $cat['slug']])) ?>"><?= e($cat['name']) ?></a></li>
<?php endforeach; ?>
    </ul>
</nav>
<?php endif; ?>

<?php if ($photos !== []): ?>
<?= $view->partial('partials/lightbox') ?>
<?php endif; ?>
