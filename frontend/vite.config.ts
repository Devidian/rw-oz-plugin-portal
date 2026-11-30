import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

export default defineConfig({
  plugins: [vue()],
  server: {
    proxy: {
      '/php': {
        target: process.env.PORTAL_PHP_PROXY || 'http://127.0.0.1:8081',
        changeOrigin: true,
      },
    },
  },
})
