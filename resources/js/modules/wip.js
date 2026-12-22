// Annonce « site en construction » : montrée une fois par visite (onglet).
// sessionStorage n'est ni un cookie ni un traceur : rien n'est envoyé au serveur.
export function initWip(dialog) {
  if (!dialog?.showModal) return;
  try {
    if (sessionStorage.getItem('wip')) return;
  } catch { /* stockage bloqué : l'annonce s'affiche à chaque page */ }

  dialog.addEventListener('close', () => {
    try { sessionStorage.setItem('wip', '1'); } catch { /* voir plus haut */ }
  }, { once: true });
  dialog.showModal();
}
