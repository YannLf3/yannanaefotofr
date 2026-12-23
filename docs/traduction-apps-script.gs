// Service de traduction du back office : à coller dans un projet https://script.google.com,
// puis à déployer en « Application Web » (voir docs/DEPLOIEMENT.md).
// Remplacer la clé ci-dessous DANS GOOGLE uniquement : ne jamais la commiter.
const KEY = 'COLLEZ_ICI_VOTRE_CLE';

function doPost(e) {
  try {
    const data = JSON.parse(e.postData.contents);
    // Une clé courte ou non remplacée refuse tout : le service n'est jamais ouvert.
    if (KEY.length < 32 || data.key !== KEY) return reply({ error: 'forbidden' });

    const translations = {};
    data.to.forEach((lang) => {
      translations[lang] = data.texts.map((text) => LanguageApp.translate(text, data.from, lang, { contentType: 'html' }));
    });
    return reply({ translations: translations });
  } catch (error) {
    console.error(error);
    return reply({ error: /too many times|quota/i.test(String(error)) ? 'quota' : 'failed' });
  }
}

function reply(data) {
  return ContentService.createTextOutput(JSON.stringify(data)).setMimeType(ContentService.MimeType.JSON);
}
