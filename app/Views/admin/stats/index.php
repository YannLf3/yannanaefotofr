<?php
/**
 * Statistiques : graphique SVG dessiné côté serveur (aucune bibliothèque JS),
 * avec le tableau des chiffres dessous pour les lecteurs d'écran.
 *
 * @var int $days @var list<int> $periods @var list<array{day: string, views: int, visitors: int}> $series
 * @var int $views @var int $visitors @var int $clicks
 * @var list<array{value: string, views: int}> $pages @var list<array{value: string, views: int}> $referrers
 * @var list<array{value: string, views: int}> $langs @var list<array{value: string, views: int}> $devices
 * @var \App\Core\I18n $i18n
 */
$title = 'Statistiques';
$view->share('title', $title);
$w = 720;
$h = 220;
$pad = 28;
$max = max(1, ...array_column($series, 'views'));
$n = count($series);
$slot = ($w - $pad) / max(1, $n);
$bar = max(1.5, $slot * 0.6);
$deviceLabels = ['desktop' => 'Ordinateur', 'mobile' => 'Téléphone', 'tablet' => 'Tablette'];
$langLabels = [];
foreach ($i18n->codes() as $code) {
    $langLabels[$code] = $i18n->info($code)['native'] ?? $code;
}

$table = function (string $heading, array $rows, string $empty, array $labels = []): string {
    if ($rows === []) {
        return '<section class="panel"><h2>' . e($heading) . '</h2><p class="empty">' . e($empty) . '</p></section>';
    }
    $total = max(1, array_sum(array_column($rows, 'views')));
    $html = '<section class="panel"><h2>' . e($heading) . '</h2><table class="table table--compact"><tbody>';
    foreach ($rows as $row) {
        $label = $labels[$row['value']] ?? $row['value'];
        $html .= '<tr><td class="table__label">' . e($label) . '</td><td class="num">' . e(number_format($row['views'], 0, ',', ' '))
            . '</td><td class="num muted">' . e(round($row['views'] * 100 / $total)) . ' %</td></tr>';
    }

    return $html . '</tbody></table></section>';
};
?>
<header class="page-head">
    <h1>Statistiques</h1>
    <nav class="filters" aria-label="Période">
<?php foreach ($periods as $p): ?>
        <a href="/admin/statistiques?jours=<?= $p ?>"<?= $p === $days ? ' aria-current="page"' : '' ?>><?= $p === 365 ? '1 an' : $p . ' jours' ?></a>
<?php endforeach; ?>
    </nav>
</header>
<p class="lead">Mesure anonyme, sans cookie : chaque visiteur est compté une fois par jour, sans jamais être identifié.</p>

<section class="summary" aria-label="Totaux">
    <p><strong><?= e(number_format($views, 0, ',', ' ')) ?></strong> pages vues · <strong><?= e(number_format($visitors, 0, ',', ' ')) ?></strong> visiteurs (cumul quotidien) · <strong><?= e($clicks) ?></strong> clic<?= $clicks > 1 ? 's' : '' ?> sur « Soutenir sur Patreon »</p>
</section>

<section class="panel">
    <h2 id="chart-title">Pages vues et visiteurs par jour</h2>
    <svg class="chart" viewBox="0 0 <?= $w ?> <?= $h + 24 ?>" role="img" aria-labelledby="chart-title chart-desc">
        <desc id="chart-desc">Barres claires : pages vues. Barres foncées : visiteurs. Maximum : <?= $max ?> pages vues en un jour. Les chiffres détaillés sont dans le tableau sous le graphique.</desc>
        <line x1="<?= $pad ?>" y1="<?= $h ?>" x2="<?= $w ?>" y2="<?= $h ?>" class="chart__axis"/>
        <text x="0" y="12" class="chart__label"><?= $max ?></text>
        <text x="0" y="<?= $h ?>" class="chart__label">0</text>
<?php foreach ($series as $i => $point):
    $x = $pad + $i * $slot + ($slot - $bar) / 2;
    $vh = $point['views'] / $max * ($h - 16);
    $uh = $point['visitors'] / $max * ($h - 16);
?>
        <rect x="<?= round($x, 1) ?>" y="<?= round($h - $vh, 1) ?>" width="<?= round($bar, 1) ?>" height="<?= round($vh, 1) ?>" class="chart__views"><title><?= e(date('d/m', strtotime($point['day']))) ?> : <?= $point['views'] ?> pages vues, <?= $point['visitors'] ?> visiteurs</title></rect>
        <rect x="<?= round($x + $bar * 0.2, 1) ?>" y="<?= round($h - $uh, 1) ?>" width="<?= round($bar * 0.6, 1) ?>" height="<?= round($uh, 1) ?>" class="chart__visitors"/>
<?php if ($n <= 31 && ($i % max(1, intdiv($n, 6)) === 0 || $i === $n - 1)): ?>
        <text x="<?= round($x + $bar / 2, 1) ?>" y="<?= $h + 18 ?>" class="chart__label" text-anchor="middle"><?= e(date('d/m', strtotime($point['day']))) ?></text>
<?php endif; ?>
<?php endforeach; ?>
    </svg>
    <p class="legend"><span class="legend__swatch legend__swatch--views"></span>Pages vues <span class="legend__swatch legend__swatch--visitors"></span>Visiteurs</p>
    <details>
        <summary>Voir les chiffres jour par jour</summary>
        <table class="table table--compact">
            <thead><tr><th scope="col">Jour</th><th scope="col" class="num">Pages vues</th><th scope="col" class="num">Visiteurs</th></tr></thead>
            <tbody>
<?php foreach (array_reverse($series) as $point): ?>
                <tr><td><?= e(date('d/m/Y', strtotime($point['day']))) ?></td><td class="num"><?= $point['views'] ?></td><td class="num"><?= $point['visitors'] ?></td></tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </details>
</section>

<div class="columns">
    <?= $table('Pages les plus vues', $pages, 'Pas encore de visite sur cette période.') ?>
    <?= $table('Sites qui vous envoient des visiteurs', $referrers, 'Aucun site référent pour l’instant (les visites directes ne sont pas listées).') ?>
    <?= $table('Langue du site consultée', $langs, 'Pas de données.', $langLabels) ?>
    <?= $table('Appareils', $devices, 'Pas de données.', $deviceLabels) ?>
</div>
