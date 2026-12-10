import { defineConfig } from 'vite';

// Vite ne sert qu'à compiler les assets : le HTML est rendu par PHP.
// - En dev (`npm run dev`), PHP charge les modules depuis http://localhost:5173
//   (variable VITE_DEV_SERVER dans config/.env).
// - En build, tout part dans public/build/ avec un manifest.json que le helper
//   PHP App\Core\Vite lit pour écrire les balises <script>/<link> avec hash.
export default defineConfig(({ command }) => ({
  base: command === 'build' ? '/build/' : '/',
  publicDir: false, // public/ est le document root PHP, pas un dossier Vite
  build: {
    outDir: 'public/build',
    emptyOutDir: true,
    manifest: true,
    assetsInlineLimit: 0, // polices toujours en fichiers (préchargeables)
    rollupOptions: {
      input: [
        'resources/css/front.css', // CSS séparé : la page est stylée même sans JS
        'resources/js/front.js',
        'resources/css/admin.css', // back office
        'resources/js/admin.js',
      ],
    },
  },
  // three n'est pas pré-bundlé en dev : DRACOLoader trouve son décodeur avec un chemin
  // relatif à son propre fichier (new URL('../libs/draco/…', import.meta.url)). Pré-bundlé
  // dans node_modules/.vite/deps, ce chemin ne pointe plus sur rien.
  optimizeDeps: {
    exclude: ['three'],
  },
  server: {
    port: 5173,
    strictPort: true,
    origin: 'http://localhost:5173',
    cors: { origin: 'http://localhost:8000' },
  },
}));
