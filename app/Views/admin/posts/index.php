<?php
/** @var list<array<string, mixed>> $posts @var \App\Core\I18n $i18n */
$title = 'Blog';
$view->share('title', $title);
?>
<header class="page-head">
    <h1>Blog</h1>
    <div class="page-head__actions">
        <a class="btn" href="/admin/tags">Gérer les tags</a>
        <a class="btn btn--primary" href="/admin/articles/nouveau"><?= $view->partial('admin/partials/icon', ['name' => 'plus']) ?>Nouvel article</a>
    </div>
</header>
<?php if ($posts === []): ?>
<p class="empty">Aucun article pour l’instant. Cliquez sur « Nouvel article » pour raconter votre dernière sortie.</p>
<?php else: ?>
<table class="table">
    <thead><tr><th scope="col">Article</th><th scope="col">État</th><th scope="col">Langues</th></tr></thead>
    <tbody>
<?php foreach ($posts as $p):
    $langs = explode(',', (string) $p['langs']);
    $scheduled = $p['status'] === 'published' && $p['published_at'] > date('Y-m-d H:i:s');
?>
        <tr>
            <td><a href="/admin/articles/<?= (int) $p['id'] ?>"><strong><?= e($p['title'] ?? 'Sans titre') ?></strong></a></td>
            <td>
<?php if ($p['status'] === 'draft'): ?>
                <span class="status status--draft">Brouillon</span>
<?php elseif ($scheduled): ?>
                <span class="status status--scheduled">Programmé le <?= e(date('d/m/Y H:i', strtotime($p['published_at']))) ?></span>
<?php else: ?>
                <span class="status status--published">Publié le <?= e(date('d/m/Y', strtotime($p['published_at']))) ?></span>
<?php endif; ?>
            </td>
            <td><span class="lang-chips"><?php foreach ($i18n->codes() as $code): $has = in_array($code, $langs, true); ?><span class="lang-chip<?= $has ? '' : ' lang-chip--missing' ?>"><?= e(strtoupper($code)) ?><span class="visually-hidden"><?= $has ? ' traduit' : ' à traduire' ?></span></span><?php endforeach; ?></span></td>
        </tr>
<?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
