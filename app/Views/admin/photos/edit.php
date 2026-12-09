<?php
/**
 * @var array<string, mixed> $photo @var array<string, mixed> $translations
 * @var array<string, array<string, mixed>> $fields @var array<int, string> $categories
 * @var int $usage @var array<string, string> $errors
 */
use App\Core\Csrf;
use App\Models\Photo;

$title = 'Photo n° ' . $photo['id'];
$view->share('title', $title);
$categoryId = $photo['category_id'] !== null ? (int) $photo['category_id'] : null;
?>
<header class="page-head">
    <div><p class="crumb"><a href="/admin/photos">Photos</a></p><h1>Photo n° <?= (int) $photo['id'] ?></h1></div>
</header>
<?= $view->partial('admin/partials/errors', ['errors' => $errors]) ?>

<div class="photo-edit">
    <figure class="photo-edit__preview">
        <img src="<?= e(Photo::url($photo['file_key'], 1280)) ?>" alt="" width="<?= (int) min(1280, $photo['width']) ?>" height="<?= (int) round(min(1280, $photo['width']) * $photo['height'] / max(1, $photo['width'])) ?>">
        <figcaption><?= (int) $photo['width'] ?> × <?= (int) $photo['height'] ?> px<?= $photo['has_avif'] ? ' · WebP + AVIF' : ' · WebP' ?></figcaption>
    </figure>

    <form method="post" action="/admin/photos/<?= (int) $photo['id'] ?>" class="form">
        <?= Csrf::field() ?>
        <div class="field">
            <label for="f-category-id">Catégorie</label>
            <select id="f-category-id" name="category_id">
                <option value="">Sans catégorie (photo utilisée ailleurs sur le site)</option>
<?php foreach ($categories as $id => $name): ?>
                <option value="<?= (int) $id ?>"<?= $categoryId === $id ? ' selected' : '' ?>><?= e($name) ?></option>
<?php endforeach; ?>
            </select>
        </div>
        <div class="field field--check">
            <input type="checkbox" id="f-is-visible" name="is_visible" value="1"<?= $photo['is_visible'] ? ' checked' : '' ?>>
            <label for="f-is-visible">Visible dans la galerie</label>
        </div>
        <?= $view->partial('admin/partials/translations', ['fields' => $fields, 'values' => $translations, 'errors' => $errors]) ?>
        <div class="form-actions"><button type="submit" class="btn btn--primary">Enregistrer</button></div>
    </form>
</div>

<section class="panel danger-zone">
    <h2>Supprimer cette photo</h2>
    <p><?= $usage > 0 ? 'Attention : elle est utilisée à ' . $usage . ' endroit' . ($usage > 1 ? 's' : '') . ' du site (projet, bloc de page ou couverture). Elle y sera retirée.' : 'Elle n’est utilisée nulle part ailleurs.' ?> La suppression est définitive.</p>
    <form method="post" action="/admin/photos/<?= (int) $photo['id'] ?>/supprimer" data-confirm="Supprimer définitivement cette photo ? Cette action ne peut pas être annulée.">
        <?= Csrf::field() ?>
        <button type="submit" class="btn btn--danger"><?= $view->partial('admin/partials/icon', ['name' => 'trash']) ?>Supprimer la photo</button>
    </form>
</section>
