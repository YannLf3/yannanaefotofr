<?php
/**
 * Visionneuse de photos : un <dialog> natif, rempli par lightbox.js.
 *
 * showModal() donne gratuitement : piège du focus dans la fenêtre, fermeture par
 * Échap, fond inerte pour les lecteurs d'écran. Le bouton « Fermer » est dans un
 * <form method="dialog"> : il ferme la fenêtre même si le script plante en route.
 * La position « Photo 3 sur 12 » est annoncée (aria-live) à chaque changement.
 * Sous la légende : lieu et date de prise de vue (saisis dans le BO, fiche de la photo).
 */
?>
<dialog class="lightbox" aria-label="<?= e(t('lightbox.label')) ?>" data-lightbox
        data-position-template="<?= e(t('lightbox.position')) ?>">
    <figure class="lightbox__figure">
        <picture class="lightbox__picture">
            <source type="image/avif" sizes="100vw" data-lightbox-avif>
            <img class="lightbox__img" alt="" sizes="100vw" data-lightbox-img>
        </picture>
        <figcaption class="lightbox__caption">
            <span class="lightbox__text">
                <span data-lightbox-caption></span>
                <span class="lightbox__meta" data-lightbox-meta></span>
                <a class="lightbox__page" data-lightbox-page hidden><?= e(t('lightbox.page')) ?></a>
            </span>
            <span class="lightbox__position" aria-live="polite" data-lightbox-position></span>
        </figcaption>
    </figure>
    <button class="lightbox__button lightbox__button--prev" type="button" aria-label="<?= e(t('lightbox.prev')) ?>" data-lightbox-prev>
        <?= $view->partial('partials/icon', ['name' => 'prev']) ?>
    </button>
    <button class="lightbox__button lightbox__button--next" type="button" aria-label="<?= e(t('lightbox.next')) ?>" data-lightbox-next>
        <?= $view->partial('partials/icon', ['name' => 'next']) ?>
    </button>
    <form method="dialog" class="lightbox__close-form">
        <button class="lightbox__button lightbox__button--close" aria-label="<?= e(t('lightbox.close')) ?>">
            <?= $view->partial('partials/icon', ['name' => 'close']) ?>
        </button>
    </form>
</dialog>
