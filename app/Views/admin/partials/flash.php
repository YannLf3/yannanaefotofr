<?php
/** Messages de confirmation / d'erreur (rôle status/alert lu par les lecteurs d'écran). @var list<array{type: string, message: string}> $flash */
foreach ($flash as $item):
    $isError = $item['type'] === 'error';
?>
<div class="notice notice--<?= $isError ? 'error' : 'success' ?>" role="<?= $isError ? 'alert' : 'status' ?>">
    <?= $view->partial('admin/partials/icon', ['name' => $isError ? 'alert' : 'check']) ?>
    <p><?= e($item['message']) ?></p>
</div>
<?php endforeach; ?>
