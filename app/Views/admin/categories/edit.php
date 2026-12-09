<?php
/**
 * @var array<string, mixed> $category @var array<string, mixed> $translations
 * @var array<string, array<string, mixed>> $fields @var int|null $coverId
 * @var list<array<string, mixed>> $photos @var array<string, string> $errors
 */
use App\Core\Csrf;

$name = $translations['fr']['name'] ?? $category['code'];
$title = 'Catégorie ' . $name;
$view->share('title', $title);
?>
<header class="page-head">
    <div><p class="crumb"><a href="/admin/categories">Catégories</a></p><h1><?= e($name) ?></h1></div>
</header>
<?= $view->partial('admin/partials/errors', ['errors' => $errors]) ?>
<form method="post" action="/admin/categories/<?= (int) $category['id'] ?>" class="form">
    <?= Csrf::field() ?>
    <?= $view->partial('admin/partials/translations', ['fields' => $fields, 'values' => $translations, 'errors' => $errors]) ?>
    <?= $view->partial('admin/partials/photo-picker', ['name' => 'cover_photo_id', 'label' => 'Photo de la bande (accueil)', 'selected' => $coverId, 'photos' => $photos, 'errors' => $errors,
        'help' => 'Seules les photos de cette catégorie sont proposées. Elle s’affichera en noir et blanc, puis en couleur au survol.']) ?>
    <div class="form-actions"><button type="submit" class="btn btn--primary">Enregistrer</button></div>
</form>
