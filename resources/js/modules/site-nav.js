// Navigation principale : en ligne quand elle tient, repliée derrière « Menu » sinon.
//
// Pas de point de rupture codé en dur : on MESURE. Ainsi, une traduction plus longue
// (« About us » vs « Nous ») ou un texte agrandi par l'utilisateur replie le menu au
// bon moment. Principe (guide modern-web-guidance « navbar ») :
//   1. on affiche la liste en ligne (.is-wide) le temps de mesurer ;
//   2. si la ligne déborde (scrollWidth > clientWidth), on revient au menu replié ;
//   3. en mode « en ligne », on RETIRE l'attribut popover (sinon la liste resterait cachée).
export function initSiteNav(header) {
  if (!header) return;
  const inner = header.querySelector('[data-site-header-inner]');
  const menu = header.querySelector('[data-site-menu]');
  if (!inner || !menu) return;

  let lastWidth = 0;

  const update = () => {
    const width = inner.clientWidth;
    const isWide = header.classList.contains('is-wide');
    // Replié : on ne remesure que si l'en-tête s'est élargi (évite d'osciller).
    if (!isWide && width <= lastWidth) return;
    lastWidth = width;

    const wasOpen = menu.matches(':popover-open');
    header.classList.add('is-measuring', 'is-wide');
    menu.removeAttribute('popover');
    const fits = inner.scrollWidth <= inner.clientWidth;

    if (!fits) {
      header.classList.remove('is-wide');
      menu.setAttribute('popover', 'auto');
      if (wasOpen) menu.showPopover();
    }
    requestAnimationFrame(() => header.classList.remove('is-measuring'));
  };

  const observer = new ResizeObserver(update);
  observer.observe(header);
  observer.observe(menu);
  update();
}
