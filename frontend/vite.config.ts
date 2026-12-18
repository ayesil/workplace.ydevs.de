import { fileURLToPath } from 'node:url';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import { defineConfig } from 'vite';

// The build goes to ../public/app and is served by Symfony (SpaController).
export default defineConfig({
  base: '/app/',
  plugins: [react(), tailwindcss()],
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
