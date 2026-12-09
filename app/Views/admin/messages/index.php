<?php
/** @var list<array<string, mixed>> $messages @var int $page @var int $pages @var int $total */
$title = 'Messages';
$view->share('title', $title);
?>
<header class="page-head"><h1>Messages</h1></header>
<p class="lead">Messages envoyés depuis la page Contact. Ils sont supprimés automatiquement au bout de 12 mois.</p>
<?php if ($messages === []): ?>
<p class="empty">Aucun message pour l’instant.</p>
<?php else: ?>
<ul class="inbox panel">
<?php foreach ($messages as $m): $unread = $m['read_at'] === null; ?>
    <li class="<?= $unread ? 'is-unread' : '' ?>">
        <a href="/admin/messages/<?= (int) $m['id'] ?>">
            <span class="inbox__from"><?php if ($unread): ?><span class="dot" aria-hidden="true"></span><span class="visually-hidden">Non lu : </span><?php endif; ?><?= e($m['name']) ?></span>
            <span class="inbox__excerpt"><?= e($m['excerpt']) ?></span>
            <time datetime="<?= e($m['created_at']) ?>"><?= e(date('d/m/Y H:i', strtotime($m['created_at']))) ?></time>
        </a>
    </li>
<?php endforeach; ?>
</ul>
<?php if ($pages > 1): ?>
<nav class="pagination" aria-label="Pages de messages">
<?php for ($i = 1; $i <= $pages; $i++): ?>
    <a href="/admin/messages?page=<?= $i ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a>
<?php endfor; ?>
</nav>
<?php endif; ?>
<?php endif; ?>
