<?php
/**
 * Page « Comptes » (UserController).
 *
 * @var list<array<string, mixed>> $users
 * @var int                        $me      compte connecté
 * @var array<string, string>      $errors  clés « reset<ID>.champ » ou « new.champ »
 * @var int|null                   $openId  formulaire de mot de passe à rouvrir après une erreur
 * @var array<string, string>      $old     saisie du formulaire de création
 */
use App\Core\Csrf;
use App\Models\User;

$title = 'Comptes';
$view->share('title', $title);

/** Un champ du formulaire, relié à son aide et à son erreur (comme admin/partials/field). */
$input = function (string $prefix, string $name, string $label, string $type, string $autocomplete, string $value = '', ?string $help = null) use ($errors): string {
    $key = $prefix . '.' . $name;
    $id = 'f-' . $prefix . '-' . str_replace('_', '-', $name);
    $error = $errors[$key] ?? null;
    $describedBy = trim(($help ? $id . '-help ' : '') . ($error ? $id . '-error' : ''));

    return '<div class="field' . ($error ? ' field--error' : '') . '">'
        . '<label for="' . $id . '">' . e($label) . '</label>'
        . ($help ? '<p class="field__help" id="' . $id . '-help">' . e($help) . '</p>' : '')
        . '<input type="' . $type . '" id="' . $id . '" name="' . $name . '" autocomplete="' . $autocomplete . '" required'
        . ($value !== '' ? ' value="' . e($value) . '"' : '')
        . ($describedBy !== '' ? ' aria-describedby="' . $describedBy . '"' : '') . ($error ? ' aria-invalid="true"' : '') . '>'
        . ($error ? '<p class="field__error" id="' . $id . '-error">' . e($error) . '</p>' : '')
        . '</div>';
};
$passwordHelp = '12 caractères minimum. Une phrase de quatre mots est facile à retenir et difficile à deviner.';
?>
<header class="page-head">
    <div>
        <h1>Comptes</h1>
        <p class="lead">Les personnes qui peuvent se connecter ici. Tous les comptes voient et modifient tout.</p>
    </div>
</header>
<?= $view->partial('admin/partials/errors', ['errors' => $errors]) ?>

<table class="table">
    <thead>
        <tr><th scope="col">Prénom</th><th scope="col">E-mail</th><th scope="col">Dernière connexion</th><th scope="col">État</th></tr>
    </thead>
    <tbody>
<?php foreach ($users as $u): ?>
        <tr>
            <td><?= e($u['display_name']) ?><?= (int) $u['id'] === $me ? ' (vous)' : '' ?></td>
            <td><?= e($u['email']) ?></td>
            <td><?= $u['last_login_at'] ? e(date('d/m/Y à H:i', strtotime((string) $u['last_login_at']))) : 'Jamais' ?></td>
            <td><?= User::isLocked($u) ? 'Verrouillé jusqu’à ' . e(date('H:i', strtotime((string) $u['locked_until']))) . ' (trop d’essais)' : 'Actif' ?><?= !empty($u['has_totp']) ? ', double authentification' : '' ?></td>
        </tr>
<?php endforeach; ?>
    </tbody>
</table>

<?php foreach ($users as $u): if ((int) $u['id'] === $me) { continue; } $prefix = 'reset' . (int) $u['id']; ?>
<details class="panel"<?= $openId === (int) $u['id'] ? ' open' : '' ?>>
    <summary>Donner un nouveau mot de passe à <?= e($u['display_name']) ?></summary>
    <p>À faire si <?= e($u['display_name']) ?> a oublié son mot de passe ou si son compte est verrouillé. Ses sessions ouvertes seront fermées et le verrou levé. Transmettez le nouveau mot de passe de vive voix, pas par e-mail ; <?= e($u['display_name']) ?> pourra le changer ensuite dans « Mon compte ».</p>
    <form method="post" action="/admin/comptes/<?= (int) $u['id'] ?>/mot-de-passe" class="form">
        <?= Csrf::field() ?>
        <?= $input($prefix, 'password', 'Nouveau mot de passe pour ' . $u['display_name'], 'password', 'new-password', '', $passwordHelp) ?>
        <?= $input($prefix, 'confirm', 'Nouveau mot de passe, une seconde fois', 'password', 'new-password') ?>
        <?= $input($prefix, 'current', 'Votre mot de passe, pour confirmer', 'password', 'current-password') ?>
<?php if (!empty($u['has_totp'])): ?>
        <label><input type="checkbox" name="disable_totp" value="1"> Désactiver aussi sa double authentification (téléphone perdu)</label>
<?php endif; ?>
        <div class="form-actions"><button type="submit" class="btn btn--primary">Enregistrer le nouveau mot de passe</button></div>
    </form>
</details>
<?php endforeach; ?>

<details class="panel"<?= $old !== [] ? ' open' : '' ?>>
    <summary>Créer un compte</summary>
    <form method="post" action="/admin/comptes/nouveau" class="form">
        <?= Csrf::field() ?>
        <?= $input('new', 'display_name', 'Prénom affiché', 'text', 'off', $old['display_name'] ?? '') ?>
        <?= $input('new', 'email', 'E-mail (identifiant de connexion)', 'email', 'off', $old['email'] ?? '') ?>
        <?= $input('new', 'password', 'Mot de passe', 'password', 'new-password', '', $passwordHelp) ?>
        <?= $input('new', 'confirm', 'Mot de passe, une seconde fois', 'password', 'new-password') ?>
        <?= $input('new', 'current', 'Votre mot de passe, pour confirmer', 'password', 'current-password') ?>
        <div class="form-actions"><button type="submit" class="btn btn--primary">Créer le compte</button></div>
    </form>
</details>
