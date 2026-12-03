# Building Maze Product Filters

The plugin ships compiled assets in `public/`. Their readable source is in `resources/`:

| Source | Output | What it is |
| --- | --- | --- |
| `resources/src/` | `public/build/` | The admin app (React 19, Tailwind CSS 4, MazeUI) |
| `resources/storefront/` | `public/storefront/` | The storefront panel script (plain TypeScript, no framework) and its styles |
| `blocks/filters/editor.js` | (itself) | The block's editor script, plain JavaScript on WordPress's block editor; no build step |

MazeUI (`@mazewordpress/ui`) is a private package. In the development checkout it is installed from GitHub Packages. The initial 1.0.0 review package also includes MazeUI's source in `resources/dev_frontend/mazeui/`, so that package builds from public npm packages alone.

## Build

```sh
pnpm install          # Node 22.12 or later, pnpm 10.28.2
pnpm build            # type check, admin app, storefront script
```

## Check

```sh
composer install
composer test         # framework copy check and Pest (unit, conformance, architecture)
pnpm test             # Vitest: the storefront URL codec against the same cases as PHP
pnpm i18n:check       # the MazeUI string file and the JavaScript string catalogue are current
wp eval-file tests/Integration/run.php --user=1 --path=/path/to/site   # the WooCommerce lifecycle on a real site
WP_PATH=/path/to/site node tests/Browser/journey.mjs                   # the merchant and shopper journey in a browser
pnpm budget           # bundle size budgets
```

The framework copy is `vendor/Illuminate/MazeWP/`, a namespaced copy of Illuminate MazeMVC 0.8.0 made by `composer mazemvc:sync`. Do not edit it by hand. The package carries the same copy under `lib/Illuminate/MazeWP/`.

## Packages

```sh
pnpm build:zip                # release package: builds/maze-product-filters-<version>.zip
pnpm build:zip:first-review   # initial 1.0.0 review package, with the readable source
pnpm release:check            # every local gate, then the release package in a new builds/release-candidate-* folder
pnpm release:check:first-review
```

`bin/build-zip.sh` documents both packages. The release package contains no UI source and no build setup. The first-review package adds the source, the lockfile and the build setup, and its readme gets a "Source code and build" section. Each package writes a build-info file next to its zip, with the package mode, the source commit and the SHA-256.
