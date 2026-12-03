import { defineConfig } from 'vite'
import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'
import { fileURLToPath } from 'node:url'

/*
 * The storefront panel script: plain TypeScript, no framework (RM 13.2), one file with a stable name so PHP can enqueue it
 * with the plugin version as its cache key. Its styles are copied beside it.
 */
const root = fileURLToPath(new URL('.', import.meta.url))

export default defineConfig({
    publicDir: false,
    build: {
        outDir: resolve(root, 'public/storefront'),
        emptyOutDir: true,
        sourcemap: false,
        target: 'es2019',
        lib: {
            entry: resolve(root, 'resources/storefront/panel.ts'),
            name: 'mazewpMpfPanel',
            formats: ['iife'],
            fileName: () => 'panel.js',
        },
        rollupOptions: {
            output: { assetFileNames: 'panel.[ext]' },
        },
    },
    plugins: [
        {
            name: 'copy-panel-css',
            generateBundle() {
                this.emitFile({ type: 'asset', fileName: 'panel.css', source: readFileSync(resolve(root, 'resources/storefront/panel.css'), 'utf8') })
            },
        },
    ],
})
