<?php
/**
 * Page « Sauvegarde » (BackupController).
 *
 * @var array<string, string> $errors     clés « db.current » ou « zip.current »
 * @var int                   $photoBytes taille actuelle des photos
 * @var bool                  $zip        extension zip disponible
 */
use App\Core\Csrf;

$title = 'Sauvegarde';
$view->share('title', $title);
$mo = max(1, (int) round($photoBytes / 1048576));

$confirm = function (string $prefix) use ($errors): string {
    $id = 'f-' . $prefix . '-current';
    $error = $errors[$prefix . '.current'] ?? null;

    return '<div class="field' . ($error ? ' field--error' : '') . '">'
        . '<label for="' . $id . '">Votre mot de passe, pour confirmer</label>'
        . '<input type="password" id="' . $id . '" name="current" autocomplete="current-password" required'
        . ($error ? ' aria-invalid="true" aria-describedby="' . $id . '-error"' : '') . '>'
        . ($error ? '<p class="field__error" id="' . $id . '-error">' . e($error) . '</p>' : '')
        . '</div>';
};
?>
<header class="page-head">
    <div>
        <h1>Sauvegarde</h1>
        <p class="lead">Téléchargez une copie du site à garder sur votre ordinateur ou un disque externe. Une fois par mois, et avant chaque gros changement, c’est une bonne habitude.</p>
    </div>
</header>
<?= $view->partial('admin/partials/errors', ['errors' => $errors]) ?>

<div class="columns">
    <section class="panel">
        <h2>Les textes et réglages</h2>
        <p>Toute la base de données dans un fichier <strong>.sql</strong> : textes des pages, projets, articles, descriptions des photos, messages reçus, statistiques, comptes. Il se réimporte dans phpMyAdmin.</p>
        <p class="field__help">Ce fichier contient les messages des visiteurs et les mots de passe chiffrés des comptes : ne l’envoyez à personne et ne le déposez pas sur un service public.</p>
        <form method="post" action="/admin/sauvegarde/base" class="form">
            <?= Csrf::field() ?>
            <?= $confirm('db') ?>
            <div class="form-actions"><button type="submit" class="btn btn--primary">Télécharger la base (.sql)</button></div>
        </form>
    </section>

    <section class="panel">
        <h2>Les photos</h2>
<?php if ($zip): ?>
        <p>Toutes les photos dans une archive <strong>.zip</strong> d’environ <?= e((string) $mo) ?> Mo : les originaux (dossier « originaux ») et les versions affichées sur le site (dossier « site »).</p>
        <p class="field__help">La préparation peut prendre une minute quand il y a beaucoup de photos. Gardez la page ouverte jusqu’au début du téléchargement.</p>
        <form method="post" action="/admin/sauvegarde/photos" class="form">
            <?= Csrf::field() ?>
            <?= $confirm('zip') ?>
            <div class="form-actions"><button type="submit" class="btn btn--primary">Télécharger les photos (.zip)</button></div>
        </form>
<?php else: ?>
        <p>L’extension « zip » de PHP n’est pas active sur ce serveur : l’archive ne peut pas être créée. Elle s’active dans le panneau Hostinger (Avancé → Configuration PHP → Extensions).</p>
<?php endif; ?>
    </section>
</div>
