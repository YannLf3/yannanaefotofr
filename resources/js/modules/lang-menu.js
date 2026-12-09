// Menu des langues : compléments au popover natif.
//
// Le navigateur gère déjà ouverture, fermeture, Échap et clic extérieur.
// On ajoute seulement :
//  - aria-expanded sur le bouton (le polyfill ne le fait pas ; inoffensif en natif) ;
//  - le retour du focus sur le bouton quand on ferme avec « X » : le bouton « X » est
//    à l'intérieur du panneau qui disparaît, le focus serait sinon perdu (retour en haut
//    de page pour un utilisateur clavier).
export function initLangMenu(root) {
  if (!root) return;
  const toggle = root.querySelector('[data-lang-toggle]');
  const panel = root.querySelector('[data-lang-panel]');
  if (!toggle || !panel) return;

  toggle.setAttribute('aria-expanded', 'false');

  panel.addEventListener('toggle', (event) => {
    const open = event.newState === 'open';
    toggle.setAttribute('aria-expanded', String(open));

    if (!open) {
      const active = document.activeElement;
      if (!active || active === document.body || panel.contains(active)) {
        toggle.focus();
      }
    }
  });
}
