<?php
/** Service indisponible (souvent : base de données injoignable). */
?>
<div class="container">
    <p class="error-page__code" aria-hidden="true">503</p>
    <h1 class="error-page__title"><?= e(t('errors.503_title')) ?></h1>
    <p class="error-page__text"><?= e(t('errors.503_text')) ?></p>
</div>
