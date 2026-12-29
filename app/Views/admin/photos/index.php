<?php
/**
 * Médiathèque : zone d'import (glisser-déposer, ou bouton classique sans JS),
 * filtre par catégorie, grille triable.
 *
 * @var list<array<string, mixed>> $photos @var array<int, string> $categories
 * @var string $filter @var bool $sortable @var string $maxSize @var int $maxFiles
 * @var int $missing nombre de photos sans description (filtre « À décrire »)
 * @var int $untranslated photos à traduire @var bool $translator traduction automatique configurée
 */
use App\Core\Csrf;
use App\Models\Photo;

$title = 'Photos';
$view->share('title', $title);
$currentCategory = ctype_digit($filter) ? (int) $filter : null;
?>
<header class="page-head"><h1>Photos</h1></header>

<form method="post" action="/admin/photos/import" enctype="multipart/form-data" class="dropzone" data-dropzone>
    <?= Csrf::field() ?>
    <?= $view->partial('admin/partials/icon', ['name' => 'upload']) ?>
    <p class="dropzone__title">Glissez vos photos ici</p>
    <p class="dropzone__help">ou</p>
    <div class="dropzone__controls">
        <label class="btn btn--primary" for="f-photos">Choisir des fichiers</label>
        <input type="file" id="f-photos" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple class="visually-hidden" data-dropzone-input>
        <label for="f-category" class="dropzone__label">Ranger dans</label>
        <select id="f-category" name="category_id" data-dropzone-category>
            <option value="">Sans catégorie</option>
<?php foreach ($categories as $id => $name): ?>
            <option value="<?= (int) $id ?>"<?= $currentCategory === $id ? ' selected' : '' ?>><?= e($name) ?></option>
<?php endforeach; ?>
        </select>
        <button type="submit" class="btn" data-dropzone-submit>Envoyer</button>
    </div>
    <p class="dropzone__help">JPEG, PNG ou WebP, <?= e($maxSize) ?> maximum par photo. Les informations cachées (lieu GPS, appareil) sont supprimées automatiquement.</p>
    <ol class="upload-list" data-upload-list aria-live="polite"></ol>
</form>

<?php if ($untranslated > 0): ?>
<?php if ($translator): ?>
<div class="translate-bar" data-translate-photos hidden>
    <button type="button" class="btn">Traduire les <?= (int) $untranslated ?> photos manquantes</button>
    <p class="panel__help" role="status">Les traductions sont enregistrées et publiées sans relecture ; chacune reste corrigeable sur la page de la photo.</p>
</div>
<?php else: ?>
<p class="panel__help"><?= (int) $untranslated ?> photos ne sont pas traduites. La traduction automatique n’est pas encore configurée.</p>
<?php endif; ?>
<?php endif; ?>

<nav class="filters" aria-label="Filtrer par catégorie">
    <a href="/admin/photos"<?= $filter === 'toutes' ? ' aria-current="page"' : '' ?>>Toutes</a>
<?php foreach ($categories as $id => $name): ?>
    <a href="/admin/photos?categorie=<?= (int) $id ?>"<?= $filter === (string) $id ? ' aria-current="page"' : '' ?>><?= e($name) ?></a>
<?php endforeach; ?>
    <a href="/admin/photos?categorie=sans"<?= $filter === 'sans' ? ' aria-current="page"' : '' ?>>Sans catégorie</a>
<?php if ($missing > 0 || $filter === 'a-decrire'): ?>
    <a href="/admin/photos?categorie=a-decrire"<?= $filter === 'a-decrire' ? ' aria-current="page"' : '' ?>>À décrire (<?= (int) $missing ?>)</a>
<?php endif; ?>
</nav>
<?php if ($filter === 'a-decrire'): ?>
<p class="panel__help">Une photo sans description n’apparaît pas sur le site : les personnes aveugles ne sauraient pas ce qu’elle montre. Ouvrez chaque photo pour l’écrire.</p>
<?php endif; ?>

<?php if ($photos === [] && $filter === 'a-decrire'): ?>
<p class="empty">Toutes les photos ont une description.</p>
<?php elseif ($photos === []): ?>
<p class="empty">Aucune photo ici pour l’instant. Glissez-en dans la zone ci-dessus.</p>
<?php else: ?>
<?php if ($sortable): ?>
<p class="panel__help">Pour changer l’ordre d’affichage sur le site, faites glisser les photos ou utilisez les flèches.</p>
<?php elseif ($filter !== 'a-decrire'): ?>
<p class="panel__help">Choisissez une catégorie pour changer l’ordre des photos.</p>
<?php endif; ?>
<ul class="photo-grid"<?= $sortable ? ' data-sortable data-sort-url="/admin/photos/ordre" data-sort-scope="' . e((string) ($currentCategory ?? 'null')) . '"' : '' ?>>
<?php foreach ($photos as $p): $missingAlt = ($p['alt'] ?? '') === ''; ?>
    <li class="photo-card" id="photo-<?= (int) $p['id'] ?>" data-id="<?= (int) $p['id'] ?>"<?= $sortable ? ' draggable="true"' : '' ?>>
        <a href="/admin/photos/<?= (int) $p['id'] ?>" class="photo-card__img">
            <img src="<?= e(Photo::url($p['file_key'], 640)) ?>" alt="" width="240" height="<?= (int) round(240 * $p['height'] / max(1, $p['width'])) ?>" loading="lazy" decoding="async">
            <span class="visually-hidden">Modifier <?= e($missingAlt ? 'la photo n° ' . $p['id'] : $p['alt']) ?></span>
        </a>
        <div class="photo-card__meta">
<?php if ($missingAlt): ?>
            <span class="flag"><?= $view->partial('admin/partials/icon', ['name' => 'alert']) ?>Description à écrire</span>
<?php endif; ?>
<?php if (!$p['is_visible']): ?>
            <span class="flag flag--muted">Masquée</span>
<?php endif; ?>
<?php if ($sortable): ?>
            <span class="photo-card__order">
                <span class="grip" aria-hidden="true"><?= $view->partial('admin/partials/icon', ['name' => 'grip']) ?></span>
                <form method="post" action="/admin/photos/<?= (int) $p['id'] ?>/deplacer"><?= Csrf::field() ?><input type="hidden" name="dir" value="up"><button type="submit" class="icon-btn" title="Avancer"><?= $view->partial('admin/partials/icon', ['name' => 'up']) ?><span class="visually-hidden">Avancer la photo n° <?= (int) $p['id'] ?></span></button></form>
                <form method="post" action="/admin/photos/<?= (int) $p['id'] ?>/deplacer"><?= Csrf::field() ?><input type="hidden" name="dir" value="down"><button type="submit" class="icon-btn" title="Reculer"><?= $view->partial('admin/partials/icon', ['name' => 'down']) ?><span class="visually-hidden">Reculer la photo n° <?= (int) $p['id'] ?></span></button></form>
            </span>
<?php endif; ?>
        </div>
    </li>
<?php endforeach; ?>
</ul>
<p class="sort-status" data-sort-status role="status"></p>
<?php endif; ?>
