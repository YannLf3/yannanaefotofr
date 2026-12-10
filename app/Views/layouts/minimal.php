<?php
/**
 * Layout de secours pour les erreurs 500/503 : AUCUN accès à la base
 * (la base est peut-être justement la cause de l'erreur).
 *
 * @var \App\Core\Vite $vite
 * @var string         $lang
 * @var string         $content
 * @var string|null    $title
 */
?>
<!doctype html>
<html lang="<?= e($lang) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e(($title ?? '') . ' — ' . t('brand.name')) ?></title>
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <?php
    // Si même le manifest Vite manque, la page reste lisible sans CSS.
    try {
        echo $vite->css('resources/css/front.css');
    } catch (\Throwable) {
    }
    ?>
</head>
<body>
    <main id="contenu" class="error-page error-page--minimal">
        <?= $content ?>
    </main>
</body>
</html>
