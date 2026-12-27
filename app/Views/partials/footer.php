<?php
/**
 * Pied de page : nom et petit texte, navigation, lien de soutien, réseaux sociaux,
 * liens légaux, copyright avec année dynamique, ligne de crédits.
 *
 * Textes modifiables dans le BO (Textes des pages → Éléments communs → Pied de page) ;
 * un champ laissé vide n'affiche rien. Le lien de soutien et les réseaux sociaux
 * n'apparaissent que si leur adresse est renseignée dans les Réglages.
 */
use App\Models\Section;
use App\Models\Setting;

try {
    $footer = Section::content('global.footer', \App\Core\App::instance()->i18n->current());
} catch (\Throwable) {
    $footer = []; // pages d'erreur sans base : le pied de page reste minimal
}
$text = trim((string) ($footer['text'] ?? ''));
$credits = trim((string) ($footer['credits'] ?? ''));
$donateLabel = trim((string) ($footer['donate_label'] ?? ''));
$donationUrl = (string) Setting::get('donation_url');

$contactEmail = (string) Setting::get('contact_email');
$navItems = ['about' => 'footer.about', 'gallery' => 'nav.gallery', 'projects' => 'nav.projects', 'blog' => 'nav.blog', 'contact' => 'nav.contact'];
$navItems = array_diff_key($navItems, array_flip(\App\Models\Rubrics::empty()));
$socials = array_filter([
    'facebook'  => Setting::get('social_facebook'),
    'x'         => Setting::get('social_x'),
    'instagram' => Setting::get('social_instagram'),
]);
?>
<footer class="site-footer">
    <div class="site-footer__inner">
        <div class="site-footer__brand">
            <p class="site-footer__name"><span class="visually-hidden"><?= e(brand('name')) ?></span><?= $view->partial('partials/logo', ['class' => 'logo--footer']) ?></p>
            <p class="site-footer__tagline"><?= e(brand('footer_tagline')) ?></p>
<?php if ($text !== ''): ?>
            <p class="site-footer__text"><?= e($text) ?></p>
<?php endif; ?>
        </div>

        <nav class="site-footer__nav" aria-label="<?= e(t('footer.nav')) ?>">
            <ul role="list">
<?php foreach ($navItems as $name => $label): ?>
                <li><a href="<?= e(route($name)) ?>"><?= e(t($label)) ?></a></li>
<?php endforeach; ?>
<?php if ($donationUrl !== '' && $donateLabel !== ''): ?>
                <li>
                    <a class="site-footer__donate" href="<?= e($donationUrl) ?>" target="_blank" rel="noopener" data-donate-link>
                        <?= e($donateLabel) ?><?= $view->partial('partials/icon', ['name' => 'external']) ?>
                        <span class="visually-hidden"><?= e(t('a11y.external_link')) ?></span>
                    </a>
                </li>
<?php endif; ?>
            </ul>
        </nav>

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

        <div class="site-footer__bottom">
            <nav class="site-footer__legal" aria-label="<?= e(t('footer.legal_nav')) ?>">
                <a href="<?= e(route('legal')) ?>"><?= e(t('footer.legal')) ?></a>
                <a href="<?= e(route('privacy')) ?>"><?= e(t('footer.privacy')) ?></a>
            </nav>
<?php if ($contactEmail !== ''): ?>
            <p class="site-footer__contact"><a href="mailto:<?= e($contactEmail) ?>"><?= e($contactEmail) ?></a></p>
<?php endif; ?>
            <p class="site-footer__copyright"><?= e(t('footer.copyright', ['year' => date('Y'), 'name' => brand('name')])) ?></p>
<?php if ($credits !== ''): ?>
            <p class="site-footer__credits"><?= e($credits) ?></p>
<?php endif; ?>
        </div>
    </div>
</footer>
