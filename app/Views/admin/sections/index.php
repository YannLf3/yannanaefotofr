<?php
/** @var list<array<string, mixed>> $sections @var array<string, mixed> $definitions @var \App\Core\I18n $i18n */
$title = 'Textes des pages';
$view->share('title', $title);
$byPage = [];
foreach ($sections as $s) {
    $byPage[$definitions['sections'][$s['code']]['page']][] = $s;
}
?>
<header class="page-head"><h1>Textes des pages</h1></header>
<p class="lead">Chaque bloc correspond à une partie d’une page du site. Choisissez celui à modifier.</p>

<?php foreach ($definitions['pages'] as $page => $pageLabel): if (empty($byPage[$page])) { continue; } ?>
<section class="panel">
    <h2><?= e($pageLabel) ?></h2>
    <ul class="rows">
<?php foreach ($byPage[$page] as $s): $langs = explode(',', (string) $s['langs']); ?>
        <li>
            <a class="rows__main" href="/admin/sections/<?= (int) $s['id'] ?>"><?= e($definitions['sections'][$s['code']]['label']) ?></a>
            <span class="lang-chips">
<?php foreach ($i18n->codes() as $code): $has = in_array($code, $langs, true); ?>
                <span class="lang-chip<?= $has ? '' : ' lang-chip--missing' ?>"><?= e(strtoupper($code)) ?><span class="visually-hidden"><?= $has ? ' rempli' : ' à traduire' ?></span></span>
<?php endforeach; ?>
            </span>
        </li>
<?php endforeach; ?>
    </ul>
</section>
<?php endforeach; ?>
