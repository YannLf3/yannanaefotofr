<?php
/**
 * Champs traduits, un onglet par langue (FR / EN / ES, lus depuis la config).
 *
 * Sans JavaScript : les trois langues s'affichent l'une sous l'autre.
 * Avec JavaScript (lang-tabs.js) : de vrais onglets accessibles (rôles ARIA, flèches).
 * Un onglet « à traduire » signale une langue vide : le site affichera le français.
 *
 * @var \App\Core\I18n $i18n
 * @var array<string, array<string, mixed>> $fields
 * @var array<string, array<string, mixed>> $values [lang => [champ => valeur]]
 * @var array<string, string> $errors
 * @var list<string>|null $stale langues dont le français a changé depuis la traduction
 */
$default = $i18n->default();
$stale ??= [];
?>
<div class="lang-tabs" data-lang-tabs>
    <div class="lang-tabs__list" role="tablist" aria-label="Langue du contenu" data-tablist hidden>
<?php foreach ($i18n->codes() as $lang):
    $empty = array_filter($values[$lang] ?? [], fn ($v, $k) => $v !== null && $v !== '' && isset($fields[$k]) && empty($fields[$k]['alone']), ARRAY_FILTER_USE_BOTH) === [];
    $hasError = array_filter(array_keys($errors), fn ($k) => str_starts_with($k, $lang . '.')) !== [];
?>
        <button type="button" role="tab" id="tab-<?= e($lang) ?>" aria-controls="panel-<?= e($lang) ?>" data-lang="<?= e($lang) ?>">
            <?= e(strtoupper($lang)) ?>
<?php if ($hasError): ?>
            <span class="tab-badge tab-badge--error">à corriger</span>
<?php elseif (in_array($lang, $stale, true)): ?>
            <span class="tab-badge">à revoir</span>
<?php elseif ($empty && $lang !== $default): ?>
            <span class="tab-badge">à traduire</span>
<?php endif; ?>
        </button>
<?php endforeach; ?>
    </div>
<?php if (\App\Core\Translator::configured()): ?>
    <div class="translate" data-translate hidden>
        <button type="button" class="btn btn--primary btn--small">Proposer la traduction</button>
        <p role="status">Remplit les champs vides des autres langues à partir du français.</p>
    </div>
<?php endif; ?>

<?php foreach ($i18n->codes() as $lang): ?>
    <fieldset class="lang-panel" id="panel-<?= e($lang) ?>" role="tabpanel" aria-labelledby="tab-<?= e($lang) ?>" data-panel="<?= e($lang) ?>">
        <legend>
            <?= e($i18n->info($lang)['native'] ?? $lang) ?>
            <span><?= $lang === $default ? 'langue principale' : 'facultatif : si vide, le français s’affiche' ?></span>
        </legend>
<?php if (in_array($lang, $stale, true)): ?>
        <div class="review">
            <p><strong>Le français a changé depuis cette traduction.</strong> Relisez-la et corrigez-la.</p>
<?php if (\App\Core\Translator::configured()): ?>
            <button type="button" class="btn btn--small" data-replace="<?= e($lang) ?>" hidden>Retraduire et remplacer</button>
<?php endif; ?>
            <label><input type="checkbox" name="review_ok[]" value="<?= e($lang) ?>"> Toujours correcte (retire l’alerte à l’enregistrement)</label>
        </div>
<?php endif; ?>
<?php foreach ($fields as $name => $def): ?>
        <?= $view->partial('admin/partials/field', [
            'name'     => "t[{$lang}][{$name}]",
            'key'      => "{$lang}.{$name}",
            'label'    => $def['label'],
            'def'      => $def,
            'value'    => $values[$lang][$name] ?? '',
            'errors'   => $errors,
            'required' => !empty($def['required']) && $lang === $default,
            'slugFrom' => ($def['type'] ?? '') === 'slug' && !empty($def['from']) ? 'f-' . $lang . '-' . str_replace('_', '-', $def['from']) : null,
        ]) ?>
<?php endforeach; ?>
    </fieldset>
<?php endforeach; ?>
</div>
