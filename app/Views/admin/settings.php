<?php
/** @var array<string, array<string, mixed>> $definitions @var array<string, string> $values @var array<string, string> $errors */
use App\Core\Csrf;

$title = 'Réglages';
$view->share('title', $title);
?>
<header class="page-head"><h1>Réglages</h1></header>
<?= $view->partial('admin/partials/errors', ['errors' => $errors]) ?>
<form method="post" action="/admin/reglages" class="form">
    <?= Csrf::field() ?>
    <section class="panel">
        <h2>Soutien et contact</h2>
<?php foreach (['donation_url', 'contact_email', 'notify_email'] as $name): ?>
        <?= $view->partial('admin/partials/field', ['name' => $name, 'key' => $name, 'label' => $definitions[$name]['label'], 'def' => $definitions[$name], 'value' => $values[$name], 'errors' => $errors, 'required' => $definitions[$name]['required']]) ?>
<?php endforeach; ?>
    </section>
    <section class="panel">
        <h2>Réseaux sociaux</h2>
<?php foreach (['social_facebook', 'social_x', 'social_instagram'] as $name): ?>
        <?= $view->partial('admin/partials/field', ['name' => $name, 'key' => $name, 'label' => $definitions[$name]['label'], 'def' => $definitions[$name], 'value' => $values[$name], 'errors' => $errors, 'required' => false]) ?>
<?php endforeach; ?>
    </section>
    <div class="form-actions"><button type="submit" class="btn btn--primary">Enregistrer</button></div>
</form>
