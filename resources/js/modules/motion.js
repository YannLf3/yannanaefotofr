// Couche de mouvement du site public (phase 4). Chargée SEULEMENT si le visiteur
// n'a pas demandé à réduire les animations (voir le petit script du <head> qui pose
// la classe .motion, et front.js qui importe ce fichier à la demande).
//
// Principes :
//  - Le contenu existe et se lit sans ce fichier : il ne fait que l'animer.
//  - Un élément attend son apparition à opacity 0 (jamais visibility: hidden, qui le
//    retirerait de l'ordre de tabulation) ; s'il reçoit le focus avant, il apparaît.
//  - Transform, opacity et clip-path uniquement (composés par la carte graphique).
//  - Valeurs tirées du design system : expo.out pour les entrées, 0.06 s entre deux lignes.
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { SplitText } from 'gsap/SplitText';
import Lenis from 'lenis';
import 'lenis/dist/lenis.css';

gsap.registerPlugin(ScrollTrigger, SplitText);

const EASE = 'expo.out';
const DUR = 0.9; // --dur-slow
const START = 'top 88%'; // l'élément entre quand son haut atteint 88 % de la hauteur d'écran

export function initMotion() {
  const lenis = initSmoothScroll();
  initReveals();
  initNameGridParallax();
  document.documentElement.classList.add('motion-ready');
  return lenis;
}

// ---- Défilement fluide -------------------------------------------------------
// Lenis amortit la molette (lerp 0.1 = 10 % de l'écart rattrapé à chaque image).
// Il partage l'horloge de GSAP pour que ScrollTrigger lise la même position au même instant.
function initSmoothScroll() {
  const lenis = new Lenis({ lerp: 0.1, anchors: true, autoRaf: false });
  lenis.on('scroll', ScrollTrigger.update);
  gsap.ticker.add((time) => lenis.raf(time * 1000));
  gsap.ticker.lagSmoothing(0);

  // Visionneuse ouverte (<dialog> modal) : la page derrière ne doit plus défiler.
  document.querySelectorAll('dialog').forEach((dialog) => {
    new MutationObserver(() => (dialog.open ? lenis.stop() : lenis.start()))
      .observe(dialog, { attributes: true, attributeFilter: ['open'] });
  });
  // Menu mobile ouvert (popover) : même chose.
  document.addEventListener('toggle', (event) => {
    if (event.target.matches?.('[popover]')) {
      if (event.newState === 'open') lenis.stop();
      else lenis.start();
    }
  }, true);

  return lenis;
}

// ---- Apparitions --------------------------------------------------------------
function initReveals() {
  document.querySelectorAll('[data-reveal]').forEach((el) => {
    const type = el.dataset.reveal;
    if (type === 'lines') revealLines(el);
    else if (type === 'image') revealImage(el);
    else if (type === 'grid') revealGrid(el);
    else if (type === 'bands') revealBands(el);
    else revealUp(el);
  });

  // Un élément pas encore apparu reçoit le focus (Tab) : on termine son animation.
  document.addEventListener('focusin', (event) => {
    ScrollTrigger.getAll().forEach((st) => {
      if (st.trigger?.contains(event.target)) st.animation?.progress(1);
    });
  });
}

/** Marque l'élément comme pris en charge : la porte CSS (.motion [data-reveal]) le libère. */
function ready(el) {
  el.setAttribute('data-revealed', '');
}

/**
 * Titres : chaque ligne glisse depuis le bas de son propre masque (overflow: hidden),
 * 170 % → 0, 0.06 s d'écart entre les lignes. 170 % : le masque déborde de 0,32 em sous
 * la ligne (motion.css, pour les jambages) et les accents montent au-dessus d'elle ; à
 * 140 %, leur pointe dépassait avant le départ avec l'interligne serré du hero (0,9 em). autoSplit recoupe les lignes si la
 * largeur change (redimensionnement, chargement de la police).
 */
