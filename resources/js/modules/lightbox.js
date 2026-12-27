// Visionneuse de la galerie (amélioration progressive).
//
// Sans ce script, chaque vignette est un simple lien vers la grande image.
// Avec lui, un clic ouvre le <dialog> de partials/lightbox.php :
//  - flèches gauche/droite et boutons pour naviguer (boucle au bout de la série) ;
//  - Échap ferme (natif), le focus revient sur la vignette ouverte ;
//  - les données (srcset, légende, alt) sont relues sur la vignette : une seule source de vérité.
export function initLightbox(gallery, dialog) {
  if (!gallery || !dialog || typeof dialog.showModal !== 'function') return;

  const links = [...gallery.querySelectorAll('.photo-grid__link')];
  const img = dialog.querySelector('[data-lightbox-img]');
  const avif = dialog.querySelector('[data-lightbox-avif]');
  const caption = dialog.querySelector('[data-lightbox-caption]');
  const meta = dialog.querySelector('[data-lightbox-meta]');
  const position = dialog.querySelector('[data-lightbox-position]');
  const page = dialog.querySelector('[data-lightbox-page]');
  const template = dialog.dataset.positionTemplate || ':n / :total';
  let index = 0;
  let opener = null;

  function show(i) {
    index = (i + links.length) % links.length;
    const link = links[index];
    const thumb = link.querySelector('img');

    // AVIF si la photo en a un, sinon la <source> est vidée et le navigateur prend l'<img> WebP
    avif.srcset = link.dataset.srcsetAvif || '';
    img.srcset = link.dataset.srcset || '';
    img.src = link.dataset.full;
    if (page) {
      page.hidden = !link.hasAttribute('data-page');
      if (!page.hidden) page.href = link.href;
    }
    img.width = Number(link.dataset.width) || 0;
    img.height = Number(link.dataset.height) || 0;
    img.alt = thumb ? thumb.alt : '';

    caption.textContent = link.dataset.caption || '';
    // Lieu · date : ligne masquée quand la photo n'a ni l'un ni l'autre
    if (meta) {
      meta.textContent = link.dataset.meta || '';
      meta.hidden = !link.dataset.meta;
    }
    position.textContent = template.replace(':n', String(index + 1)).replace(':total', String(links.length));
  }

  links.forEach((link, i) => {
    link.addEventListener('click', (event) => {
      // Ctrl/Cmd-clic, clic milieu : on laisse le navigateur ouvrir l'image dans un onglet
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) return;
      event.preventDefault();
      opener = link;
      show(i);
      dialog.showModal();
    });
  });

  dialog.querySelector('[data-lightbox-prev]').addEventListener('click', () => show(index - 1));
  dialog.querySelector('[data-lightbox-next]').addEventListener('click', () => show(index + 1));

  dialog.addEventListener('keydown', (event) => {
    if (event.key === 'ArrowLeft') show(index - 1);
    if (event.key === 'ArrowRight') show(index + 1);
  });

  // Clic sur le fond (hors de l'image et des boutons) : fermeture
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) closeAnimated(dialog);
  });

  // Échap et bouton « Fermer » passent aussi par la fermeture animée.
  // (Sans script, le <form method="dialog"> ferme quand même la fenêtre.)
  dialog.addEventListener('cancel', (event) => {
    event.preventDefault();
    closeAnimated(dialog);
  });
  dialog.querySelector('form[method="dialog"]')?.addEventListener('submit', (event) => {
    event.preventDefault();
    closeAnimated(dialog);
  });

  dialog.addEventListener('close', () => {
    // Si la navigation a changé de photo, le focus revient sur la vignette affichée en dernier
    (links[index] || opener)?.focus();
  });
}

// Fermeture animée. Chrome et Edge savent garder un <dialog> affiché pendant sa
// transition de sortie (propriétés CSS overlay + display) : on ferme directement.
// Ailleurs (Safari, Firefox), on pose data-closing, on attend la fin de l'animation
// CSS, puis on ferme (2 s au maximum, au cas où l'animation ne finirait jamais).
async function closeAnimated(dialog) {
  if (!supportsTopLayerExit()) {
    dialog.setAttribute('data-closing', '');
    const animations = dialog.getAnimations({ subtree: true });
    if (animations.length > 0) {
      await Promise.race([
        Promise.allSettled(animations.map((a) => a.finished)),
        new Promise((resolve) => setTimeout(resolve, 2000)),
      ]);
    }
    dialog.removeAttribute('data-closing');
  }
  dialog.close();
}

let displayTransition;
function supportsTopLayerExit() {
  if (displayTransition === undefined) {
    // Firefox accepte la syntaxe allow-discrete sans animer display : on teste le comportement réel.
    const probe = document.createElement('div');
    probe.style.cssText = 'transition: display 1s allow-discrete !important; display: block;';
    document.body.append(probe);
    getComputedStyle(probe).display;
    probe.style.display = 'none';
    displayTransition = getComputedStyle(probe).display === 'block';
    probe.remove();
  }
  return Boolean(window.CSS?.supports?.('overlay', 'auto')) && displayTransition;
}
