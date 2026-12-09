<?php
/**
 * Pied de page : nom, réseaux sociaux (affichés seulement si l'URL est renseignée
 * dans les réglages), liens légaux, copyright avec année dynamique.
 */
use App\Models\Setting;

$socials = array_filter([
    'facebook'  => Setting::get('social_facebook'),
    'x'         => Setting::get('social_x'),
    'instagram' => Setting::get('social_instagram'),
]);
?>
<footer class="site-footer">
    <div class="site-footer__inner">
        <div class="site-footer__brand">
            <p class="site-footer__name"><?= e(t('brand.name')) ?></p>
            <p class="site-footer__tagline"><?= e(t('brand.footer_tagline')) ?></p>
        </div>

<?php if ($socials !== []): ?>
        <ul class="site-footer__social" aria-label="<?= e(t('footer.social')) ?>">
<?php foreach ($socials as $network => $url): ?>
            <li>
                <a href="<?= e($url) ?>" target="_blank" rel="noopener">
                    <?= $view->partial('partials/social-icon', ['network' => $network]) ?>
                    <span><?= e(t('social.' . $network)) ?></span>
                    <span class="visually-hidden"><?= e(t('a11y.external_link')) ?></span>
                </a>
            </li>
<?php endforeach; ?>
        </ul>
<?php endif; ?>

        <nav class="site-footer__legal" aria-label="<?= e(t('footer.legal_nav')) ?>">
            <a href="<?= e(route('legal')) ?>"><?= e(t('footer.legal')) ?></a>
            <a href="<?= e(route('privacy')) ?>"><?= e(t('footer.privacy')) ?></a>
        </nav>

        <p class="site-footer__copyright"><?= e(t('footer.copyright', ['year' => date('Y'), 'name' => t('brand.name')])) ?></p>
    </div>
</footer>
