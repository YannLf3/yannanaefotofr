<?php
/** @var array<string, mixed> $message */
use App\Core\Csrf;

$title = 'Message de ' . $message['name'];
$view->share('title', $title);
?>
<header class="page-head">
    <div><p class="crumb"><a href="/admin/messages">Messages</a></p><h1>Message de <?= e($message['name']) ?></h1></div>
</header>
<article class="panel message">
    <dl class="kv">
        <dt>De</dt><dd><?= e($message['name']) ?> — <a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a></dd>
        <dt>Reçu le</dt><dd><?= e(date('d/m/Y à H:i', strtotime($message['created_at']))) ?></dd>
        <dt>Langue du site</dt><dd><?= e(strtoupper($message['lang'])) ?></dd>
    </dl>
    <div class="message__body"><?= nl2br(e($message['body']), false) ?></div>
</article>
<div class="form-actions">
    <a class="btn btn--primary" href="mailto:<?= e($message['email']) ?>?subject=<?= e(rawurlencode('Re: votre message — À Travers Nos Yeux')) ?>">Répondre par e-mail</a>
    <form method="post" action="/admin/messages/<?= (int) $message['id'] ?>/non-lu"><?= Csrf::field() ?><button type="submit" class="btn">Marquer comme non lu</button></form>
    <form method="post" action="/admin/messages/<?= (int) $message['id'] ?>/supprimer" data-confirm="Supprimer définitivement ce message ?"><?= Csrf::field() ?><button type="submit" class="btn btn--danger"><?= $view->partial('admin/partials/icon', ['name' => 'trash']) ?>Supprimer</button></form>
</div>
