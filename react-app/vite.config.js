import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

// https://vite.dev/config/
export default defineConfig({
  plugins: [react()],
  // Use default root on Vercel unless you explicitly deploy under a sub-path.
  base: process.env.VITE_BASE_PATH || '/',
})
