<?php
/**
 * Layout sans menu (page de connexion).
 *
 * @var \App\Core\Vite $vite
 * @var string $nonce
 * @var string $content
 */
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Connexion — À Travers Nos Yeux</title>
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <?= $vite->css('resources/css/admin.css') ?>

</head>
<body class="admin admin--bare">
    <main id="contenu" class="login">
        <?= $content ?>
    </main>
</body>
</html>
