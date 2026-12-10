<?php
/** Page 404 localisée (layout complet : la navigation aide à repartir). */
?>
<section class="error-page">
    <div class="container">
        <p class="error-page__code" aria-hidden="true">404</p>
        <h1 class="error-page__title"><?= e(t('errors.404_title')) ?></h1>
        <p class="error-page__text"><?= e(t('errors.404_text')) ?></p>
        <a data-reveal="up" class="link-cta" href="<?= e(route('home')) ?>"><?= e(t('errors.back_home')) ?></a>
    </div>
</section>
