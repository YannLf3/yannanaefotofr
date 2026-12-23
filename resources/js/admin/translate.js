// « Proposer la traduction » : traduit les textes français dans les champs encore vides
// des autres langues. Rien n'est enregistré : on relit, on corrige, puis « Enregistrer ».
import { postJson } from './csrf.js';

// Champs traduisibles d'un onglet : texte court, texte long, texte riche.
// Les adresses (slug, liens) ne se traduisent pas.
const FIELDS = 'textarea[name], input[type="text"][name]:not([pattern])';
const fieldName = (field) => field.name.slice(field.name.lastIndexOf('[') + 1, -1);
const isRich = (field) => field.hasAttribute('data-editor');

async function read(field) {
  if (!isRich(field)) return field.value.trim();
  if (!field.editorInstance) return field.value;
  await field.editorInstance.isReady;
  const output = await field.editorInstance.save();
  return output.blocks.length ? JSON.stringify(output) : '';
}

async function write(field, value) {
  field.value = value;
  if (isRich(field)) {
    await field.editorInstance?.render(JSON.parse(value));
  } else {
    field.dispatchEvent(new Event('input', { bubbles: true })); // compteurs, adresse automatique
  }
}

export function initTranslate(root) {
  const bar = root.querySelector('[data-translate]');
  if (!bar) return;
  const button = bar.querySelector('button');
  const status = bar.querySelector('[role="status"]');
  const [source, ...targets] = [...root.querySelectorAll('[data-panel]')];
  bar.hidden = false;

  button.addEventListener('click', async () => {
    button.disabled = true;
    status.textContent = 'Traduction en cours…';
    try {
      // Pour chaque langue, seulement les champs vides dont le français est rempli.
      const sources = [];
      const empty = [];
      for (const field of source.querySelectorAll(FIELDS)) {
        const value = await read(field);
        if (value === '') continue;
        const name = fieldName(field);
        const waiting = [];
        for (const panel of targets) {
          const other = [...panel.querySelectorAll(FIELDS)].find((el) => fieldName(el) === name);
          if (other && (await read(other)) === '') waiting.push({ lang: panel.dataset.panel, field: other });
        }
        if (waiting.length === 0) continue;
        sources.push({ name, rich: isRich(field), value });
        empty.push(...waiting);
      }
      if (sources.length === 0) {
        status.textContent = 'Rien à traduire : remplissez le français, ou videz le champ à retraduire.';
        return;
      }

      const to = [...new Set(empty.map((item) => item.lang))];
      const { translations } = await postJson('/admin/traduire', { fields: sources, to });
      for (const { lang, field } of empty) {
        const value = translations[lang]?.[fieldName(field)];
        if (value) await write(field, value);
      }
      for (const lang of to) {
        const badge = root.querySelector(`[role="tab"][data-lang="${lang}"] .tab-badge`);
        if (badge) badge.textContent = 'à relire';
      }
      status.textContent = `Traductions proposées (${to.join(', ').toUpperCase()}). Relisez-les, corrigez si besoin, puis enregistrez.`;
    } catch (error) {
      status.textContent = error.message;
    } finally {
      button.disabled = false;
    }
  });
}
