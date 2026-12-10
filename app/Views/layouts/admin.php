<?php
/**
 * Layout du back office : menu latéral + zone de travail.
 *
 * @var \App\Core\Vite $vite
 * @var string $nonce
 * @var string $content
 * @var array<string, mixed>|null $user
 * @var list<array{type: string, message: string}> $flash
 * @var int $unread
 * @var string $nav
 * @var string|null $title
 */
use App\Core\Csrf;

$menu = [
    ['dashboard', '/admin', 'Tableau de bord', 'dashboard'],
    ['sections', '/admin/sections', 'Textes des pages', 'text'],
    ['photos', '/admin/photos', 'Photos', 'image'],
    ['categories', '/admin/categories', 'Catégories', 'folder'],
    ['projects', '/admin/projets', 'Projets', 'layers'],
    ['posts', '/admin/articles', 'Blog', 'pen'],
    ['tags', '/admin/tags', 'Tags du blog', 'tag'],
    ['messages', '/admin/messages', 'Messages', 'mail'],
    ['stats', '/admin/statistiques', 'Statistiques', 'chart'],
    ['settings', '/admin/reglages', 'Réglages', 'settings'],
    ['users', '/admin/comptes', 'Comptes', 'user'],
    ['backup', '/admin/sauvegarde', 'Sauvegarde', 'down'],
];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e(($title ?? 'Administration') . ' — À Travers Nos Yeux') ?></title>
<?= $view->partial('partials/head-icons') ?>
    <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
    <?= $vite->css('resources/css/admin.css') ?>

    <?= $vite->js('resources/js/admin.js', $nonce) ?>

</head>
<body class="admin">
    <a class="skip-link" href="#contenu">Aller au contenu</a>
    <div class="admin-shell">
        <aside class="admin-sidebar">
            <a class="admin-brand" href="/admin">
                <img class="admin-brand__logo" src="/logo.svg" alt="À Travers Nos Yeux" width="112" height="52">
                <span class="admin-brand__sub">Administration</span>
            </a>
            <nav class="admin-nav" aria-label="Menu de l’administration">
                <ul>
<?php foreach ($menu as [$key, $href, $label, $icon]): ?>
                    <li>
                        <a href="<?= e($href) ?>"<?= $nav === $key ? ' aria-current="page"' : '' ?>>
                            <?= $view->partial('admin/partials/icon', ['name' => $icon]) ?>
                            <span><?= e($label) ?></span>
<?php if ($key === 'messages' && $unread > 0): ?>
                            <span class="count"><?= e($unread) ?><span class="visually-hidden"> non lu<?= $unread > 1 ? 's' : '' ?></span></span>
<?php endif; ?>
                        </a>
                    </li>
<?php endforeach; ?>
                </ul>
            </nav>
            <div class="admin-user">
                <a href="/admin/compte"<?= $nav === 'account' ? ' aria-current="page"' : '' ?>>
                    <?= $view->partial('admin/partials/icon', ['name' => 'user']) ?>
                    <span><?= e($user['display_name'] ?? '') ?></span>
                </a>
                <a href="/fr/" target="_blank" rel="noopener">
                    <?= $view->partial('admin/partials/icon', ['name' => 'external']) ?>
                    <span>Voir le site <span class="visually-hidden">(nouvel onglet)</span></span>
                </a>
                <form method="post" action="/admin/deconnexion">
                    <?= Csrf::field() ?>
                    <button type="submit"><?= $view->partial('admin/partials/icon', ['name' => 'logout']) ?><span>Se déconnecter</span></button>
                </form>
            </div>
        </aside>

        <main id="contenu" class="admin-main" tabindex="-1">
            <?= $view->partial('admin/partials/flash', ['flash' => $flash]) ?>
            <?= $content ?>
        </main>
    </div>
</body>
</html>
