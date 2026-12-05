import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

// Em desenvolvimento (npm run dev), a API é a do docker compose.
const api = process.env.API_URL || 'http://localhost:8080';

export default defineConfig({
    plugins: [react()],
    // Nada de arquivos embutidos como data:, o que permite uma política de segurança (CSP) restrita.
    build: { assetsInlineLimit: 0 },
    // changeOrigin: false mantém o Host original, que a API compara com o Origin.
    server: { proxy: { '/api': { target: api, changeOrigin: false }, '/uploads': { target: api, changeOrigin: false } } },
});