function revealLines(el) {
  SplitText.create(el, {
    type: 'lines',
    mask: 'lines',
    linesClass: 'reveal-line',
    autoSplit: true,
    // Titres : aria-label sur le titre, lignes masquées aux lecteurs d'écran (lu d'un bloc).
    // Ailleurs (citation…), un aria-label est interdit par ARIA : les lignes restent lisibles
    // telles quelles, le découpage par lignes ne coupe aucun mot.
    aria: /^H[1-6]$/.test(el.tagName) ? 'auto' : 'none',
    onSplit(self) {
      ready(el);
      return gsap.from(self.lines, {
        yPercent: 170,
        duration: DUR,
        ease: EASE,
        stagger: 0.06,
        scrollTrigger: { trigger: el, start: START, once: true },
      });
    },
  });
}

/** Bloc de texte, lien, carte : monte de 24 px en apparaissant. */
function revealUp(el) {
  ready(el);
  gsap.fromTo(el, { opacity: 0, y: 24 }, {
    opacity: 1,
    y: 0,
    duration: DUR,
    ease: EASE,
    clearProps: 'transform',
    scrollTrigger: { trigger: el, start: START, once: true },
  });
}

/** Photo : rideau qui s'ouvre vers le haut + léger dézoom (1.15 → 1), design system §5. */
function revealImage(el) {
  ready(el);
  const img = el.querySelector('img');
  const tl = gsap.timeline({ scrollTrigger: { trigger: el, start: START, once: true } });
  tl.fromTo(el, { clipPath: 'inset(100% 0% 0% 0%)' }, { clipPath: 'inset(0% 0% 0% 0%)', duration: 1.1, ease: 'expo.inOut' });
  if (img) tl.fromTo(img, { scale: 1.15 }, { scale: 1, duration: 1.4, ease: EASE }, 0);
}

/** Grilles (photos, cartes) : les éléments apparaissent par vagues, dans l'ordre de lecture. */
function revealGrid(el) {
  ready(el);
  const items = el.querySelectorAll(':scope > li');
  gsap.set(items, { opacity: 0, y: 32 });
  ScrollTrigger.batch(items, {
    start: START,
    once: true,
    onEnter: (batch) => gsap.to(batch, {
      opacity: 1, y: 0, duration: DUR, ease: EASE, stagger: 0.08, clearProps: 'transform',
    }),
  });
  // Vignette atteinte au clavier avant d'être apparue : affichage immédiat.
  el.addEventListener('focusin', (event) => {
    const item = event.target.closest(':scope > li');
    if (item) gsap.set(item, { opacity: 1, y: 0 });
  });
}

/** Bandes N&B : elles se lèvent l'une après l'autre, de gauche à droite. */
function revealBands(el) {
  ready(el);
  const bands = el.querySelectorAll('.band__link');
  gsap.fromTo(bands, { clipPath: 'inset(100% 0% 0% 0%)' }, {
    clipPath: 'inset(0% 0% 0% 0%)',
    duration: 1.1,
    ease: 'expo.inOut',
    stagger: 0.08,
    clearProps: 'clipPath', // le contour de focus ne doit pas rester rogné
    scrollTrigger: { trigger: el, start: 'top 80%', once: true },
  });
}

// ---- Parallaxe de la grille du nom -------------------------------------------
// La photo glisse plus lentement que la page (−8 % → +8 %) ; la grille de mots reste fixe.
function initNameGridParallax() {
  const block = document.querySelector('.name-grid');
  const photo = block?.querySelector('.name-grid__photo img');
  if (!photo) return;
  gsap.fromTo(photo, { yPercent: -8, scale: 1.18 }, {
    yPercent: 8,
    scale: 1.18, // marge pour que les bords ne se découvrent jamais pendant le glissement
    ease: 'none',
    scrollTrigger: { trigger: block, start: 'top bottom', end: 'bottom top', scrub: true },
  });
}
