<?php
/**
 * Layout du site public.
 *
 * @var \App\Core\I18n   $i18n
 * @var \App\Core\Vite   $vite
 * @var string           $nonce
 * @var string           $lang
 * @var array<string,string> $alternates  URL de la page dans chaque langue
 * @var string           $content
 * @var string|null      $title
 * @var string|null      $description
 * @var bool|null        $noindex
 */
$baseUrl = rtrim((string) config('app.url'), '/');
$brand = t('brand.name');
$pageTitle = !empty($title) ? $title . ' — ' . $brand : $brand . ' — ' . t('brand.tagline');
?>
<!doctype html>
<html lang="<?= e($lang) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
<?php if (!empty($description)): ?>
    <meta name="description" content="<?= e($description) ?>">
<?php endif; ?>
<?php if (!empty($noindex)): ?>
    <meta name="robots" content="noindex">
<?php elseif (!empty($alternates)): ?>
    <link rel="canonical" href="<?= e($baseUrl . $alternates[$lang]) ?>">
<?php foreach ($alternates as $code => $path): ?>
    <link rel="alternate" hreflang="<?= e($code) ?>" href="<?= e($baseUrl . $path) ?>">
<?php endforeach; ?>
    <link rel="alternate" hreflang="x-default" href="<?= e($baseUrl . $alternates[$i18n->default()]) ?>">
<?php endif; ?>
    <meta name="theme-color" content="#F4EFE6">
    <?= $vite->preloadFonts('resources/css/front.css', ['Satoshi-Regular', 'cormorant-garamond-latin-400-normal']) ?>

    <?= $vite->css('resources/css/front.css') ?>

    <?= $vite->js('resources/js/front.js', $nonce) ?>

</head>
<body>
    <a class="skip-link" href="#contenu"><?= e(t('a11y.skip_to_content')) ?></a>

    <?= $view->partial('partials/header') ?>

    <main id="contenu" tabindex="-1">
        <?= $content ?>
    </main>

    <?= $view->partial('partials/footer') ?>
</body>
</html>
