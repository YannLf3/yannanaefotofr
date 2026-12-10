// Compte un clic sur « Soutenir sur Patreon » sans retarder la navigation.
//
// navigator.sendBeacon envoie la requête en arrière-plan, même si l'onglet change de
// page : le lien part tout de suite vers Patreon. Aucun cookie, aucun identifiant :
// on transmet seulement la page et la langue. Le serveur ignore DNT / GPC, les robots
// et les autres sites ; on évite quand même l'envoi si le visiteur a demandé DNT.
export function initDonateBeacon(links) {
  if (!('sendBeacon' in navigator)) return;
  if (navigator.doNotTrack === '1' || navigator.globalPrivacyControl === true) return;

  for (const link of links) {
    link.addEventListener('click', () => {
      const payload = JSON.stringify({ path: location.pathname, lang: document.documentElement.lang });
      // text/plain : requête « simple », pas de pré-vérification CORS
      navigator.sendBeacon('/api/beacon/donate', new Blob([payload], { type: 'text/plain' }));
    });
  }
}
