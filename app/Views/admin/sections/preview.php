<?php
/**
 * Aperçu des textes saisis, pas encore enregistrés.
 *
 * @var array<string, mixed> $def @var array<string, array<string, string>> $contents
 * @var array<string, mixed>|null $photo @var \App\Core\I18n $i18n
 */
use App\Models\Photo;

$title = 'Aperçu — ' . $def['label'];
$view->share('title', $title);
?>
<header class="page-head"><h1>Aperçu : <?= e($def['label']) ?></h1></header>
<div class="notice notice--info" role="status"><?= $view->partial('admin/partials/icon', ['name' => 'eye']) ?>
    <p>Rien n’est encore enregistré. Fermez cet onglet et cliquez sur « Enregistrer » pour mettre en ligne.</p></div>

<?php foreach ($i18n->codes() as $lang): $c = $contents[$lang] ?? []; $filled = array_filter($c, fn ($v) => $v !== '') !== []; ?>
<article class="preview panel" lang="<?= e($lang) ?>">
    <p class="preview__lang"><?= e($i18n->info($lang)['native'] ?? $lang) ?><?= $filled ? '' : ' — vide : le français s’affichera' ?></p>
<?php if ($filled): ?>
<?php foreach ($def['fields'] as $name => $field): if (($c[$name] ?? '') === '') { continue; } ?>
    <div class="preview__field">
        <p class="preview__label"><?= e($field['label']) ?></p>
        <div class="preview__value"><?= match ($field['type'] ?? 'text') {
            'richtext' => richtext($c[$name]),
            'textarea' => paragraphs($c[$name], true),
            default    => '<p>' . em($c[$name]) . '</p>',
        } ?></div>
    </div>
<?php endforeach; ?>
<?php endif; ?>
</article>
<?php endforeach; ?>

<?php if ($photo !== null): ?>
<figure class="panel preview__photo">
    <img src="<?= e(Photo::url($photo['file_key'], 1280)) ?>" alt="" width="<?= (int) min(1280, $photo['width']) ?>" height="<?= (int) round(min(1280, $photo['width']) * $photo['height'] / max(1, $photo['width'])) ?>">
</figure>
<?php endif; ?>
