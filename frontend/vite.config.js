import { defineConfig, loadEnv } from 'vite';
import vue from '@vitejs/plugin-vue';
import tailwindcss from '@tailwindcss/vite';
import { fileURLToPath, URL } from 'node:url';

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '');
  const proxyOptions = {
    target: env.VITE_PROXY_TARGET || 'http://medspoint-api.test',
    changeOrigin: true,
  };

  return {
    plugins: [vue(), tailwindcss()],
    resolve: {
      alias: {
        '@': fileURLToPath(new URL('./src', import.meta.url)),
      },
    },
    server: {
      // AMS uses 5173, so both projects can run at the same time.
      port: 5174,
      strictPort: true,
      proxy: {
        '/api': proxyOptions,
        '/sanctum': proxyOptions,
        '/storage': proxyOptions,
      },
    },
  };
});
