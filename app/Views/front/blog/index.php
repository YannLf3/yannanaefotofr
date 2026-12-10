<?php
/**
 * Liste des articles (tous, ou ceux d'un tag), 9 par page.
 *
 * @var string                            $heading
 * @var list<array<string, mixed>>        $posts
 * @var array<int, array<string, mixed>>  $photos
 * @var array<int, list<array<string, mixed>>> $tagsByPost
 * @var list<array<string, mixed>>        $allTags
 * @var array<string, mixed>|null         $currentTag
 * @var int                               $page
 * @var int                               $pages
 */
use App\Core\Picture;

$listUrl = $currentTag !== null ? route('blog.tag', ['slug' => (string) $currentTag['slug']]) : route('blog');
$pageUrl = fn (int $n): string => $n > 1 ? $listUrl . '?page=' . $n : $listUrl;
?>
<header class="page-head container">
<?php if ($currentTag !== null): ?>
    <a class="link-cta page-head__back" href="<?= e(route('blog')) ?>">
        <?= $view->partial('partials/icon', ['name' => 'arrow']) ?>
        <span><?= e(t('blog.all')) ?></span>
    </a>
<?php endif; ?>
    <h1 data-reveal="lines" class="page-head__title"><?= e($heading) ?></h1>
<?php if ($currentTag === null): ?>
    <p data-reveal="up" class="page-head__intro"><?= e(t('blog.intro')) ?></p>
<?php endif; ?>
</header>

<?php if ($allTags !== []): ?>
<nav class="container tag-filter" aria-label="<?= e(t('blog.filter')) ?>">
    <ul role="list">
        <li><a class="tag" href="<?= e(route('blog')) ?>"<?= $currentTag === null ? ' aria-current="page"' : '' ?>><?= e(t('blog.all')) ?></a></li>
<?php foreach ($allTags as $tag): ?>
        <li><a class="tag" href="<?= e(route('blog.tag', ['slug' => (string) $tag['slug']])) ?>"<?= $currentTag !== null && (int) $currentTag['id'] === (int) $tag['id'] ? ' aria-current="page"' : '' ?>><?= e($tag['name']) ?></a></li>
<?php endforeach; ?>
    </ul>
</nav>
<?php endif; ?>

<section class="container blog-list" aria-label="<?= e($heading) ?>">
<?php if ($posts === []): ?>
    <p class="empty-state"><?= e(t($currentTag !== null ? 'blog.empty_tag' : 'blog.empty')) ?></p>
<?php else: ?>
    <ul class="post-grid" data-reveal="grid" role="list">
<?php foreach ($posts as $post): $cover = $photos[(int) ($post['cover_photo_id'] ?? 0)] ?? null; ?>
        <li class="post-card">
<?php if ($cover !== null): ?>
            <?= Picture::render($cover, '(min-width: 64rem) 30vw, (min-width: 40rem) 45vw, 100vw', ['alt' => '', 'class' => 'post-card__media']) ?>
<?php endif; ?>
            <p class="post-card__date"><time datetime="<?= e(substr((string) $post['published_at'], 0, 10)) ?>"><?= e(date_long((string) $post['published_at'])) ?></time></p>
            <h2 class="post-card__title"><a href="<?= e(route('blog.show', ['slug' => (string) $post['slug']])) ?>"><?= e($post['title']) ?></a></h2>
<?php if ((string) $post['excerpt'] !== ''): ?>
            <p class="post-card__excerpt"><?= e($post['excerpt']) ?></p>
<?php endif; ?>
        </li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php if ($pages > 1): ?>
    <nav class="pagination" aria-label="<?= e(t('pagination.label')) ?>">
<?php if ($page > 1): ?>
        <a class="link-cta pagination__prev" href="<?= e($pageUrl($page - 1)) ?>" rel="prev">
            <?= $view->partial('partials/icon', ['name' => 'prev']) ?><span><?= e(t('pagination.prev')) ?></span>
        </a>
<?php endif; ?>
        <p class="pagination__status"><?= e(t('pagination.page', ['n' => $page, 'total' => $pages])) ?></p>
<?php if ($page < $pages): ?>
        <a class="link-cta pagination__next" href="<?= e($pageUrl($page + 1)) ?>" rel="next">
            <span><?= e(t('pagination.next')) ?></span><?= $view->partial('partials/icon', ['name' => 'next']) ?>
        </a>
<?php endif; ?>
    </nav>
<?php endif; ?>
</section>
