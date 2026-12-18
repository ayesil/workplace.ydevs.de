import { fileURLToPath } from 'node:url';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import { defineConfig, type Plugin } from 'vite';

/**
 * Preloads the Latin Inter file, which every page needs before the first
 * text paint (S02-F04). The file name has a content hash, so the link is
 * added after the build has named the asset.
 */
function preloadFont(): Plugin {
  return {
    name: 'workplace-preload-font',
    apply: 'build',
    transformIndexHtml(_html, context) {
      const asset = Object.values(context.bundle ?? {}).find((file) =>
        /inter-latin-opsz-normal-[\w-]+\.woff2$/.test(file.fileName),
      );
      if (asset === undefined) {
        throw new Error('The Inter Latin font is missing from the build.');
      }

      return [
        {
          tag: 'link',
          attrs: {
            rel: 'preload',
            href: `/app/${asset.fileName}`,
            as: 'font',
            type: 'font/woff2',
            crossorigin: '',
          },
          injectTo: 'head',
        },
      ];
    },
  };
}

// The build goes to ../public/app and is served by Symfony (SpaController).
export default defineConfig({
  base: '/app/',
  plugins: [react(), tailwindcss(), preloadFont()],
  resolve: {
    alias: { '@': fileURLToPath(new URL('./src', import.meta.url)) },
  },
  build: {
    outDir: '../public/app',
    emptyOutDir: true,
    manifest: true,
    sourcemap: false,
    target: 'es2023',
  },
  server: {
    host: '0.0.0.0',
    port: 5173,
    strictPort: true,
    origin: 'https://workplace.ddev.site:5173',
    cors: { origin: 'https://workplace.ddev.site' },
    proxy: {
      '/api': 'http://localhost',
      '/health': 'http://localhost',
    },
  },
});
