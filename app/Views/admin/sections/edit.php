<?php
/**
 * @var array<string, mixed> $section @var array<string, mixed> $def
 * @var array<string, array<string, string>> $contents @var int $version
 * @var int|null $photoId @var list<array<string, mixed>> $photos
 * @var array<string, string> $errors @var string $pageLabel
 */
use App\Core\Csrf;

$title = $def['label'];
$view->share('title', $title);
$fields = array_map(fn ($f) => $f + ['type' => 'text'], $def['fields']);
?>
<header class="page-head">
    <div>
        <p class="crumb"><a href="/admin/sections">Textes des pages</a> › <?= e($pageLabel) ?></p>
        <h1><?= e($def['label']) ?></h1>
    </div>
</header>
<?= $view->partial('admin/partials/errors', ['errors' => $errors]) ?>

<form method="post" action="/admin/sections/<?= (int) $section['id'] ?>" class="form">
    <?= Csrf::field() ?>
    <input type="hidden" name="version" value="<?= (int) $version ?>">

<?php if ($fields !== []): ?>
    <?= $view->partial('admin/partials/translations', ['fields' => $fields, 'values' => $contents, 'errors' => $errors]) ?>
<?php endif; ?>

<?php if ($def['photo']): ?>
    <?= $view->partial('admin/partials/photo-picker', ['name' => 'photo_id', 'label' => 'Photo du bloc', 'selected' => $photoId, 'photos' => $photos, 'errors' => $errors,
        'help' => 'Cliquez sur une vignette pour la choisir.']) ?>
<?php endif; ?>

    <div class="form-actions">
        <button type="submit" class="btn btn--primary">Enregistrer</button>
<?php if ($fields !== []): ?>
        <button type="submit" class="btn" formaction="/admin/sections/<?= (int) $section['id'] ?>/apercu" formtarget="_blank">
            <?= $view->partial('admin/partials/icon', ['name' => 'eye']) ?>Aperçu <span class="visually-hidden">(nouvel onglet, rien n’est enregistré)</span>
        </button>
<?php endif; ?>
    </div>
</form>
