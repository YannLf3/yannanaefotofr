<?php
/**
 * Un projet : en-tête (catégorie affichée, titre, résumé), photo de couverture,
 * récit (texte riche nettoyé par RichText), série photo dans la visionneuse.
 *
 * @var array<string, mixed>        $project
 * @var array<string, mixed>|null   $cover
 * @var list<array<string, mixed>>  $series
 * @var string                      $storyHtml  HTML produit par RichText::toHtml (liste blanche)
 * @var array<string, mixed>|null   $next
 * @var string|null                 $contentLang
 */
use App\Core\Picture;

$langAttr = $contentLang !== null ? ' lang="' . e($contentLang) . '"' : '';
?>
<article class="project"<?= $langAttr ?>>
    <header class="page-head container">
        <a class="link-cta page-head__back" href="<?= e(route('projects')) ?>">
            <?= $view->partial('partials/icon', ['name' => 'arrow']) ?>
            <span><?= e(t('projects.all')) ?></span>
        </a>
        <p class="project__label"><?= e($project['category_label']) ?></p>
        <h1 data-reveal="lines" class="page-head__title"><?= e($project['title']) ?></h1>
        <p data-reveal="up" class="page-head__intro"><?= e($project['summary']) ?></p>
    </header>

<?php if ($cover !== null): ?>
    <div class="project__cover">
        <?= Picture::render($cover, '100vw', ['alt' => (string) $cover['alt'], 'priority' => true]) ?>
    </div>
<?php endif; ?>

    <div class="container project__story section">
<?php if ($storyHtml !== ''): ?>
        <div class="prose" data-reveal="up"><?= $storyHtml ?></div>
<?php else: ?>
        <p class="empty-state"><?= e(t('projects.story_soon')) ?></p>
<?php endif; ?>
    </div>

<?php if ($series !== []): ?>
    <section class="container project__series" aria-labelledby="series-title">
        <h2 data-reveal="lines" class="section-title" id="series-title"><?= e(t('projects.series')) ?></h2>
        <?= $view->partial('partials/photo-grid', ['photos' => $series, 'eagerCount' => 0]) ?>
    </section>
<?php endif; ?>
</article>

<?php if ($next !== null): ?>
<nav class="next-link container" aria-label="<?= e(t('projects.next')) ?>">
    <a href="<?= e(route('projects.show', ['slug' => (string) $next['slug']])) ?>">
        <span class="next-link__label"><?= e(t('projects.next')) ?></span>
        <span class="next-link__title"><?= e($next['title']) ?></span>
        <?= $view->partial('partials/icon', ['name' => 'arrow']) ?>
    </a>
</nav>
<?php endif; ?>

<?php if ($series !== []): ?>
<?= $view->partial('partials/lightbox') ?>
<?php endif; ?>
