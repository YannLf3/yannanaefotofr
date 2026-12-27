<?php
/**
 * Page d'une photo : l'image en grand, sa légende, la précédente et la suivante.
 *
 * @var array<string, mixed>      $photo
 * @var array<string, mixed>      $category
 * @var array<string, mixed>|null $previous
 * @var array<string, mixed>|null $next
 * @var int                       $position
 * @var int                       $total
 */
use App\Core\Picture;
use App\Models\Photo;

$meta = implode(' · ', array_filter([trim((string) $photo['place']), date_partial($photo['taken_on'] ?? null)]));
?>
<article class="container photo-page">
    <a class="link-cta page-head__back" href="<?= e(route('gallery.category', ['slug' => (string) $category['slug']])) ?>">
        <?= $view->partial('partials/icon', ['name' => 'arrow']) ?>
        <span><?= e($category['name']) ?></span>
    </a>
    <h1 class="photo-page__title"><?= e($photo['alt']) ?></h1>
    <figure class="photo-page__figure">
        <?= Picture::render($photo, '100vw', ['alt' => (string) $photo['alt'], 'priority' => true, 'class' => 'photo-page__media']) ?>
        <figcaption class="photo-page__caption">
<?php if (trim((string) $photo['caption']) !== ''): ?>
            <p><?= e($photo['caption']) ?></p>
<?php endif; ?>
<?php if ($meta !== ''): ?>
            <p class="photo-page__meta"><?= e($meta) ?></p>
<?php endif; ?>
            <p><a href="<?= e(Photo::url((string) $photo['file_key'], 2400)) ?>"><?= e(t('gallery.full_size')) ?></a></p>
        </figcaption>
    </figure>
<?php if ($previous !== null && $next !== null): ?>
    <nav class="photo-page__nav" aria-label="<?= e(t('lightbox.label')) ?>">
        <a class="tag" rel="prev" href="<?= e((string) Photo::pageUrl($previous)) ?>"><?= e(t('lightbox.prev')) ?></a>
        <span><?= e(t('lightbox.position', ['n' => $position, 'total' => $total])) ?></span>
        <a class="tag" rel="next" href="<?= e((string) Photo::pageUrl($next)) ?>"><?= e(t('lightbox.next')) ?></a>
    </nav>
<?php endif; ?>
</article>
