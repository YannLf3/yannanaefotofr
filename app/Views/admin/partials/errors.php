<?php
/**
 * Récapitulatif des erreurs en haut du formulaire, avec un lien vers chaque champ
 * (bonne pratique d'accessibilité : on sait tout de suite quoi corriger, et où).
 *
 * @var array<string, string> $errors clé « fr.title » → champ id « f-fr-title »
 */
if ($errors === []) {
    return;
}
?>
<div class="notice notice--error" role="alert" tabindex="-1" data-error-summary>
    <?= $view->partial('admin/partials/icon', ['name' => 'alert']) ?>
    <div>
        <p><strong>Rien n’a été enregistré.</strong> <?= count($errors) > 1 ? 'Corrigez ces ' . count($errors) . ' points :' : 'Corrigez ce point :' ?></p>
        <ul>
<?php foreach ($errors as $key => $message): ?>
<?php if (str_starts_with($key, '_')): ?>
            <li><?= e($message) ?></li>
<?php else: ?>
            <li><a href="#f-<?= e(str_replace(['.', '_'], ['-', '-'], $key)) ?>"><?= e($message) ?></a></li>
<?php endif; ?>
<?php endforeach; ?>
        </ul>
    </div>
</div>
