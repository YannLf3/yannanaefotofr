<?php
/** @var list<array{type: string, message: string}> $flash */
use App\Core\Csrf;

$title = 'Vérification';
$view->share('title', $title);
?>
<img class="login-card__logo" src="/logo.svg" alt="À Travers Nos Yeux" width="180" height="84">
<h1>Code de vérification</h1>

<?= $view->partial('admin/partials/flash', ['flash' => $flash]) ?>

<form method="post" action="/admin/connexion/code" class="form">
    <?= Csrf::field() ?>
    <div class="field">
        <label for="f-code">Code à 6 chiffres de votre application</label>
        <p class="field__help" id="f-code-help">Sans votre téléphone, saisissez un code de secours.</p>
        <input type="text" id="f-code" name="code" autocomplete="one-time-code" inputmode="text" maxlength="20" required autofocus aria-describedby="f-code-help">
    </div>
    <button type="submit" class="btn btn--primary btn--block">Vérifier</button>
</form>
<p><a href="/admin/connexion">Recommencer la connexion</a></p>
