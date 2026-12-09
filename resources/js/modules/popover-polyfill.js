// L'API Popover est « Baseline nouvellement disponible » (janv. 2025).
// Pour les navigateurs plus anciens, on charge le polyfill — et SEULEMENT pour eux :
// les navigateurs récents ne téléchargent pas ce code (import dynamique = fichier séparé).
export async function loadPopoverPolyfill() {
  if (!Object.hasOwn(HTMLElement.prototype, 'popover')) {
    await import('@oddbird/popover-polyfill');
  }
}
