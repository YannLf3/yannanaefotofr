// WebMCP : outils proposés aux agents IA intégrés au navigateur. Lecture et navigation
// uniquement. Sans API modelContext (la plupart des navigateurs), rien ne se passe.
export function initWebMcp() {
  const context = document.modelContext ?? navigator.modelContext;
  if (!context?.registerTool) return;

  const pages = ['about', 'gallery', 'projects', 'blog', 'contact'];
  const links = [...document.querySelectorAll('.site-footer__nav a')].slice(0, pages.length);
  const tools = [
    {
      name: 'get_site_overview',
      description: 'Returns who runs this photography site, its main pages, projects, articles and contact.',
      inputSchema: { type: 'object', properties: {} },
      annotations: { readOnlyHint: true },
      execute: async () => ({ content: [{ type: 'text', text: await (await fetch('/llms.txt')).text() }] }),
    },
    {
      name: 'open_page',
      description: 'Opens one of the main pages of this site.',
      inputSchema: { type: 'object', properties: { page: { type: 'string', enum: pages } }, required: ['page'] },
      execute: async ({ page }) => {
        const link = links[pages.indexOf(page)];
        if (link) window.location.assign(link.href);
        return { content: [{ type: 'text', text: link ? `Opening ${link.href}` : 'Unknown page' }] };
      },
    },
  ];
  for (const tool of tools) {
    try {
      // Selon les versions, registerTool renvoie une promesse ou rien.
      Promise.resolve(context.registerTool(tool)).catch(() => {});
    } catch {
      // Implémentation différente : le site reste utilisable sans l'outil.
    }
  }
}
