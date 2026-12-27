<?php
/**
 * Grille justifiée de photos (page catégorie, série d'un projet), ouverte dans la
 * visionneuse par lightbox.js. Sans JavaScript : chaque vignette mène à la page de la photo
 * (à la grande image si elle n'en a pas).
 * Les données de la visionneuse (srcset, légende, dimensions) sont portées par le lien.
 *
 * @var list<array<string, mixed>> $photos
 * @var int|null                   $eagerCount nombre de vignettes chargées tout de suite (haut de page)
 */
use App\Core\Picture;
use App\Models\Photo;
?>
<ul class="photo-grid" <?= ($eagerCount ?? 3) > 0 ? '' : 'data-reveal="grid" ' ?>role="list" data-lightbox-gallery>
<?php foreach ($photos as $i => $photo): ?>
<?php $page = Photo::pageUrl($photo); $full = Photo::url((string) $photo['file_key'], 2400); ?>
    <li class="photo-grid__item <?= e(Picture::ratioClass($photo)) ?>">
        <a class="photo-grid__link" href="<?= e($page ?? $full) ?>" data-full="<?= e($full) ?>"<?= $page !== null ? ' data-page' : '' ?>
           data-srcset="<?= e(Photo::srcset($photo)) ?>"
<?php if (!empty($photo['has_avif'])): ?>
           data-srcset-avif="<?= e(Photo::srcset($photo, 'avif')) ?>"
<?php endif; ?>
           data-width="<?= (int) $photo['width'] ?>" data-height="<?= (int) $photo['height'] ?>"
           data-caption="<?= e((string) $photo['caption']) ?>"
           data-meta="<?= e(implode(' · ', array_filter([trim((string) ($photo['place'] ?? '')), date_partial($photo['taken_on'] ?? null)]))) ?>">
            <?= Picture::render($photo, '(min-width: 64rem) 33vw, (min-width: 40rem) 50vw, 100vw', ['alt' => (string) $photo['alt'], 'eager' => $i < ($eagerCount ?? 3), 'priority' => $i === 0 && ($eagerCount ?? 3) > 0]) ?>
        </a>
    </li>
<?php endforeach; ?>
</ul>
