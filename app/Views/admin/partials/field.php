<?php
/**
 * Un champ de formulaire avec son libellé, son aide et son erreur, reliés par
 * aria-describedby (le lecteur d'écran lit l'aide et l'erreur avec le champ).
 *
 * @var string      $name   attribut name
 * @var string      $key    clé d'erreur (ex. « fr.title ») → id « f-fr-title »
 * @var string      $label
 * @var array<string, mixed> $def  type, max, required, help, from…
 * @var string|null $value
 * @var array<string, string> $errors
 * @var bool        $required obligatoire ici (déjà calculé selon la langue)
 * @var string|null $slugFrom id du champ source pour le slug automatique
 */
$id = 'f-' . str_replace(['.', '_'], ['-', '-'], $key);
$type = $def['type'] ?? 'text';
$error = $errors[$key] ?? null;
$help = $def['help'] ?? null;
$describedBy = trim(($help ? $id . '-help ' : '') . ($error ? $id . '-error' : ''));
$value = (string) ($value ?? '');
$attrs = ' id="' . e($id) . '" name="' . e($name) . '"'
    . ($required ? ' required' : '')
    . ($describedBy !== '' ? ' aria-describedby="' . e($describedBy) . '"' : '')
    . ($error ? ' aria-invalid="true"' : '');
?>
<div class="field<?= $error ? ' field--error' : '' ?>">
    <label for="<?= e($id) ?>"><?= e($label) ?><?php if ($required): ?> <span class="field__req">obligatoire</span><?php endif; ?></label>
<?php if ($type === 'textarea'): ?>
    <textarea<?= $attrs ?> rows="<?= (int) ($def['max'] ?? 0) > 1000 ? 10 : 4 ?>" maxlength="<?= (int) $def['max'] ?>" data-count><?= e($value) ?></textarea>
<?php elseif ($type === 'richtext'): ?>
    <?php // Ancien format texte brut → blocs, sinon l'éditeur l'afficherait vide (voir RichText::normalize). ?>
    <?php $value = \App\Core\RichText::normalize($value); ?>
    <?php // Pas de « required » ici : ce champ est caché et rempli par l'éditeur au moment de l'envoi ; le serveur vérifie. ?>
    <textarea<?= str_replace(' required', '', $attrs) ?> class="field__richtext-source" data-editor hidden><?= e($value) ?></textarea>
    <div class="editor" data-editor-for="<?= e($id) ?>"></div>
    <noscript><p class="field__help">L’éditeur de texte a besoin de JavaScript.</p></noscript>
<?php elseif ($type === 'slug'): ?>
    <div class="field__slug">
        <span aria-hidden="true">/…/</span>
        <input type="text"<?= $attrs ?> value="<?= e($value) ?>" maxlength="160" pattern="[a-z0-9]+(-[a-z0-9]+)*" autocapitalize="off" spellcheck="false"<?= !empty($slugFrom) ? ' data-slug-from="' . e($slugFrom) . '"' : '' ?>>
    </div>
<?php else: ?>
    <input type="<?= $type === 'url' ? 'url' : ($type === 'email' ? 'email' : 'text') ?>"<?= $attrs ?> value="<?= e($value) ?>" maxlength="<?= (int) ($def['max'] ?? 500) ?>"<?= $type === 'text' ? ' data-count' : '' ?>>
<?php endif; ?>
<?php if ($help): ?>
    <p class="field__help" id="<?= e($id) ?>-help"><?= e($help) ?></p>
<?php endif; ?>
<?php if ($error): ?>
    <p class="field__error" id="<?= e($id) ?>-error"><?= $view->partial('admin/partials/icon', ['name' => 'alert']) ?><?= e($error) ?></p>
<?php endif; ?>
</div>
