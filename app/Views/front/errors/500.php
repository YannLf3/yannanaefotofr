<?php
/**
 * Erreur 500. $debug n'est rempli qu'avec APP_DEBUG=true (jamais en production).
 *
 * @var string|null $debug
 */
?>
<div class="container">
    <p class="error-page__code" aria-hidden="true">500</p>
    <h1 class="error-page__title"><?= e(t('errors.500_title')) ?></h1>
    <p class="error-page__text"><?= e(t('errors.500_text')) ?></p>
<?php if (!empty($debug)): ?>
    <pre class="error-page__debug"><?= e($debug) ?></pre>
<?php endif; ?>
    <a data-reveal="up" class="link-cta" href="<?= e(route('home')) ?>"><?= e(t('errors.back_home')) ?></a>
</div>
