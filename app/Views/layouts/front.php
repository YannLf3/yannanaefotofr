<?php
/**
 * Layout du site public.
 *
 * Référencement, dans l'ordre du <head> :
 * - <title> et meta description propres à chaque page ;
 * - canonique : l'URL de la page dans la langue affichée, ou en français si la page
 *   n'est pas traduite (texte de repli : on ne présente pas un doublon aux moteurs) ;
 * - hreflang : une balise par langue réellement traduite + x-default (français) ;
 * - Open Graph / Twitter : aperçu lors d'un partage (titre, texte, photo) ;
 * - JSON-LD : description structurée de la page (site, article, galerie…), fournie
 *   par le contrôleur. JSON_HEX_TAG empêche un texte de fermer la balise </script>.
 *
 * @var \App\Core\I18n             $i18n
 * @var \App\Core\Vite             $vite
 * @var string                     $nonce
 * @var string                     $lang
 * @var array<string,string>       $alternates  URL de la page dans chaque langue (menu des langues)
 * @var array<string,string>|null  $hreflangs   langues traduites (sinon : toutes les alternates)
 * @var string                     $content
 * @var string|null                $title
 * @var string|null                $metaTitle   titre complet pour les moteurs (sinon : titre — nom du site)
 * @var string|null                $description
 * @var array<string,mixed>|null   $ogImage     ligne photos
 * @var string|null                $ogType
 * @var list<array<string,mixed>>|null $jsonLd
 * @var bool|null                  $noindex
 */
use App\Core\Picture;

$baseUrl = rtrim((string) config('app.url'), '/');
$siteName = brand('name');
$pageTitle = !empty($metaTitle) ? $metaTitle : (!empty($title) ? $title . ' — ' . $siteName : $siteName . ' — ' . brand('tagline'));
$hreflangs ??= $alternates;
$default = $i18n->default();
$canonical = $hreflangs[$lang] ?? $alternates[$default] ?? null;
$langs = (array) config('langs');
$jsonFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP;
?>
<!doctype html>
<html lang="<?= e($lang) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
<?= $view->partial('partials/head-icons') ?>
<?php if (!empty($description)): ?>
    <meta name="description" content="<?= e($description) ?>">
<?php endif; ?>
<?php if (!empty($noindex)): ?>
    <meta name="robots" content="noindex">
<?php elseif ($canonical !== null): ?>
    <link rel="canonical" href="<?= e($baseUrl . $canonical) ?>">
<?php foreach ($hreflangs as $code => $path): ?>
    <link rel="alternate" hreflang="<?= e($code) ?>" href="<?= e($baseUrl . $path) ?>">
<?php endforeach; ?>
<?php if (isset($hreflangs[$default])): ?>
    <link rel="alternate" hreflang="x-default" href="<?= e($baseUrl . $hreflangs[$default]) ?>">
<?php endif; ?>

    <meta property="og:site_name" content="<?= e($siteName) ?>">
    <meta property="og:type" content="<?= e($ogType ?? 'website') ?>">
    <meta property="og:title" content="<?= e($title ?? $metaTitle ?? $siteName) ?>">
    <meta property="og:url" content="<?= e($baseUrl . $canonical) ?>">
    <meta property="og:locale" content="<?= e($langs[$lang]['og'] ?? $lang) ?>">
<?php foreach (array_keys($hreflangs) as $code): if ($code !== $lang): ?>
    <meta property="og:locale:alternate" content="<?= e($langs[$code]['og'] ?? $code) ?>">
<?php endif; endforeach; ?>
<?php if (!empty($description)): ?>
    <meta property="og:description" content="<?= e($description) ?>">
<?php endif; ?>
<?php if (!empty($ogImage)): ?>
    <meta property="og:image" content="<?= e(Picture::absoluteUrl($ogImage)) ?>">
    <meta property="og:image:alt" content="<?= e((string) ($ogImage['alt'] ?? '')) ?>">
    <meta name="twitter:card" content="summary_large_image">
<?php else: ?>
    <meta name="twitter:card" content="summary">
<?php endif; ?>
<?php endif; ?>
    <meta name="theme-color" content="#F4EFE6">
    <?= $vite->preloadFonts('resources/css/front.css', ['Satoshi-Regular', 'cormorant-garamond-latin-400-normal']) ?>

    <?= $vite->css('resources/css/front.css') ?>

<?php if (($photoCss = Picture::styles()) !== ''): ?>
    <style nonce="<?= e($nonce) ?>"><?= $photoCss /* règles générées et validées (#rrggbb) par Picture */ ?></style>
<?php endif; ?>
    <script nonce="<?= e($nonce) ?>">
        // Animations acceptées ? → classe .motion (les éléments à révéler attendent, transparents).
        // Filet de sécurité : si motion.js n'a pas démarré après 3 s, tout s'affiche.
        // Placé APRÈS la feuille de style : modifier <html> avant son chargement fait recalculer
        // les styles sans la règle @view-transition, et Chrome annule la transition de page.
        if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
            var root = document.documentElement;
            root.classList.add('motion');
            setTimeout(function () { if (!root.classList.contains('motion-ready')) root.classList.remove('motion'); }, 3000);
        }
    </script>
    <?php /* Transition de page : attendre que le contenu principal soit lu avant d'animer */ ?>
    <link rel="expect" href="#contenu" blocking="render">
    <?= $vite->js('resources/js/front.js', $nonce) ?>

<?php foreach ($jsonLd ?? [] as $data): ?>
    <script type="application/ld+json" nonce="<?= e($nonce) ?>"><?= json_encode($data, $jsonFlags) ?></script>
<?php endforeach; ?>
</head>
<body>
    <a class="skip-link" href="#contenu"><?= e(t('a11y.skip_to_content')) ?></a>
<?php if (!empty($preview)): ?>
    <?php // Aperçu depuis le BO (texte en français : seuls Yann et Anaé le voient) ?>
    <p class="preview-bar" lang="fr">
        Aperçu depuis l’administration : tant qu’elle est en brouillon, cette page n’est visible que par vous.
        <a href="<?= e($preview['edit']) ?>">Retour à la fiche</a>
    </p>
<?php endif; ?>

    <?= $view->partial('partials/header') ?>

    <main id="contenu" tabindex="-1">
        <?= $content ?>
    </main>

    <?= $view->partial('partials/footer') ?>
</body>
</html>
