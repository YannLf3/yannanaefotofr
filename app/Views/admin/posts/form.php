<?php
/**
 * @var array<string, mixed> $post @var array<string, mixed> $translations
 * @var array<string, array<string, mixed>> $fields @var list<array<string, mixed>> $photos
 * @var list<array<string, mixed>> $tags @var array<string, string> $errors
 */
use App\Core\Csrf;

$isNew = $post['id'] === null;
$title = $isNew ? 'Nouvel article' : ($translations['fr']['title'] ?? 'Article');
$view->share('title', $title);
$action = $isNew ? '/admin/articles/nouveau' : '/admin/articles/' . (int) $post['id'];
$date = $post['published_at'] ? date('Y-m-d\TH:i', strtotime((string) $post['published_at'])) : '';
?>
<header class="page-head">
    <div><p class="crumb"><a href="/admin/articles">Blog</a></p><h1><?= e($title) ?></h1></div>
<?php if (!$isNew): ?>
    <div class="page-head__actions"><a class="btn" href="/admin/articles/<?= (int) $post['id'] ?>/apercu" target="_blank" rel="noopener"><?= $view->partial('admin/partials/icon', ['name' => 'eye']) ?>Aperçu sur le site <span class="visually-hidden">(nouvel onglet)</span></a></div>
<?php endif; ?>
</header>
<?= $view->partial('admin/partials/errors', ['errors' => $errors]) ?>

<form method="post" action="<?= e($action) ?>" class="form" data-autosave="article-<?= (int) ($user['id'] ?? 0) ?>-<?= $isNew ? 'nouveau' : (int) $post['id'] ?>">
    <?= Csrf::field() ?>
    <input type="hidden" name="version" value="<?= (int) $post['version'] ?>">
    <div class="panel publish">
        <fieldset class="choice">
            <legend>Visibilité</legend>
            <label><input type="radio" name="status" value="draft"<?= $post['status'] === 'draft' ? ' checked' : '' ?>> Brouillon <span class="muted">— invisible sur le site</span></label>
            <label><input type="radio" name="status" value="published"<?= $post['status'] === 'published' ? ' checked' : '' ?>> Publié</label>
        </fieldset>
        <div class="field<?= isset($errors['published_at']) ? ' field--error' : '' ?>">
            <label for="f-published-at">Date de publication</label>
            <input type="datetime-local" id="f-published-at" name="published_at" value="<?= e($date) ?>" aria-describedby="f-published-at-help">
            <p class="field__help" id="f-published-at-help">Vide = maintenant. Une date future programme la publication.</p>
<?php if (isset($errors['published_at'])): ?><p class="field__error"><?= e($errors['published_at']) ?></p><?php endif; ?>
        </div>
    </div>

    <?= $view->partial('admin/partials/translations', ['fields' => $fields, 'values' => $translations, 'errors' => $errors]) ?>

    <fieldset class="panel choice choice--inline">
        <legend>Tags</legend>
<?php if ($tags === []): ?>
        <p class="empty">Aucun tag. <a href="/admin/tags/nouveau">Créer un tag</a> (par ex. « Dolomites », « Faune »).</p>
<?php endif; ?>
<?php foreach ($tags as $tag): ?>
        <label><input type="checkbox" name="tag_ids[]" value="<?= (int) $tag['id'] ?>"<?= in_array((int) $tag['id'], $post['tag_ids'], true) ? ' checked' : '' ?>> <?= e($tag['name'] ?? '') ?></label>
<?php endforeach; ?>
    </fieldset>

    <?= $view->partial('admin/partials/photo-picker', ['name' => 'cover_photo_id', 'label' => 'Photo de couverture', 'selected' => $post['cover_photo_id'] !== null ? (int) $post['cover_photo_id'] : null, 'photos' => $photos, 'errors' => $errors]) ?>

    <fieldset class="photo-picker" id="f-photo-ids" data-max="<?= \App\Models\Post::MAX_PHOTOS ?>">
        <legend>Galerie de l’article (<?= \App\Models\Post::MAX_PHOTOS ?> photos maximum)</legend>
        <p class="field__help">Cochez les photos à afficher sous le texte. Elles apparaissent dans l’ordre ci-dessous. Une photo masquée ou sans description n’est pas affichée.</p>
        <p class="field__help" data-max-status role="status"></p>
<?php if (isset($errors['photo_ids'])): ?><p class="field__error"><?= e($errors['photo_ids']) ?></p><?php endif; ?>
<?php if ($photos === []): ?>
        <p class="empty">La médiathèque est vide. <a href="/admin/photos">Importez d’abord des photos</a>, puis revenez ici.</p>
<?php else: ?>
        <div class="photo-picker__grid">
<?php foreach ($photos as $p): ?>
            <label class="photo-picker__item">
                <input type="checkbox" name="photo_ids[]" value="<?= (int) $p['id'] ?>"<?= in_array((int) $p['id'], $post['photo_ids'], true) ? ' checked' : '' ?>>
                <img src="<?= e(\App\Models\Photo::url($p['file_key'], 640)) ?>" alt="" width="160" height="<?= (int) round(160 * $p['height'] / max(1, $p['width'])) ?>" loading="lazy" decoding="async">
                <span class="visually-hidden"><?= e(($p['alt'] ?? '') !== '' ? $p['alt'] : 'Photo n° ' . $p['id']) ?></span>
            </label>
<?php endforeach; ?>
        </div>
<?php endif; ?>
    </fieldset>

    <div class="form-actions"><button type="submit" class="btn btn--primary"><?= $isNew ? 'Créer l’article' : 'Enregistrer' ?></button></div>
</form>

<?php if (!$isNew): ?>
<section class="panel danger-zone">
    <h2>Supprimer cet article</h2>
    <p>La suppression est définitive.</p>
    <form method="post" action="/admin/articles/<?= (int) $post['id'] ?>/supprimer" data-confirm="Supprimer définitivement cet article ?">
        <?= Csrf::field() ?>
        <button type="submit" class="btn btn--danger"><?= $view->partial('admin/partials/icon', ['name' => 'trash']) ?>Supprimer l’article</button>
    </form>
</section>
<?php endif; ?>
