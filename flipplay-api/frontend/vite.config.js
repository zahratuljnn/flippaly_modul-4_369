// [MODUL 6] Konfigurasi Vite: port dikunci 5173 supaya cocok dengan CORS di backend
import { resolve } from 'node:path';
import { defineConfig } from 'vite';

export default defineConfig({
  server: { port: 5173, strictPort: true },
  preview: { port: 5173, strictPort: true },
  build: {
    rollupOptions: {
      // Semua halaman harus didaftarkan, kalau tidak hanya index.html yang ikut ter-build
      input: {
        index: resolve(import.meta.dirname, 'index.html'),
        login: resolve(import.meta.dirname, 'login.html'),
        register: resolve(import.meta.dirname, 'register.html'),
        studio: resolve(import.meta.dirname, 'studio.html'),
      },
    },
  },
});
