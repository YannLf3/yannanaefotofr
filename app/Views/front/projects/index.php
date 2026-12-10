<?php
/**
 * Page Projets : tous les projets publiés, dans l'ordre du BO.
 *
 * @var list<array<string, mixed>>        $projects
 * @var array<int, array<string, mixed>>  $photos
 */
?>
<header class="page-head container">
    <h1 data-reveal="lines" class="page-head__title"><?= e(t('projects.title')) ?></h1>
</header>

<section class="container projects-page" aria-label="<?= e(t('projects.title')) ?>">
<?php if ($projects === []): ?>
    <p class="empty-state"><?= e(t('projects.empty')) ?></p>
<?php else: ?>
    <ul data-reveal="grid" class="project-grid project-grid--page" role="list">
<?php foreach ($projects as $project): ?>
        <li><?= $view->partial('partials/project-card', ['project' => $project, 'photos' => $photos, 'headingTag' => 'h2']) ?></li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
</section>
