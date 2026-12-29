// Point d'entrée JS du back office. Chaque module ne s'active que si la page
// contient les éléments concernés ; l'éditeur riche (lourd) n'est chargé qu'à la demande.
import { initLangTabs } from './admin/lang-tabs.js';
import { initDropzone } from './admin/dropzone.js';
import { initSortable } from './admin/sortable.js';
import { initFocalPicker } from './admin/focal.js';
import { initPlaces } from './admin/places.js';
import { initTranslate } from './admin/translate.js';
import { initTranslatePhotos } from './admin/translate-photos.js';
import { initAutosave, initAutosaveLogout } from './admin/autosave.js';
import { initConfirm, initSlugs, initCounters, initMaxChoices, focusErrorSummary } from './admin/forms.js';

focusErrorSummary();
document.querySelectorAll('[data-lang-tabs]').forEach(initLangTabs);
document.querySelectorAll('[data-dropzone]').forEach(initDropzone);
document.querySelectorAll('[data-sortable]').forEach(initSortable);
document.querySelectorAll('[data-focal-picker]').forEach(initFocalPicker);
document.querySelectorAll('[data-places]').forEach(initPlaces);
document.querySelectorAll('[data-lang-tabs]').forEach(initTranslate);
document.querySelectorAll('[data-translate-photos]').forEach(initTranslatePhotos);
initConfirm();
initSlugs();
initCounters();
initMaxChoices();

if (document.querySelector('[data-editor]')) {
  const { initEditors } = await import('./admin/editor.js');
  initEditors();
}

// Après les éditeurs : leur contenu fait partie du brouillon
document.querySelectorAll('form[data-autosave]').forEach(initAutosave);
initAutosaveLogout();
