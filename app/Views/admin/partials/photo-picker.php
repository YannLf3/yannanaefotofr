<?php
/**
 * Choix d'UNE photo de la médiathèque (boutons radio stylés en vignettes).
 *
 * @var string     $name
 * @var string     $label
 * @var int|null   $selected
 * @var list<array<string, mixed>> $photos
 * @var string|null $help
 * @var array<string, string> $errors
 */
use App\Models\Photo;

$error = $errors[$name] ?? null;
?>
<fieldset class="photo-picker" id="f-<?= e(str_replace('_', '-', $name)) ?>">
    <legend><?= e($label) ?></legend>
<?php if (!empty($help)): ?>
    <p class="field__help"><?= e($help) ?></p>
<?php endif; ?>
<?php if ($error): ?>
    <p class="field__error"><?= e($error) ?></p>
<?php endif; ?>
<?php if ($photos === []): ?>
    <p class="empty">La médiathèque est vide. <a href="/admin/photos">Importez d’abord des photos</a>, puis revenez ici.</p>
<?php else: ?>
    <div class="photo-picker__grid">
        <label class="photo-picker__item photo-picker__item--none">
            <input type="radio" name="<?= e($name) ?>" value=""<?= $selected === null ? ' checked' : '' ?>>
            <span>Aucune</span>
        </label>
<?php foreach ($photos as $photo): ?>
        <label class="photo-picker__item">
            <input type="radio" name="<?= e($name) ?>" value="<?= (int) $photo['id'] ?>"<?= $selected === (int) $photo['id'] ? ' checked' : '' ?>>
            <img src="<?= e(Photo::url($photo['file_key'], 640)) ?>" alt="" width="160" height="<?= (int) round(160 * $photo['height'] / max(1, $photo['width'])) ?>" loading="lazy" decoding="async">
            <span class="visually-hidden"><?= e($photo['alt'] !== null && $photo['alt'] !== '' ? $photo['alt'] : 'Photo n° ' . $photo['id']) ?></span>
        </label>
<?php endforeach; ?>
    </div>
<?php endif; ?>
</fieldset>
