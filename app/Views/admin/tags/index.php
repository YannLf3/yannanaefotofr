<?php
/** @var list<array<string, mixed>> $tags @var \App\Core\I18n $i18n */
$title = 'Tags du blog';
$view->share('title', $title);
?>
<header class="page-head">
    <div><p class="crumb"><a href="/admin/articles">Blog</a></p><h1>Tags du blog</h1></div>
    <div class="page-head__actions"><a class="btn btn--primary" href="/admin/tags/nouveau"><?= $view->partial('admin/partials/icon', ['name' => 'plus']) ?>Nouveau tag</a></div>
</header>
<p class="lead">Les tags permettent aux visiteurs de filtrer les articles (par lieu, par thème…).</p>
<?php if ($tags === []): ?>
<p class="empty">Aucun tag pour l’instant.</p>
<?php else: ?>
<ul class="rows panel">
<?php foreach ($tags as $tag): $langs = explode(',', (string) $tag['langs']); ?>
    <li>
        <a class="rows__main" href="/admin/tags/<?= (int) $tag['id'] ?>"><?= e($tag['name'] ?? 'Sans nom') ?></a>
        <span class="muted"><?= (int) $tag['post_count'] ?> article<?= $tag['post_count'] > 1 ? 's' : '' ?></span>
        <span class="lang-chips"><?php foreach ($i18n->codes() as $code): $has = in_array($code, $langs, true); ?><span class="lang-chip<?= $has ? '' : ' lang-chip--missing' ?>"><?= e(strtoupper($code)) ?><span class="visually-hidden"><?= $has ? ' traduit' : ' à traduire' ?></span></span><?php endforeach; ?></span>
    </li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
