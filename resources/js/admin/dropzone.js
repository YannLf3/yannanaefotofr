// Import de photos par glisser-déposer.
//
// Chaque fichier part dans SA PROPRE requête, l'un après l'autre :
// - on ne dépasse jamais la taille maximale d'un envoi (post_max_size) du serveur ;
// - un fichier refusé n'empêche pas les autres ;
// - chaque ligne affiche sa progression puis « importée » ou la raison du refus.
// Sans JS, le formulaire classique (bouton « Envoyer ») fonctionne toujours.
import { csrfToken } from './csrf.js';

export function initDropzone(form) {
  const input = form.querySelector('[data-dropzone-input]');
  const category = form.querySelector('[data-dropzone-category]');
  const list = form.querySelector('[data-upload-list]');
  if (!input || !list) return;

  form.classList.add('is-enhanced');
  let imported = 0;

  ['dragenter', 'dragover'].forEach((type) => form.addEventListener(type, (event) => {
    event.preventDefault();
    form.classList.add('is-over');
  }));
  ['dragleave', 'drop'].forEach((type) => form.addEventListener(type, (event) => {
    event.preventDefault();
    if (type === 'drop' || !form.contains(event.relatedTarget)) form.classList.remove('is-over');
  }));

  form.addEventListener('drop', (event) => upload([...event.dataTransfer.files]));
  input.addEventListener('change', () => upload([...input.files]));
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    upload([...input.files]);
  });

  async function upload(files) {
    const images = files.filter((file) => file.type.startsWith('image/') || file.name === '');
    for (const file of images) {
      const row = document.createElement('li');
      const progress = document.createElement('progress');
      progress.max = 100;
      progress.value = 0;
      row.append(file.name, progress);
      list.append(row);
      try {
        const result = await send(file, progress);
        row.textContent = result.ok ? `${file.name} — importée` : `${file.name} — refusée : ${result.error}`;
        row.classList.toggle('is-error', !result.ok);
        if (result.ok) imported += 1;
      } catch (error) {
        row.textContent = `${file.name} — échec : ${error.message}`;
        row.classList.add('is-error');
      }
    }
    input.value = '';
    if (imported > 0) {
      const done = document.createElement('li');
      const link = document.createElement('a');
      link.href = `/admin/photos?categorie=${category?.value || 'sans'}`;
      link.textContent = `${imported} photo(s) importée(s) — afficher et écrire leurs descriptions`;
      done.append(link);
      list.append(done);
    }
  }

  // XMLHttpRequest plutôt que fetch : lui seul donne la progression de l'envoi.
  function send(file, progress) {
    return new Promise((resolve, reject) => {
      const data = new FormData();
      data.append('photos[]', file);
      data.append('category_id', category?.value ?? '');
      const xhr = new XMLHttpRequest();
      xhr.open('POST', form.action);
      xhr.setRequestHeader('Accept', 'application/json');
      xhr.setRequestHeader('X-CSRF-Token', csrfToken());
      xhr.upload.addEventListener('progress', (event) => {
        if (event.lengthComputable) progress.value = Math.round((event.loaded / event.total) * 100);
      });
      xhr.addEventListener('load', () => {
        try {
          const body = JSON.parse(xhr.responseText);
          if (xhr.status >= 400) reject(new Error(body.error ?? `erreur ${xhr.status}`));
          else resolve(body.results?.[0] ?? { ok: false, error: 'réponse inattendue' });
        } catch {
          reject(new Error(xhr.status === 413 ? 'fichier trop lourd pour le serveur' : `erreur ${xhr.status}`));
        }
      });
      xhr.addEventListener('error', () => reject(new Error('connexion interrompue')));
      xhr.send(data);
    });
  }
}
