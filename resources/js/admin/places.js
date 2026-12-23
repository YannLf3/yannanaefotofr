// Lieux déjà saisis sur d'autres photos : proposés pendant la frappe (liste native
// <datalist>), et les autres langues se remplissent d'elles-mêmes quand le lieu est connu.
export function initPlaces(form) {
  const places = JSON.parse(form.dataset.places || '[]'); // [{ fr, en, es }], les plus récents d'abord
  if (places.length === 0) return;

  const inputs = new Map();
  form.querySelectorAll('input[name$="[place]"]').forEach((input) => {
    inputs.set(input.name.slice(2, input.name.indexOf(']')), input); // t[fr][place] → fr
  });

  inputs.forEach((input, lang) => {
    const list = document.createElement('datalist');
    list.id = `places-${lang}`;
    for (const value of new Set(places.map((place) => place[lang]).filter(Boolean))) {
      const option = document.createElement('option');
      option.value = value;
      list.append(option);
    }
    form.append(list);
    input.setAttribute('list', list.id);
    input.setAttribute('autocomplete', 'off');

    input.addEventListener('input', () => {
      const typed = input.value.trim().toLowerCase();
      const known = places.find((place) => (place[lang] || '').toLowerCase() === typed);
      inputs.forEach((other, otherLang) => {
        if (other === input) return;
        // On ne remplace jamais un texte saisi à la main, seulement un vide ou un remplissage automatique.
        if (other.value !== '' && other.value !== other.dataset.filled) return;
        const value = (known && known[otherLang]) || '';
        other.value = value;
        other.dataset.filled = value;
        other.dispatchEvent(new Event('change', { bubbles: true }));
      });
    });
  });
}
