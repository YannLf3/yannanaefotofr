<?php
/**
 * @var array<string, mixed> $tag @var array<string, mixed> $translations
 * @var array<string, array<string, mixed>> $fields @var array<string, string> $errors
 */
use App\Core\Csrf;

$isNew = $tag['id'] === null;
$title = $isNew ? 'Nouveau tag' : ($translations['fr']['name'] ?? 'Tag');
$view->share('title', $title);
?>
<header class="page-head">
    <div><p class="crumb"><a href="/admin/tags">Tags du blog</a></p><h1><?= e($title) ?></h1></div>
</header>
<?= $view->partial('admin/partials/errors', ['errors' => $errors]) ?>
<form method="post" action="<?= $isNew ? '/admin/tags/nouveau' : '/admin/tags/' . (int) $tag['id'] ?>" class="form">
    <?= Csrf::field() ?>
    <?= $view->partial('admin/partials/translations', ['fields' => $fields, 'values' => $translations, 'errors' => $errors]) ?>
    <div class="form-actions"><button type="submit" class="btn btn--primary"><?= $isNew ? 'Créer le tag' : 'Enregistrer' ?></button></div>
</form>
<?php if (!$isNew): ?>
<section class="panel danger-zone">
    <h2>Supprimer ce tag</h2>
    <p>Le tag est retiré des articles ; les articles sont conservés.</p>
    <form method="post" action="/admin/tags/<?= (int) $tag['id'] ?>/supprimer" data-confirm="Supprimer ce tag ?">
        <?= Csrf::field() ?>
        <button type="submit" class="btn btn--danger"><?= $view->partial('admin/partials/icon', ['name' => 'trash']) ?>Supprimer le tag</button>
    </form>
</section>
<?php endif; ?>
