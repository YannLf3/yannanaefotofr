// Petits compléments aux formulaires du BO.

// Confirmation avant une suppression définitive (<form data-confirm="…">).
export function initConfirm() {
  document.addEventListener('submit', (event) => {
    const message = event.target.dataset?.confirm;
    if (message && !window.confirm(message)) event.preventDefault();
  });
}

// Adresse de page (slug) remplie automatiquement depuis le titre,
// tant que la personne ne l'a pas modifiée elle-même.
export function initSlugs() {
  document.querySelectorAll('[data-slug-from]').forEach((slug) => {
    const source = document.getElementById(slug.dataset.slugFrom);
    if (!source) return;
    let touched = slug.value !== '';
    slug.addEventListener('input', () => { touched = slug.value !== ''; });
    source.addEventListener('input', () => {
      if (!touched) slug.value = slugify(source.value);
    });
  });
}

export function slugify(text) {
  return text
    .normalize('NFD').replace(/[̀-ͯ]/g, '')   // retire les accents
    .replace(/œ/gi, 'oe').replace(/æ/gi, 'ae')
    .toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '')
    .slice(0, 100);
}

// Compteur de caractères sous les champs limités (« 42 / 160 »).
export function initCounters() {
  document.querySelectorAll('[data-count][maxlength]').forEach((field) => {
    const counter = document.createElement('span');
    counter.className = 'field__count';
    counter.setAttribute('aria-hidden', 'true'); // la limite est déjà imposée par maxlength
    field.closest('.field')?.querySelector('label')?.append(counter);
    const update = () => { counter.textContent = `${field.value.length} / ${field.maxLength}`; };
    field.addEventListener('input', update);
    update();
  });
}

// Après un enregistrement refusé, le focus va sur le récapitulatif des erreurs.
export function focusErrorSummary() {
  document.querySelector('[data-error-summary]')?.focus();
}

// Choix multiple limité (galerie d'article) : à la limite, les autres cases se bloquent.
export function initMaxChoices() {
  document.querySelectorAll('fieldset[data-max]').forEach((set) => {
    const max = Number(set.dataset.max);
    const boxes = [...set.querySelectorAll('input[type="checkbox"]')];
    const status = set.querySelector('[data-max-status]');
    const update = () => {
      const count = boxes.filter((box) => box.checked).length;
      boxes.forEach((box) => { box.disabled = !box.checked && count >= max; });
      if (status) status.textContent = `${count} / ${max} photos choisies`;
    };
    set.addEventListener('change', update);
    update();
  });
}
