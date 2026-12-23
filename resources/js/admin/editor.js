// Éditeur de texte riche (Editor.js), chargé seulement sur les pages qui en ont besoin.
// Il écrit un JSON de blocs dans le <textarea> caché ; le serveur le revalide et le
// nettoie (App\Core\RichText) : rien de ce que produit le navigateur n'est cru sur parole.
import EditorJS from '@editorjs/editorjs';
import Header from '@editorjs/header';
import List from '@editorjs/list';
import Quote from '@editorjs/quote';
import Delimiter from '@editorjs/delimiter';

const i18n = {
  messages: {
    ui: {
      blockTunes: { toggler: { 'Click to tune': 'Options', 'or drag to move': 'ou glisser pour déplacer' } },
      inlineToolbar: { converter: { 'Convert to': 'Transformer en' } },
      toolbar: { toolbox: { Add: 'Ajouter' } },
      popover: { Filter: 'Filtrer', 'Nothing found': 'Aucun résultat' },
    },
    toolNames: {
      Text: 'Paragraphe', Heading: 'Intertitre', List: 'Liste', 'Unordered List': 'Liste à puces',
      'Ordered List': 'Liste numérotée', Quote: 'Citation', Delimiter: 'Séparateur', Bold: 'Gras',
      Italic: 'Italique', Link: 'Lien',
    },
    tools: {
      link: { 'Add a link': 'Coller un lien (https://…)' },
      quote: { 'Enter a quote': 'Citation', 'Enter a caption': 'Auteur' },
    },
    blockTunes: {
      delete: { Delete: 'Supprimer', 'Click to delete': 'Confirmer' },
      moveUp: { 'Move up': 'Monter' },
      moveDown: { 'Move down': 'Descendre' },
    },
  },
};

export function initEditors() {
  // Un formulaire peut contenir plusieurs éditeurs (un par langue) : on les regroupe
  // pour n'avoir qu'UN écouteur d'envoi par formulaire (sinon ils se gênent).
  const byForm = new Map();

  document.querySelectorAll('textarea[data-editor]').forEach((source) => {
    const holder = document.querySelector(`[data-editor-for="${source.id}"]`);
    if (!holder) return;

    let data;
    try {
      data = source.value ? JSON.parse(source.value) : undefined;
    } catch {
      data = undefined;
    }

    const editor = new EditorJS({
      holder,
      data,
      i18n,
      minHeight: 120,
      placeholder: 'Écrivez ici. Tapez « / » ou cliquez sur + pour ajouter un intertitre, une liste…',
      tools: {
        header: { class: Header, config: { levels: [2, 3], defaultLevel: 2 } },
        list: { class: List, inlineToolbar: true },
        quote: { class: Quote, inlineToolbar: true },
        delimiter: Delimiter,
      },
    });

    source.editorInstance = editor; // relu et rempli par « Proposer la traduction »

    const form = source.closest('form');
    if (!form) return;
    if (!byForm.has(form)) byForm.set(form, []);
    byForm.get(form).push({ editor, source });
  });

  // Au moment d'enregistrer : on recopie le contenu de TOUS les éditeurs dans leurs
  // textarea, puis on renvoie le formulaire une seule fois (avec le même bouton).
  byForm.forEach((editors, form) => {
    let ready = false;
    form.addEventListener('submit', async (event) => {
      if (ready) return;
      event.preventDefault();
      const submitter = event.submitter;
      await Promise.all(editors.map(async ({ editor, source }) => {
        await editor.isReady;
        const output = await editor.save();
        source.value = output.blocks.length ? JSON.stringify(output) : '';
      }));
      // Attendre la fin de l'envoi annulé : sur un vrai clic, l'éditeur peut répondre avant,
      // et le navigateur ignore alors requestSubmit() sans la moindre erreur.
      await new Promise((done) => setTimeout(done, 0));
      ready = true;
      form.requestSubmit(submitter && form.contains(submitter) ? submitter : null);
      ready = false; // si l'envoi est annulé (ex. confirmation refusée), on recommencera
    });
  });
}
