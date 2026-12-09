// Onglets de langue accessibles (motif ARIA « Tabs ») :
// - flèches gauche/droite, Début/Fin pour changer d'onglet ;
// - un seul onglet dans l'ordre de tabulation (roving tabindex) ;
// - à l'ouverture, on montre le premier onglet qui contient une erreur.
// Sans JS, les panneaux restent tous visibles l'un sous l'autre.
export function initLangTabs(root) {
  const list = root.querySelector('[data-tablist]');
  const tabs = [...root.querySelectorAll('[role="tab"]')];
  const panels = [...root.querySelectorAll('[role="tabpanel"]')];
  if (!list || tabs.length === 0) return;

  list.hidden = false;
  root.classList.add('is-enhanced');

  const select = (index, focus = false) => {
    tabs.forEach((tab, i) => {
      const selected = i === index;
      tab.setAttribute('aria-selected', String(selected));
      tab.tabIndex = selected ? 0 : -1;
      panels[i].hidden = !selected;
    });
    if (focus) tabs[index].focus();
  };

  tabs.forEach((tab, i) => {
    tab.addEventListener('click', () => select(i));
    tab.addEventListener('keydown', (event) => {
      const last = tabs.length - 1;
      const target = { ArrowRight: i === last ? 0 : i + 1, ArrowLeft: i === 0 ? last : i - 1, Home: 0, End: last }[event.key];
      if (target !== undefined) {
        event.preventDefault();
        select(target, true);
      }
    });
  });

  const withError = panels.findIndex((panel) => panel.querySelector('[aria-invalid="true"]'));
  select(withError >= 0 ? withError : 0);

  // Lien du récapitulatif d'erreurs vers un champ caché dans un autre onglet : on ouvre l'onglet.
  document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href^="#f-"]');
    const field = link && root.querySelector(link.getAttribute('href'));
    if (!field) return;
    const index = panels.findIndex((panel) => panel.contains(field));
    if (index >= 0) select(index);
  });
}
