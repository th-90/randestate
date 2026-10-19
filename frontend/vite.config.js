import { rmSync } from 'node:fs';
import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';

// Dev proxy keeps the API same-origin, so the browser reads Retry-After on 429s
// and no CORS configuration is needed while deployment topology is undecided.
// Point VITE_LARAVEL_ORIGIN elsewhere by editing the target below.
const LARAVEL_ORIGIN = 'http://127.0.0.1:8000';

/** D3 = demo-only (audits/2026-10-15-data-engineer-demo-images.md): production
 *  artifacts must not ship the 144 demo fixtures (~1 MB, fake listings).
 *  Demo/staging builds keep them (the default); a production deploy sets
 *  EXCLUDE_DEMO_IMAGES=1. Must ship together with the rule that production
 *  never runs PropertySeeder, or seeded rows render broken images. */
function excludeDemoImages() {
  return {
    name: 'exclude-demo-images',
    closeBundle() {
      if (process.env.EXCLUDE_DEMO_IMAGES) {
        rmSync('dist/properties', { recursive: true, force: true });
      }
    },
  };
}

export default defineConfig({
  plugins: [react(), tailwindcss(), excludeDemoImages()],
  server: {
    port: 5173,
    proxy: {
      '/api': { target: LARAVEL_ORIGIN, changeOrigin: true },
      '/storage': { target: LARAVEL_ORIGIN, changeOrigin: true },
      '/up': { target: LARAVEL_ORIGIN, changeOrigin: true },
    },
  },
  build: {
    outDir: 'dist',
    // No sourcemaps in shipped bundles: the original TS is recoverable from
    // them (audit finding #10). Dev server sourcemaps are unaffected.
    sourcemap: false,
    // Every browser this site targets supports modulepreload natively; the
    // polyfill is dead weight in the entry chunk.
    modulePreload: { polyfill: false },
  },
});