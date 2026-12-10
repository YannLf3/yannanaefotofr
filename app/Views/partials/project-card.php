<?php
/**
 * Carte projet (accueil et page Projets) : photo, catégorie affichée, titre, résumé.
 *
 * Toute la carte est cliquable, mais un seul lien dans le DOM (sur le titre) : son
 * pseudo-élément ::after s'étend sur la carte. Le lecteur d'écran entend donc le titre
 * une fois, au lieu d'un lien géant qui lirait tout le contenu.
 *
 * @var array<string, mixed>              $project
 * @var array<int, array<string, mixed>>  $photos
 * @var string                            $headingTag h2 ou h3 selon la page
 */
use App\Core\Picture;

$cover = $photos[(int) ($project['cover_photo_id'] ?? 0)] ?? null;
$tag = $headingTag ?? 'h3';
?>
<article class="project-card">
<?php if ($cover !== null): ?>
    <?= Picture::render($cover, '(min-width: 48rem) 45vw, 100vw', ['alt' => '', 'class' => 'project-card__media']) ?>
<?php endif; ?>
    <div class="project-card__body">
        <p class="project-card__label"><?= e($project['category_label']) ?></p>
        <<?= $tag ?> class="project-card__title">
            <a href="<?= e(route('projects.show', ['slug' => (string) $project['slug']])) ?>"><?= e($project['title']) ?></a>
        </<?= $tag ?>>
        <p class="project-card__summary"><?= e($project['summary']) ?></p>
    </div>
</article>
