<?php
/**
 * Un article. Le corps vient de RichText::toHtml : blocs typés, HTML en liste blanche.
 *
 * @var array<string, mixed>              $post
 * @var array<string, mixed>|null         $cover
 * @var list<array<string, mixed>>        $tags
 * @var string                            $bodyHtml
 * @var string|null                       $contentLang
 */
use App\Core\Picture;

$langAttr = $contentLang !== null ? ' lang="' . e($contentLang) . '"' : '';
?>
<article class="post"<?= $langAttr ?>>
    <header class="page-head container post__head">
        <a class="link-cta page-head__back" href="<?= e(route('blog')) ?>">
            <?= $view->partial('partials/icon', ['name' => 'arrow']) ?>
            <span><?= e(t('blog.back')) ?></span>
        </a>
        <p class="post__date">
            <time datetime="<?= e(substr((string) $post['published_at'], 0, 10)) ?>"><?= e(t('blog.published', ['date' => date_long((string) $post['published_at'])])) ?></time>
        </p>
        <h1 data-reveal="lines" class="page-head__title post__title"><?= e($post['title']) ?></h1>
<?php if ((string) $post['excerpt'] !== ''): ?>
        <p data-reveal="up" class="page-head__intro"><?= e($post['excerpt']) ?></p>
<?php endif; ?>
<?php if ($tags !== []): ?>
        <ul class="post__tags" role="list" aria-label="<?= e(t('blog.tags')) ?>">
<?php foreach ($tags as $tag): ?>
            <li><a class="tag" href="<?= e(route('blog.tag', ['slug' => $tag['slug']])) ?>"><?= e($tag['name']) ?></a></li>
<?php endforeach; ?>
        </ul>
<?php endif; ?>
    </header>

<?php if ($cover !== null): ?>
    <div class="container post__cover">
        <?= Picture::render($cover, '(min-width: 90rem) 82rem, 100vw', ['alt' => (string) $cover['alt'], 'priority' => true]) ?>
    </div>
<?php endif; ?>

    <div class="container post__body section">
        <div class="prose" data-reveal="up"><?= $bodyHtml ?></div>
    </div>
</article>
