// Point d'entrée JS du site public. Tout est en amélioration progressive :
// sans JavaScript, la navigation et le menu des langues fonctionnent déjà (popover natif).
import { loadPopoverPolyfill } from './modules/popover-polyfill.js';
import { initSiteNav } from './modules/site-nav.js';
import { initLangMenu } from './modules/lang-menu.js';

await loadPopoverPolyfill();
initSiteNav(document.querySelector('[data-site-header]'));
initLangMenu(document.querySelector('.lang-menu'));
