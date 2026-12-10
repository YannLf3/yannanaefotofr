// Curseur personnalisé : un anneau qui suit la souris avec un léger retard et grossit
// au-dessus de ce qui se clique. Le curseur du système reste affiché (on ne le masque
// pas : certaines personnes en ont besoin, grossi ou contrasté par leur système).
// Absent sur écran tactile (hover: none) et si les animations sont réduites.
import gsap from 'gsap';

const INTERACTIVE = 'a, button, [role="button"], input, textarea, select, label';

export function initCursor() {
  if (!matchMedia('(hover: hover) and (pointer: fine)').matches) return;

  const ring = document.createElement('div');
  ring.className = 'cursor';
  ring.setAttribute('aria-hidden', 'true');
  document.body.append(ring);

  // quickTo : une seule animation réutilisée, relancée à chaque mouvement (pas de fuite).
  const moveX = gsap.quickTo(ring, 'x', { duration: 0.35, ease: 'power3.out' });
  const moveY = gsap.quickTo(ring, 'y', { duration: 0.35, ease: 'power3.out' });

  window.addEventListener('pointermove', (event) => {
    if (event.pointerType !== 'mouse') return;
    ring.classList.add('is-visible');
    moveX(event.clientX);
    moveY(event.clientY);
    ring.classList.toggle('is-active', Boolean(event.target.closest?.(INTERACTIVE)));
  }, { passive: true });

  document.documentElement.addEventListener('pointerleave', () => ring.classList.remove('is-visible'));
  window.addEventListener('pointerdown', () => ring.classList.add('is-pressed'));
  window.addEventListener('pointerup', () => ring.classList.remove('is-pressed'));
}
