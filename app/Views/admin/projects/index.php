<?php
/** @var list<array<string, mixed>> $projects @var \App\Core\I18n $i18n */
use App\Core\Csrf;

$title = 'Projets';
$view->share('title', $title);
?>
<header class="page-head">
    <h1>Projets</h1>
    <div class="page-head__actions"><a class="btn btn--primary" href="/admin/projets/nouveau"><?= $view->partial('admin/partials/icon', ['name' => 'plus']) ?>Nouveau projet</a></div>
</header>
<p class="lead">Les quatre premiers projets publiés s’affichent sur l’accueil, dans cet ordre.</p>
<?php if ($projects === []): ?>
<p class="empty">Aucun projet. Un projet réunit un récit et une série de photos.</p>
<?php else: ?>
<table class="table">
    <thead><tr><th scope="col">Projet</th><th scope="col">État</th><th scope="col">Photos</th><th scope="col">Langues</th><th scope="col"><span class="visually-hidden">Ordre</span></th></tr></thead>
    <tbody>
<?php foreach ($projects as $i => $p): $langs = explode(',', (string) $p['langs']); ?>
        <tr>
            <td><a href="/admin/projets/<?= (int) $p['id'] ?>"><strong><?= e($p['title'] ?? 'Sans titre') ?></strong></a><br><span class="muted"><?= e($p['category_label'] ?? '') ?></span></td>
            <td><span class="status status--<?= e($p['status']) ?>"><?= $p['status'] === 'published' ? 'Publié' : 'Brouillon' ?></span></td>
            <td><?= (int) $p['photo_count'] ?></td>
            <td><span class="lang-chips"><?php foreach ($i18n->codes() as $code): $has = in_array($code, $langs, true); ?><span class="lang-chip<?= $has ? '' : ' lang-chip--missing' ?>"><?= e(strtoupper($code)) ?><span class="visually-hidden"><?= $has ? ' traduit' : ' à traduire' ?></span></span><?php endforeach; ?></span></td>
            <td class="table__actions">
<?php foreach (['up' => 'Monter', 'down' => 'Descendre'] as $dir => $label): ?>
                <form method="post" action="/admin/projets/<?= (int) $p['id'] ?>/deplacer"><?= Csrf::field() ?><input type="hidden" name="dir" value="<?= $dir ?>"><button type="submit" class="icon-btn"<?= ($dir === 'up' && $i === 0) || ($dir === 'down' && $i === count($projects) - 1) ? ' disabled' : '' ?>><?= $view->partial('admin/partials/icon', ['name' => $dir]) ?><span class="visually-hidden"><?= $label ?> « <?= e($p['title'] ?? '') ?> »</span></button></form>
<?php endforeach; ?>
            </td>
        </tr>
<?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
