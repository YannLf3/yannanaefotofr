// Point focal d'une photo (admin/photos/edit.php).
//
// Sans script, les deux champs « Horizontal / Vertical (%) » suffisent.
// Avec lui, un repère s'affiche sur l'aperçu : un clic sur la photo le déplace et
// remplit les deux champs ; modifier un champ déplace le repère.
export function initFocalPicker(figure) {
  const img = figure.querySelector('img');
  const inputX = document.querySelector('[data-focal-x]');
  const inputY = document.querySelector('[data-focal-y]');
  if (!img || !inputX || !inputY) return;

  const marker = document.createElement('span');
  marker.className = 'focal__marker';
  marker.setAttribute('aria-hidden', 'true');
  figure.append(marker);
  figure.setAttribute('data-focal-ready', '');

  const clamp = (value) => Math.min(100, Math.max(0, Math.round(Number(value) || 0)));

  function place() {
    // Positions relatives à l'image (la légende sous l'image ne compte pas)
    marker.style.left = `${img.offsetLeft + (img.offsetWidth * clamp(inputX.value)) / 100}px`;
    marker.style.top = `${img.offsetTop + (img.offsetHeight * clamp(inputY.value)) / 100}px`;
  }

  img.addEventListener('click', (event) => {
    const rect = img.getBoundingClientRect();
    inputX.value = clamp(((event.clientX - rect.left) / rect.width) * 100);
    inputY.value = clamp(((event.clientY - rect.top) / rect.height) * 100);
    place();
  });
  inputX.addEventListener('input', place);
  inputY.addEventListener('input', place);
  new ResizeObserver(place).observe(img);
  if (img.complete) place(); else img.addEventListener('load', place);
}
