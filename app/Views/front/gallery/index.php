<?php
/**
 * Index de la galerie : les 6 catégories, en couleur, avec leur nombre de photos.
 *
 * @var array<string, mixed>              $section    contenu de gallery.index
 * @var list<array<string, mixed>>        $categories
 * @var array<int, array<string, mixed>>  $covers
 */
use App\Core\Picture;
?>
<header class="page-head container">
    <h1 data-reveal="lines" class="page-head__title"><?= em($section['title'] ?: t('gallery.title')) ?></h1>
<?php if ($section['intro'] !== ''): ?>
    <div data-reveal="up" class="page-head__intro prose"><?= paragraphs($section['intro']) ?></div>
<?php endif; ?>
</header>

<section class="container gallery-index" aria-labelledby="gallery-index-title">
    <h2 class="visually-hidden" id="gallery-index-title"><?= e(t('gallery.all')) ?></h2>
    <ul class="category-grid" data-reveal="grid" role="list">
<?php foreach ($categories as $i => $cat): $cover = $covers[(int) ($cat['cover_id'] ?? 0)] ?? null; ?>
        <li class="category-tile">
<?php if ($cover !== null): ?>
            <?= Picture::render($cover, '(min-width: 64rem) 30vw, (min-width: 40rem) 45vw, 100vw', ['alt' => '', 'class' => 'category-tile__media', 'eager' => $i < 3]) ?>
<?php endif; ?>
            <h3 class="category-tile__name">
                <a href="<?= e(route('gallery.category', ['slug' => (string) $cat['slug']])) ?>"><?= e($cat['name']) ?></a>
            </h3>
            <p class="category-tile__count"><?= e(tc('home.photo_count', (int) $cat['photo_count'])) ?></p>
        </li>
<?php endforeach; ?>
    </ul>
</section>
