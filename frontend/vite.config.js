import vue from '@vitejs/plugin-vue'
import { defineConfig, loadEnv } from 'vite'

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')

  return {
    devtools: {
      apply: 'serve',
    },
    plugins: [vue()],
    server: {
      proxy: {
        '/api': {
          target: env.VITE_API_PROXY_TARGET
            || 'http://GestionEmpresarial_de_Contabilidad.test',
          changeOrigin: true,
          rewrite: (path) => path.replace(/^\/api(?=\/|$)/, '/backend/public/api'),
        },
      },
    },
  }
})
