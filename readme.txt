=== Maze Product Filters for WooCommerce ===
Contributors: mazewp
Tags: woocommerce, product filter, ajax filter, product search, swatches
Requires at least: 6.8
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Fast, accessible product filters and SKU search for WooCommerce shops, on WooCommerce's own product query.

== Description ==

Maze Product Filters helps shoppers narrow your catalogue: categories, tags, brands, attributes with colour swatches, a price slider, stock, rating, on sale, and a search box that also finds SKUs and barcodes. Results update without a page reload, and every filtered page has its own address that shoppers can share, bookmark and reach with the Back button.

**WooCommerce does the filtering.** The panel writes WooCommerce's own filter parameters (`filter_color`, `categories`, `min_price` …) and WooCommerce's main product query applies them, with the same visibility, stock and pagination rules as the rest of your shop. WooCommerce's own filter blocks read the same address, so the two agree.

**Honest counts.** Each value shows how many products it gives, counted by WooCommerce's own engine. Where any value may match, the count says how many products adding that value would give. On very large shops counts switch off automatically rather than slow pages down.

**Presets for each part of the shop.** Build a set of filters once and choose where it shows: the shop page, chosen categories (and the categories inside them), tags, brands, attribute pages and product search results. A different preset can serve each category.

**Filters and displays.**

* Categories (as a nested tree), tags, brands and any public product taxonomy.
* Global attributes as checkboxes, buttons, colour swatches, radio buttons or a dropdown, with "any of" or "all of" between values.
* Price as a two-handle slider with number boxes.
* Availability (in stock, on backorder, out of stock when the shop shows it).
* Rating (stars) and on sale.
* Search by name, description, SKU (including each variation's SKU) and GTIN, UPC, EAN or ISBN.

**Built for every shopper.** The panel is a plain form that works without JavaScript. With JavaScript, results update in place, focus stays where it was, and the new number of products is announced to screen readers. On phones the filters open in a drawer with an Apply button.

**Safe for search engines.** Filtered pages ask search engines not to index them and point to the unfiltered page, so thousands of combinations never compete with your real category pages. Yoast SEO and Rank Math get the same answer.

**Works where WooCommerce works.**

* Classic themes (WooCommerce's shop and archive templates) and block themes (the Product Collection block that shows the page's own products).
* A block, a shortcode, or automatic placement above the products.
* High-performance order storage (HPOS) and the Cart and Checkout blocks (the plugin touches neither orders nor checkout).

**A clear workspace.** Presets, swatches, search, settings and a Health screen that explains WooCommerce settings that change filtering, with a link to each one. Preview a draft preset on your real shop before publishing; only you see it.

== Installation ==

1. Install and activate WooCommerce.
2. Install Maze Product Filters from Plugins › Add New, or upload the zip, then activate it.
3. Open **Product Filters** in the admin menu. A first preset is waiting: choose "Suggest a preset" or open it, choose where it shows, and publish.
4. Classic themes: add the "Product Filters (Maze)" block to the shop sidebar, use `[maze_product_filters]`, or turn on "Show automatically". Block themes: add the block to the Product Catalog template beside the products.

== Frequently Asked Questions ==

= Where do filters show? =

On the shop page, product category, tag, brand and attribute pages, and product search results. In block themes, the Product Collection block must use the page's own products ("Sync with current query"), which is how WooCommerce's templates come.

= Sold-out sizes still match. Why? =

Turn on "Use the product attributes lookup table for catalog filtering" in WooCommerce › Settings › Products › Advanced. WooCommerce then filters variable products by each variation's stock. The Health screen tells you when it is off.

= Why do counts not show? =

Counts switch off automatically above 5,000 published products (change this in Settings). On product search results they show when "Use for product search" is on, so that the counts and the results use the same search.

= Does it slow my shop down? =

Without counts, it adds at most a few small queries to a catalogue page; the storefront script is about 5 KB and the styles about 3 KB (compressed), loaded only where a panel shows. Counts use WooCommerce's own counting and are cached until products, prices, stock or terms change.

= Can I change how the panel looks? =

It inherits your theme's font and colours. Copy any file from `templates/maze-product-filters/` to `yourtheme/maze-product-filters/` to change its markup, and adjust the `--mpf-*` CSS custom properties.

= Is my data sent anywhere? =

The plugin makes no calls to other services. The Health screen's placement check requests your own shop page from your own server, to confirm that the filters and the panel appear there.

== Privacy ==

Maze Product Filters stores nothing about shoppers and sends nothing to other services. The filters and search words a shopper chooses are part of the page address (URL), so like any page address they may appear in your web server's access logs. The plugin suggests a paragraph for your privacy policy under Settings › Privacy.

== Uninstall ==

Deleting the plugin keeps your presets, settings and swatches, in case you reinstall it. To remove them, turn on "Remove all data when the plugin is deleted" in Product Filters › Settings before deleting. Products and WooCommerce settings are never touched.

== Source code and build ==

This initial 1.0.0 review package includes the human-readable admin source, the storefront source and the MazeUI source that the admin app builds against. The corresponding source and build setup are also available at [Maze Product Filters source](https://github.com/mazewp/maze-product-filters).

* `public/build/` (admin app) is built from `resources/src/` and `resources/dev_frontend/mazeui/src/`. MazeUI is MIT licensed: see `resources/dev_frontend/mazeui/LICENSE` and `resources/dev_frontend/mazeui/NOTICE`.
* `public/storefront/panel.js` is built from `resources/storefront/panel.ts` and its imports in `resources/storefront/`.
* `public/storefront/panel.css` is built from `resources/storefront/panel.css`.
* `lib/Illuminate/MazeWP/` is the MazeMVC PHP framework, licensed MIT (`lib/Illuminate/MazeWP/LICENSE`). It is PHP and needs no build.

Requirements: Node.js 22.12 or later and pnpm 10.28.2.

To rebuild, from the plugin folder:

1. `pnpm install --frozen-lockfile`
2. `pnpm build`

`pnpm build` checks the types and writes both `public/build/` and `public/storefront/`. `package.json` and `pnpm-lock.yaml` pin every dependency and take MazeUI from `resources/dev_frontend/mazeui/`.

== Screenshots ==

1. Filters above the products in a block theme, with colour swatches and counts.
2. The mobile drawer with an Apply button.
3. The preset editor: filters in panel order and their settings.
4. Placement: the pages a preset shows on, with block and shortcode.
5. Swatches for a colour attribute.
6. The Health screen.

== Changelog ==

= 1.0.0 =
* Added: product filters for categories, tags, brands and any public product taxonomy, shown as a nested category tree.
* Added: attribute filters as checkboxes, buttons, colour swatches, radio buttons or a dropdown, with "any of" or "all of" between values.
* Added: a price slider, and filters for availability, rating and on sale.
* Added: search by name, description, SKU and GTIN, UPC, EAN or ISBN.
* Added: presets placed on the shop, categories, tags, brands, attribute pages and search results, by block, shortcode or automatic placement.
* Added: honest counts from WooCommerce's own engine, a Health screen, and filtered pages marked not to be indexed by search engines.
