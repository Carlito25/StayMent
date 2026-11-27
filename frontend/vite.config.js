import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import ui from '@nuxt/ui/vite'

export default defineConfig({
  plugins: [vue(), ui({ ui: { colors: { primary: 'teal', neutral: 'stone' } } })],
  server: {
    // In dev, point at the dockerised stack: docker compose up, then npm run dev
    proxy: { '/api': 'http://localhost:8080' },
  },
})
