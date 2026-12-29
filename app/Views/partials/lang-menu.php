<?php
/**
 * Menu des langues (forme de la maquette menu-lang.png : liste déroulante + bouton « X »).
 *
 * Accessibilité, sans JavaScript :
 * - popovertarget : le navigateur ouvre/ferme la liste, gère Échap et le clic à l'extérieur,
 *   et expose l'état ouvert/fermé (aria-expanded) aux lecteurs d'écran ;
 * - le panneau suit IMMÉDIATEMENT le bouton dans le DOM (ordre de tabulation logique) ;
 * - la langue courante porte aria-current="true".
 * lang-menu.js ajoute : retour du focus sur le bouton après « X », aria-expanded pour le polyfill.
 *
 * @var \App\Core\I18n        $i18n
 * @var string                $lang
 * @var array<string, string> $alternates
 */
$current = $i18n->info($lang)['native'] ?? $lang;
?>
<div class="lang-menu">
    <button class="lang-menu__toggle" type="button" popovertarget="lang-menu-panel" aria-controls="lang-menu-panel"
            aria-label="<?= e(t('lang_menu.button', ['code' => strtoupper($lang), 'lang' => $current])) ?>" data-lang-toggle>
        <span aria-hidden="true"><?= e(strtoupper($lang)) ?></span>
        <svg class="lang-menu__chevron" aria-hidden="true" focusable="false" width="10" height="6" viewBox="0 0 10 6">
            <path d="M1 1l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.5"/>
        </svg>
    </button>
    <div id="lang-menu-panel" class="lang-menu__panel" popover="auto" data-lang-panel>
        <button class="lang-menu__close" type="button" popovertarget="lang-menu-panel" popovertargetaction="hide"
                aria-label="<?= e(t('lang_menu.close')) ?>">
            <span aria-hidden="true">X</span>
        </button>
        <ul class="lang-menu__list" aria-label="<?= e(t('lang_menu.list')) ?>">
<?php foreach ($i18n->codes() as $code): ?>
            <li>
                <a class="lang-menu__link" href="<?= e($alternates[$code] ?? route('home', [], $code)) ?>"
                   hreflang="<?= e($code) ?>" lang="<?= e($code) ?>"<?= $code === $lang ? ' aria-current="true"' : '' ?>>
                    <span aria-hidden="true"><?= e(strtoupper($code)) ?></span>
                    <span class="visually-hidden"><?= e($i18n->info($code)['native'] ?? $code) ?></span>
                </a>
            </li>
<?php endforeach; ?>
        </ul>
    </div>
</div>
