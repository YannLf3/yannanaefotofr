// Effet signature n° 1 du design system : « roll » des lettres au survol (navigation,
// liens d'action). Chaque lettre est doublée dans une fenêtre de 1 em de haut ; au
// survol les deux copies montent de 100 %, avec 20 ms d'écart par lettre. Le CSS fait
// l'animation (components/motion.css) ; ce script ne fait que préparer le balisage.
//
// Accessibilité : le texte affiché devient décoratif (aria-hidden) et le lien reçoit
// le même texte en aria-label : un lecteur d'écran lit « Galerie », pas « G a l… ».
// Uniquement avec une souris (hover: hover) : sur écran tactile, il n'y a pas de survol.
const TARGETS = '.site-nav__link, .link-cta > span';

export function initLetterRoll() {
  if (!matchMedia('(hover: hover) and (pointer: fine)').matches) return;

  document.querySelectorAll(TARGETS).forEach((el) => {
    const text = el.textContent.trim();
    if (!text || el.querySelector('.roll')) return;
    const link = el.closest('a');
    if (link && !link.hasAttribute('aria-label')) {
      link.setAttribute('aria-label', link.textContent.replace(/\s+/g, ' ').trim());
    }

    const roll = document.createElement('span');
    roll.className = 'roll';
    roll.setAttribute('aria-hidden', 'true');
    [...text].forEach((char, i) => {
      const letter = document.createElement('span');
      letter.className = 'roll__char';
      // Retard propre à chaque lettre, lu par le CSS. setProperty passe par le CSSOM,
      // autorisé par la CSP (contrairement à un attribut style="" écrit dans le HTML).
      letter.style.setProperty('--i', String(i));
      const glyph = char === ' ' ? ' ' : char;
      letter.append(span(glyph), span(glyph));
      roll.append(letter);
    });
    el.replaceChildren(roll);
  });
}

function span(text) {
  const s = document.createElement('span');
  s.textContent = text;
  return s;
}
