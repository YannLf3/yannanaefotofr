// Tri par glisser-déposer (API Drag and Drop native, sans bibliothèque).
// Au lâcher, l'ordre COMPLET est envoyé au serveur (requête idempotente).
// Les boutons flèches (formulaires) restent disponibles pour le clavier et sans JS.
import { postJson } from './csrf.js';

export function initSortable(list) {
  const url = list.dataset.sortUrl;
  const scope = list.dataset.sortScope;
  const status = list.parentElement.querySelector('[data-sort-status]');
  let dragged = null;

  list.addEventListener('dragstart', (event) => {
    dragged = event.target.closest('[data-id]');
    if (!dragged) return;
    dragged.classList.add('is-dragging');
    event.dataTransfer.effectAllowed = 'move';
    event.dataTransfer.setData('text/plain', dragged.dataset.id);
  });

  list.addEventListener('dragover', (event) => {
    const target = event.target.closest('[data-id]');
    if (!dragged || !target || target === dragged) return;
    event.preventDefault();
    const box = target.getBoundingClientRect();
    // Moitié droite de la vignette survolée → on insère après, sinon avant.
    if (event.clientX > box.left + box.width / 2) target.after(dragged);
    else target.before(dragged);
  });

  list.addEventListener('dragend', async () => {
    if (!dragged) return;
    dragged.classList.remove('is-dragging');
    dragged = null;
    const ids = [...list.querySelectorAll('[data-id]')].map((item) => Number(item.dataset.id));
    if (status) status.textContent = 'Enregistrement de l’ordre…';
    try {
      await postJson(url, { ids, category: scope === 'null' || scope === undefined ? null : Number(scope) });
      if (status) status.textContent = 'Nouvel ordre enregistré.';
    } catch (error) {
      if (status) status.textContent = `L’ordre n’a pas pu être enregistré (${error.message}). Rechargez la page.`;
    }
  });
}
