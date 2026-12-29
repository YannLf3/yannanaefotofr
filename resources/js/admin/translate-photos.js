// « Traduire les photos manquantes » : le serveur traite un lot par appel,
// on rappelle tant qu'il en reste. Fermer la page interrompt sans rien perdre.
import { postJson } from './csrf.js';

export function initTranslatePhotos(bar) {
  const button = bar.querySelector('button');
  const status = bar.querySelector('[role="status"]');
  bar.hidden = false;

  button.addEventListener('click', async () => {
    button.disabled = true;
    status.textContent = 'Traduction en cours… gardez cette page ouverte.';
    try {
      let result;
      do {
        result = await postJson('/admin/photos/traduire', {});
        status.textContent = `Traduction en cours… ${result.remaining} photo(s) restante(s).`;
      } while (result.done > 0 && result.remaining > 0); // done = 0 : on n'insiste pas
      status.textContent = result.remaining === 0
        ? 'Toutes les photos sont traduites.'
        : `${result.remaining} photo(s) n’ont pas pu être traduites : ouvrez-les une par une.`;
    } catch (error) {
      status.textContent = error.message;
      button.disabled = false;
    }
  });
}
