<?php
/**
 * @var array<string, mixed> $project @var array<string, mixed> $translations
 * @var array<string, array<string, mixed>> $fields @var list<array<string, mixed>> $photos
 * @var array<string, string> $errors
 */
use App\Core\Csrf;
use App\Models\Photo;

$isNew = $project['id'] === null;
$title = $isNew ? 'Nouveau projet' : ($translations['fr']['title'] ?? 'Projet');
$view->share('title', $title);
$action = $isNew ? '/admin/projets/nouveau' : '/admin/projets/' . (int) $project['id'];
$seriesIds = array_map(fn ($p) => (int) $p['id'], $project['photos']);
?>
<header class="page-head">
    <div><p class="crumb"><a href="/admin/projets">Projets</a></p><h1><?= e($title) ?></h1></div>
<?php if (!$isNew): ?>
    <div class="page-head__actions"><a class="btn" href="/admin/projets/<?= (int) $project['id'] ?>/apercu" target="_blank" rel="noopener"><?= $view->partial('admin/partials/icon', ['name' => 'eye']) ?>Aperçu sur le site <span class="visually-hidden">(nouvel onglet)</span></a></div>
<?php endif; ?>
</header>
<?= $view->partial('admin/partials/errors', ['errors' => $errors]) ?>

<form method="post" action="<?= e($action) ?>" class="form">
    <?= Csrf::field() ?>
    <input type="hidden" name="version" value="<?= (int) $project['version'] ?>">
    <fieldset class="panel choice">
        <legend>Visibilité</legend>
        <label><input type="radio" name="status" value="draft"<?= $project['status'] === 'draft' ? ' checked' : '' ?>> Brouillon <span class="muted">— invisible sur le site</span></label>
        <label><input type="radio" name="status" value="published"<?= $project['status'] === 'published' ? ' checked' : '' ?>> Publié</label>
    </fieldset>
    <?= $view->partial('admin/partials/translations', ['fields' => $fields, 'values' => $translations, 'errors' => $errors]) ?>
    <?= $view->partial('admin/partials/photo-picker', ['name' => 'cover_photo_id', 'label' => 'Photo de la carte', 'selected' => $project['cover_photo_id'] !== null ? (int) $project['cover_photo_id'] : null, 'photos' => $photos, 'errors' => $errors]) ?>
    <div class="form-actions"><button type="submit" class="btn btn--primary"><?= $isNew ? 'Créer le projet' : 'Enregistrer' ?></button></div>
</form>

<?php if (!$isNew): ?>
<section class="panel" id="serie">
    <h2>Série photo</h2>
<?php if ($project['photos'] === []): ?>
    <p class="empty">Aucune photo dans la série. Cochez des photos ci-dessous puis cliquez sur « Ajouter à la série ».</p>
<?php else: ?>
    <p class="panel__help">Faites glisser les photos ou utilisez les flèches pour changer l’ordre.</p>
    <ul class="photo-grid photo-grid--small" data-sortable data-sort-url="/admin/projets/<?= (int) $project['id'] ?>/photos/ordre">
<?php foreach ($project['photos'] as $i => $p): ?>
        <li class="photo-card" data-id="<?= (int) $p['id'] ?>" draggable="true">
            <img src="<?= e(Photo::url($p['file_key'], 640)) ?>" alt="<?= e($p['alt'] ?? '') ?>" width="160" height="<?= (int) round(160 * $p['height'] / max(1, $p['width'])) ?>" loading="lazy">
            <div class="photo-card__meta photo-card__order">
                <span class="grip" aria-hidden="true"><?= $view->partial('admin/partials/icon', ['name' => 'grip']) ?></span>
<?php foreach (['up' => 'Avancer', 'down' => 'Reculer'] as $dir => $label): ?>
                <form method="post" action="/admin/projets/<?= (int) $project['id'] ?>/photos/deplacer"><?= Csrf::field() ?><input type="hidden" name="photo_id" value="<?= (int) $p['id'] ?>"><input type="hidden" name="dir" value="<?= $dir ?>"><button type="submit" class="icon-btn"><?= $view->partial('admin/partials/icon', ['name' => $dir]) ?><span class="visually-hidden"><?= $label ?> la photo <?= $i + 1 ?></span></button></form>
<?php endforeach; ?>
                <form method="post" action="/admin/projets/<?= (int) $project['id'] ?>/photos/retirer"><?= Csrf::field() ?><input type="hidden" name="photo_id" value="<?= (int) $p['id'] ?>"><button type="submit" class="icon-btn"><?= $view->partial('admin/partials/icon', ['name' => 'trash']) ?><span class="visually-hidden">Retirer la photo <?= $i + 1 ?> de la série</span></button></form>
            </div>
        </li>
<?php endforeach; ?>
    </ul>
    <p class="sort-status" data-sort-status role="status"></p>
<?php endif; ?>

    <form method="post" action="/admin/projets/<?= (int) $project['id'] ?>/photos">
        <?= Csrf::field() ?>
        <fieldset class="photo-picker">
            <legend>Ajouter des photos à la série</legend>
            <div class="photo-picker__grid">
<?php foreach ($photos as $p): if (in_array((int) $p['id'], $seriesIds, true)) { continue; } ?>
                <label class="photo-picker__item">
                    <input type="checkbox" name="photo_ids[]" value="<?= (int) $p['id'] ?>">
                    <img src="<?= e(Photo::url($p['file_key'], 640)) ?>" alt="" width="160" height="<?= (int) round(160 * $p['height'] / max(1, $p['width'])) ?>" loading="lazy">
                    <span class="visually-hidden"><?= e(($p['alt'] ?? '') !== '' ? $p['alt'] : 'Photo n° ' . $p['id']) ?></span>
                </label>
<?php endforeach; ?>
            </div>
        </fieldset>
        <div class="form-actions"><button type="submit" class="btn">Ajouter à la série</button></div>
    </form>
</section>

<section class="panel danger-zone">
    <h2>Supprimer ce projet</h2>
    <p>Le récit et la série disparaissent du site. Les photos restent dans la médiathèque. La suppression est définitive.</p>
    <form method="post" action="/admin/projets/<?= (int) $project['id'] ?>/supprimer" data-confirm="Supprimer définitivement ce projet ?">
        <?= Csrf::field() ?>
        <button type="submit" class="btn btn--danger"><?= $view->partial('admin/partials/icon', ['name' => 'trash']) ?>Supprimer le projet</button>
    </form>
</section>
<?php endif; ?>
