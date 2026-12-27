// Sauvegarde automatique d'un formulaire long (<form data-autosave="clé">) dans CE navigateur.
// Rien n'est envoyé au serveur : l'article en ligne ne change qu'avec « Enregistrer ».
// À la réouverture de la page, le brouillon différent est proposé : Restaurer ou Jeter.
const PREFIX = 'brouillon:';
const SENT = 'brouillon-envoye';
const EVERY = 4000;
const IGNORED = ['_csrf', 'version'];

const store = {
  get: (key) => { try { return JSON.parse(localStorage.getItem(key)); } catch { return null; } },
  set: (key, value) => { try { localStorage.setItem(key, JSON.stringify(value)); } catch { /* stockage plein ou bloqué */ } },
  remove: (key) => { try { localStorage.removeItem(key); } catch { /* idem */ } },
};

const fields = (form) => [...form.elements].filter((el) => el.name && !IGNORED.includes(el.name) && !['submit', 'button'].includes(el.type));

async function read(form) {
  const data = {};
  for (const field of fields(form)) {
    if (field.editorInstance) {
      await field.editorInstance.isReady;
      // Sans l'heure ni les identifiants de blocs : ils changent sans que le texte change.
      const blocks = (await field.editorInstance.save()).blocks.map(({ type, data: content }) => ({ type, data: content }));
      data[field.name] = blocks.length ? JSON.stringify({ blocks }) : '';
    } else if (field.type === 'checkbox' || field.type === 'radio') {
      data[field.name] ??= [];
      if (field.checked) data[field.name].push(field.value);
    } else {
      data[field.name] = field.value;
    }
  }
  return data;
}

async function restore(form, data) {
  const changed = [];
  for (const field of fields(form)) {
    const value = data[field.name];
    if (value === undefined) continue;
    if (field.type === 'checkbox' || field.type === 'radio') {
      field.checked = value.includes(field.value);
    } else {
      field.value = value;
      if (field.editorInstance) {
        if (value) await field.editorInstance.render(JSON.parse(value));
        else await field.editorInstance.clear();
      }
    }
    changed.push(field);
  }
  // Après avoir tout rempli (sinon l'adresse automatique réécrirait celle du brouillon)
  for (const field of changed) field.dispatchEvent(new Event(['checkbox', 'radio'].includes(field.type) ? 'change' : 'input', { bubbles: true }));
}

function banner(form, saved, onRestore, onDiscard) {
  const box = document.createElement('div');
  box.className = 'notice notice--error';
  box.setAttribute('role', 'status');
  const text = document.createElement('p');
  const when = new Date(saved.at).toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'short' });
  const stale = saved.version !== form.elements.version?.value ? ' Attention : une autre version a été enregistrée depuis.' : '';
  text.textContent = `Un brouillon non enregistré du ${when} a été retrouvé sur cet appareil.${stale}`;
  const button = (label, style, action) => {
    const el = document.createElement('button');
    el.type = 'button';
    el.className = `btn btn--small ${style}`;
    el.textContent = label;
    el.addEventListener('click', async () => { box.remove(); await action(); });
    return el;
  };
  box.append(text, button('Restaurer', 'btn--primary', onRestore), button('Jeter', '', onDiscard));
  form.before(box);
}

export async function initAutosave(form) {
  const key = PREFIX + form.dataset.autosave;

  // Le dernier envoi a réussi (message vert) : son brouillon n'a plus d'utilité.
  const sent = sessionStorage.getItem(SENT);
  sessionStorage.removeItem(SENT);
  if (sent && document.querySelector('.notice--success')) store.remove(sent);

  const baseline = JSON.stringify(await read(form));
  const save = async () => {
    const data = await read(form);
    if (JSON.stringify(data) === baseline) store.remove(key);
    else store.set(key, { at: Date.now(), version: form.elements.version?.value, data });
  };
  const start = () => {
    setInterval(save, EVERY);
    document.addEventListener('visibilitychange', () => { if (document.hidden) save(); });
    form.addEventListener('submit', () => sessionStorage.setItem(SENT, key));
  };

  const saved = store.get(key);
  if (saved && JSON.stringify(saved.data) !== baseline) {
    banner(form, saved, async () => { await restore(form, saved.data); start(); }, () => { store.remove(key); start(); });
  } else {
    store.remove(key);
    start();
  }
}

// À la déconnexion, aucun brouillon ne reste sur l'ordinateur.
export function initAutosaveLogout() {
  document.querySelector('form[action="/admin/deconnexion"]')?.addEventListener('submit', () => {
    Object.keys(localStorage).filter((name) => name.startsWith(PREFIX)).forEach((name) => store.remove(name));
  });
}
