<?php
/**
 * @var array<string, string> $errors
 * @var array<string, mixed>  $user
 * @var bool                  $enabled  double authentification active
 * @var string|null           $secret   clé en cours d'activation
 * @var string|null           $uri      lien otpauth:// correspondant
 * @var list<string>          $recovery codes de secours, à la seule activation
 */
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

<?php $confirm = function (string $id) use ($errors): string {
    $error = $errors['totp_password'] ?? null;

    return '<div class="field' . ($error ? ' field--error' : '') . '"><label for="' . $id . '">Votre mot de passe, pour confirmer</label>'
        . '<input type="password" id="' . $id . '" name="current" autocomplete="current-password" required>'
        . ($error ? '<p class="field__error">' . e($error) . '</p>' : '') . '</div>';
}; ?>
<section class="panel" id="double-authentification">
    <h2>Double authentification</h2>
<?php if ($recovery !== []): ?>
    <p><strong>Elle est activée. Notez ces codes de secours maintenant : ils ne seront plus affichés.</strong>
        Chacun remplace une fois le code de l’application, si vous perdez votre téléphone.</p>
    <ul>
<?php foreach ($recovery as $code): ?>
        <li><code><?= e($code) ?></code></li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php if ($enabled): ?>
    <p>Activée : un code de votre application est demandé à chaque connexion.</p>
    <form method="post" action="/admin/compte/2fa/desactiver" class="form">
        <?= Csrf::field() ?>
        <?= $confirm('f-totp-off') ?>
        <p><button type="submit" class="btn">Désactiver</button></p>
    </form>
<?php elseif ($secret !== null): ?>
    <p>Dans votre application d’authentification (Aegis, Google Authenticator, 1Password…), ajoutez un compte en saisissant cette clé :</p>
    <p><code><?= e(trim(chunk_split($secret, 4, ' '))) ?></code></p>
    <p>Sur le téléphone qui porte l’application, vous pouvez aussi <a href="<?= e($uri) ?>">l’ouvrir directement</a>.</p>
    <form method="post" action="/admin/compte/2fa/activer" class="form">
        <?= Csrf::field() ?>
        <div class="field<?= isset($errors['totp_code']) ? ' field--error' : '' ?>">
            <label for="f-totp-code">Code à 6 chiffres affiché par l’application</label>
            <input type="text" id="f-totp-code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required>
<?php if (isset($errors['totp_code'])): ?>
            <p class="field__error"><?= e($errors['totp_code']) ?></p>
<?php endif; ?>
        </div>
        <p><button type="submit" class="btn btn--primary">Activer</button></p>
    </form>
<?php else: ?>
    <p>Facultative. En plus du mot de passe, un code à 6 chiffres donné par une application de votre téléphone est demandé à la connexion.</p>
    <form method="post" action="/admin/compte/2fa/preparer" class="form">
        <?= Csrf::field() ?>
        <?= $confirm('f-totp-on') ?>
        <p><button type="submit" class="btn">Commencer l’activation</button></p>
    </form>
<?php endif; ?>
</section>
