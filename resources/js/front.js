// Point d'entrée JS du site public. Tout est en amélioration progressive :
// sans JavaScript, la navigation et le menu des langues fonctionnent déjà (popover natif).
import { loadPopoverPolyfill } from './modules/popover-polyfill.js';
import { initSiteNav } from './modules/site-nav.js';
import { initLangMenu } from './modules/lang-menu.js';
import { initDonateBeacon } from './modules/donate-beacon.js';
import { initLightbox } from './modules/lightbox.js';

await loadPopoverPolyfill();
initSiteNav(document.querySelector('[data-site-header]'));
initLangMenu(document.querySelector('.lang-menu'));
initDonateBeacon(document.querySelectorAll('[data-donate-link]'));
initLightbox(document.querySelector('[data-lightbox-gallery]'), document.querySelector('[data-lightbox]'));

// Résumé d'erreurs / confirmation du formulaire de contact : focus au chargement,
// pour que le clavier et les lecteurs d'écran partent de là (l'attribut autofocus
// seul n'est pas appliqué par tous les navigateurs sur un élément non interactif).
document.querySelector('.notice[autofocus]')?.focus();
