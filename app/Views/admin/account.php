<?php
/** @var array<string, string> $errors @var array<string, mixed> $user */
use App\Core\Csrf;

$title = 'Mon compte';
$view->share('title', $title);
$field = function (string $name, string $label, string $autocomplete, ?string $help = null) use ($errors): string {
    $error = $errors[$name] ?? null;
    $describedBy = trim(($help ? "f-{$name}-help " : '') . ($error ? "f-{$name}-error" : ''));

    return '<div class="field' . ($error ? ' field--error' : '') . '">'
        . '<label for="f-' . $name . '">' . e($label) . '</label>'
        . '<input type="password" id="f-' . $name . '" name="' . $name . '" autocomplete="' . $autocomplete . '" required'
        . ($describedBy !== '' ? ' aria-describedby="' . $describedBy . '"' : '') . ($error ? ' aria-invalid="true"' : '') . '>'
        . ($help ? '<p class="field__help" id="f-' . $name . '-help">' . e($help) . '</p>' : '')
        . ($error ? '<p class="field__error" id="f-' . $name . '-error">' . e($error) . '</p>' : '')
        . '</div>';
};
?>
<header class="page-head"><h1>Mon compte</h1></header>
<p class="lead">Connecté avec <strong><?= e($user['email'] ?? '') ?></strong>.</p>
<?= $view->partial('admin/partials/errors', ['errors' => $errors]) ?>
<form method="post" action="/admin/compte" class="form">
    <?= Csrf::field() ?>
    <section class="panel">
        <h2>Changer de mot de passe</h2>
        <?= $field('current', 'Mot de passe actuel', 'current-password') ?>
        <?= $field('password', 'Nouveau mot de passe', 'new-password', '12 caractères minimum. Une phrase de quatre mots est facile à retenir et difficile à deviner.') ?>
        <?= $field('confirm', 'Nouveau mot de passe, une seconde fois', 'new-password') ?>
    </section>
    <div class="form-actions"><button type="submit" class="btn btn--primary">Changer le mot de passe</button></div>
</form>
