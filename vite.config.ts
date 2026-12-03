import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'
import { existsSync } from 'node:fs'
import { resolve } from 'node:path'
import { fileURLToPath } from 'node:url'
import { mazeHotFile } from './resources/vite/maze-hot-file.js'

const pluginDirectory = fileURLToPath(new URL('.', import.meta.url))
const resourcesDirectory = resolve(pluginDirectory, 'resources')

/*
 * The initial 1.0.0 review package carries MazeUI's source in resources/dev_frontend/mazeui (ADR 003) and no
 * @mazewordpress/ui package, so anyone can rebuild public/build/ from public npm packages alone. When that snapshot is
 * present, imports of the package resolve to it; during development the npm package is used.
 */
const mazeuiSource = resolve(pluginDirectory, 'resources/dev_frontend/mazeui')
const mazeuiAliases = existsSync(resolve(mazeuiSource, 'src'))
    ? [
          { find: /^@mazewordpress\/ui\/theme\.css$/, replacement: resolve(mazeuiSource, 'theme.css') },
          { find: /^@mazewordpress\/ui\/provider$/, replacement: resolve(mazeuiSource, 'src/provider.tsx') },
          { find: /^@mazewordpress\/ui\/utils$/, replacement: resolve(mazeuiSource, 'src/lib/utils.ts') },
          { find: /^@mazewordpress\/ui\/(.+)$/, replacement: resolve(mazeuiSource, 'src/components/$1') },
          { find: /^@\//, replacement: resolve(mazeuiSource, 'src') + '/' },
      ]
    : []

export default defineConfig({
    plugins: [react(), tailwindcss(), mazeHotFile({ hotFile: resolve(pluginDirectory, 'public/hot') })],
    root: resourcesDirectory,
    base: './',
    resolve: { alias: mazeuiAliases },
    build: {
        outDir: resolve(pluginDirectory, 'public/build'),
        emptyOutDir: true,
        // At the top of public/build: a hidden .vite/ folder is flagged by Plugin Check.
        manifest: 'manifest.json',
        rollupOptions: {
            input: resolve(resourcesDirectory, 'src/main.tsx'),
            output: {
                entryFileNames: 'assets/[name]-[hash].js',
                chunkFileNames: 'assets/[name]-[hash].js',
                assetFileNames: 'assets/[name]-[hash].[ext]',
            },
        },
        sourcemap: false,
    },
    server: {
        host: '127.0.0.1',
        origin: 'http://127.0.0.1:5173',
        port: 5173,
        strictPort: true,
        cors: true,
    },
})
