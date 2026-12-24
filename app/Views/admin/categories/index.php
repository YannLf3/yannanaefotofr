<?php
/** @var list<array<string, mixed>> $categories */
use App\Models\Photo;

$title = 'Catégories';
$view->share('title', $title);
?>
<header class="page-head"><h1>Catégories de la galerie</h1></header>
<p class="lead">Les sept catégories correspondent aux sept bandes de la galerie sur l’accueil. Vous pouvez changer leur nom, leur texte et leur photo de bande.</p>
<ul class="cards-list">
<?php foreach ($categories as $c): $cover = $c['cover_photo_id'] ? Photo::find((int) $c['cover_photo_id']) : null; ?>
    <li class="cat-row">
        <div class="cat-row__thumb"><?php if ($cover): ?><img src="<?= e(Photo::url($cover['file_key'], 640)) ?>" alt="" width="96" height="64" loading="lazy"><?php endif; ?></div>
        <div class="cat-row__text">
            <a href="/admin/categories/<?= (int) $c['id'] ?>"><strong><?= e($c['name'] ?? $c['code']) ?></strong></a>
            <span><?= (int) $c['photo_count'] ?> photo<?= $c['photo_count'] > 1 ? 's' : '' ?><?= $cover ? '' : ' · pas encore de photo de bande' ?></span>
        </div>
        <a class="btn btn--small" href="/admin/photos?categorie=<?= (int) $c['id'] ?>">Voir les photos</a>
    </li>
<?php endforeach; ?>
</ul>
