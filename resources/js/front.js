// Point d'entrée JS du site public. Tout est en amélioration progressive :
// sans JavaScript, la navigation et le menu des langues fonctionnent déjà (popover natif).
import { loadPopoverPolyfill } from './modules/popover-polyfill.js';
import { initSiteNav } from './modules/site-nav.js';
import { initLangMenu } from './modules/lang-menu.js';
import { initDonateBeacon } from './modules/donate-beacon.js';
import { initLightbox } from './modules/lightbox.js';
import { initPhotoGrids } from './modules/photo-grid.js';

await loadPopoverPolyfill();
initSiteNav(document.querySelector('[data-site-header]'));
initLangMenu(document.querySelector('.lang-menu'));
initDonateBeacon(document.querySelectorAll('[data-donate-link]'));
initLightbox(document.querySelector('[data-lightbox-gallery]'), document.querySelector('[data-lightbox]'));
initPhotoGrids(document.querySelectorAll('.photo-grid'));

// Couche de mouvement : téléchargée seulement si le visiteur accepte les animations
// (classe .motion posée dans le <head>). Les autres ne chargent ni GSAP ni Lenis.
if (document.documentElement.classList.contains('motion')) {
  const [{ initMotion }, { initLetterRoll }, { initCursor }] = await Promise.all([
    import('./modules/motion.js'),
    import('./modules/letter-roll.js'),
    import('./modules/cursor.js'),
  ]);
  initLetterRoll(); // avant les apparitions : les liens découpés ont leur taille finale
  const lenis = initMotion();
  initCursor();

  // three.js n'est téléchargé que sur les pages qui ont une scène (accueil, catégories)
  // et seulement si le navigateur sait faire du WebGL 2.
  const hero = document.querySelector('.hero:has([data-hero-scene])');
  const galleryGrid = document.querySelector('[data-gallery-webgl]');
  if ((hero || galleryGrid) && supportsWebGL2()) {
    if (hero) {
      const { initHero3D } = await import('./modules/hero-3d.js');
      initHero3D(hero).catch((error) => {
        // Échec (réseau, décodeur) : on retire le canvas, l'image fixe reste affichée
        hero.querySelector('.hero__canvas')?.remove();
        console.warn('Scène 3D indisponible :', error);
      });
    }
    if (galleryGrid) {
      const { initGalleryWebGL } = await import('./modules/gallery-webgl.js');
      initGalleryWebGL(galleryGrid, lenis);
    }
  }
}

function supportsWebGL2() {
  try {
    const gl = document.createElement('canvas').getContext('webgl2');
    gl?.getExtension('WEBGL_lose_context')?.loseContext(); // on libère ce contexte de test
    return Boolean(gl);
  } catch {
    return false;
  }
}

// Résumé d'erreurs / confirmation du formulaire de contact : focus au chargement,
// pour que le clavier et les lecteurs d'écran partent de là (l'attribut autofocus
// seul n'est pas appliqué par tous les navigateurs sur un élément non interactif).
document.querySelector('.notice[autofocus]')?.focus();
