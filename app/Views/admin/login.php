<?php
/** @var list<array{type: string, message: string}> $flash @var string $email */
use App\Core\Csrf;
?>
<div class="login__card">
    <p class="login__brand"><img src="/logo.svg" alt="À Travers Nos Yeux" width="138" height="64"></p>
    <h1>Connexion à l’administration</h1>
    <?= $view->partial('admin/partials/flash', ['flash' => $flash]) ?>
    <form method="post" action="/admin/connexion" class="stack">
        <?= Csrf::field() ?>
        <div class="field">
            <label for="f-email">Adresse e-mail</label>
            <input type="email" id="f-email" name="email" value="<?= e($email) ?>" autocomplete="username" required autofocus>
        </div>
        <div class="field">
            <label for="f-password">Mot de passe</label>
            <input type="password" id="f-password" name="password" autocomplete="current-password" required>
        </div>
        <button type="submit" class="btn btn--primary btn--block">Se connecter</button>
    </form>
</div>
