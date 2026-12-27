<?php
/**
 * @var int $visits7 @var int $visitors7 @var int $clicks30
 * @var list<array<string, mixed>> $messages
 * @var list<array{type: string, label: string, lang: string, url: string}> $missing
 * @var array<string, string> $health
 * @var list<array{type: string, label: string, lang: string, url: string}> $outdated
 * @var int $noAlt photos sans description (absentes du site)
 * @var array<string, mixed> $user
 */
$title = 'Tableau de bord';
$view->share('title', $title);
?>
<header class="page-head">
    <h1>Bonjour <?= e($user['display_name'] ?? '') ?></h1>
    <div class="page-head__actions">
        <a class="btn btn--primary" href="/admin/photos"><?= $view->partial('admin/partials/icon', ['name' => 'upload']) ?>Importer des photos</a>
    </div>
</header>

<section class="summary" aria-label="Fréquentation">
    <p><strong><?= e(number_format($visits7, 0, ',', ' ')) ?></strong> page<?= $visits7 > 1 ? 's' : '' ?> vue<?= $visits7 > 1 ? 's' : '' ?> et <strong><?= e(number_format($visitors7, 0, ',', ' ')) ?></strong> visiteur<?= $visitors7 > 1 ? 's' : '' ?> ces 7 derniers jours ·
       <strong><?= e($clicks30) ?></strong> clic<?= $clicks30 > 1 ? 's' : '' ?> sur « Soutenir sur Patreon » en 30 jours.
       <a href="/admin/statistiques">Voir les statistiques</a></p>
</section>

<?php if ($noAlt > 0): ?>
<div class="notice notice--error" role="status">
    <?= $view->partial('admin/partials/icon', ['name' => 'alert']) ?>
    <p><strong><?= $noAlt ?> photo<?= $noAlt > 1 ? 's' : '' ?> sans description</strong> : <?= $noAlt > 1 ? 'elles ne sont pas affichées' : 'elle n’est pas affichée' ?> sur le site.
       <a href="/admin/photos?categorie=a-decrire">Écrire les descriptions</a></p>
</div>
<?php endif; ?>

<div class="columns">
    <section class="panel">
        <h2>Messages non lus</h2>
<?php if ($messages === []): ?>
        <p class="empty">Aucun nouveau message. Les messages envoyés depuis la page Contact arrivent ici.</p>
<?php else: ?>
        <ul class="list">
<?php foreach ($messages as $m): ?>
            <li><a href="/admin/messages/<?= (int) $m['id'] ?>"><strong><?= e($m['name']) ?></strong> — <?= e($m['excerpt']) ?>…</a>
                <time datetime="<?= e($m['created_at']) ?>"><?= e(date('d/m H:i', strtotime($m['created_at']))) ?></time></li>
<?php endforeach; ?>
        </ul>
<?php endif; ?>
    </section>

    <section class="panel">
        <h2>Traductions manquantes</h2>
<?php if ($missing === []): ?>
        <p class="empty">Tout le contenu publié est traduit en anglais et en espagnol.</p>
<?php else: ?>
        <p class="panel__help">Tant qu’une traduction manque, le site affiche le texte français à la place.</p>
        <ul class="list">
<?php foreach (array_slice($missing, 0, 12) as $item): ?>
            <li><a href="<?= e($item['url']) ?>"><span class="lang-chip"><?= e(strtoupper($item['lang'])) ?></span> <?= e($item['type']) ?> : <?= e($item['label']) ?></a></li>
<?php endforeach; ?>
        </ul>
<?php if (count($missing) > 12): ?>
        <p class="panel__help">… et <?= count($missing) - 12 ?> autres.</p>
<?php endif; ?>
<?php endif; ?>
    </section>
</div>

<?php if ($outdated !== []): ?>
<section class="panel">
    <h2>Traductions à revoir</h2>
    <p class="panel__help">Le texte français a changé depuis ces traductions.</p>
    <ul class="list">
<?php foreach (array_slice($outdated, 0, 12) as $item): ?>
        <li><a href="<?= e($item['url']) ?>"><span class="lang-chip"><?= e(strtoupper($item['lang'])) ?></span> <?= e($item['type']) ?> : <?= e($item['label']) ?></a></li>
<?php endforeach; ?>
    </ul>
<?php if (count($outdated) > 12): ?>
    <p class="panel__help">… et <?= count($outdated) - 12 ?> autres.</p>
<?php endif; ?>
</section>
<?php endif; ?>

<details class="panel">
    <summary>État technique du site</summary>
    <dl class="kv">
<?php foreach ($health as $label => $value): ?>
        <dt><?= e($label) ?></dt><dd<?= str_contains($value, 'NON') ? ' class="is-bad"' : '' ?>><?= e($value) ?></dd>
<?php endforeach; ?>
    </dl>
</details>
