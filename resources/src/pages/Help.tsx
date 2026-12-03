import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@mazewordpress/ui/card"
import { PageHeader, PageHeaderDescription, PageHeaderHeading, PageHeaderTitle } from "@mazewordpress/ui/page-header"
import { bootProps } from "../lib/api"
import { __ } from "../lib/i18n"

export function HelpPage() {
  const params: [string, string][] = [
    ["categories, tags, brands", __("Product categories, tags and brands, by slug, comma-separated", "maze-product-filters")],
    ["filter_<attribute>", __("Attribute values, such as filter_color=red,blue", "maze-product-filters")],
    ["query_type_<attribute>", __("or / and between an attribute’s values", "maze-product-filters")],
    ["min_price, max_price", __("Price range", "maze-product-filters")],
    ["filter_stock_status", __("instock, onbackorder, outofstock", "maze-product-filters")],
    ["rating_filter", __("Star ratings, such as 4,5", "maze-product-filters")],
    ["mpf_q", __("Search words (name, description, SKU, barcode)", "maze-product-filters")],
    ["mpf_sale", __("1 for products on sale", "maze-product-filters")],
  ]
  return (
    <>
      <PageHeader>
        <PageHeaderHeading>
          <PageHeaderTitle>{__("Help", "maze-product-filters")}</PageHeaderTitle>
          <PageHeaderDescription>{__("How the filters work and where to place them.", "maze-product-filters")}</PageHeaderDescription>
        </PageHeaderHeading>
      </PageHeader>
      <div className="grid gap-4 lg:grid-cols-2">
        <Card radius="md">
          <CardHeader>
            <CardTitle>{__("Where filters show", "maze-product-filters")}</CardTitle>
          </CardHeader>
          <CardContent className="flex flex-col gap-2 text-sm">
            <p>{__("On the shop page, product category, tag, brand and attribute pages, and product search results.", "maze-product-filters")}</p>
            <p>{__("Classic themes: add the block or shortcode to the shop sidebar, or turn on “Show automatically”.", "maze-product-filters")}</p>
            <p>{__("Block themes: add the block to the Product Catalog and category templates. The Product Collection block must use the page’s own products (“Sync with current query”).", "maze-product-filters")}</p>
            <p>
              {__("Block:", "maze-product-filters")} <code>{bootProps().block}</code> · {__("Shortcode:", "maze-product-filters")} <code>[{bootProps().shortcode}]</code>
            </p>
          </CardContent>
        </Card>
        <Card radius="md">
          <CardHeader>
            <CardTitle>{__("Filter addresses", "maze-product-filters")}</CardTitle>
            <CardDescription>{__("Each filtered page has its own address, so shoppers can share it, bookmark it and use Back. These are WooCommerce’s own parameters, so WooCommerce’s filter blocks read the same address.", "maze-product-filters")}</CardDescription>
          </CardHeader>
          <CardContent>
            <dl className="grid gap-x-4 gap-y-1.5 text-sm sm:grid-cols-[auto_1fr]">
              {params.map(([name, text]) => (
                <div key={name} className="contents">
                  <dt>
                    <code>{name}</code>
                  </dt>
                  <dd className="text-muted-foreground">{text}</dd>
                </div>
              ))}
            </dl>
          </CardContent>
        </Card>
        <Card radius="md">
          <CardHeader>
            <CardTitle>{__("Counts", "maze-product-filters")}</CardTitle>
          </CardHeader>
          <CardContent className="flex flex-col gap-2 text-sm">
            <p>{__("Counts come from WooCommerce’s own engine and are exact. For a filter where any value may match, each count says how many products you get by adding that value.", "maze-product-filters")}</p>
            <p>{__("If sold-out sizes still match, turn on the attributes lookup table (see Health).", "maze-product-filters")}</p>
          </CardContent>
        </Card>
        <Card radius="md">
          <CardHeader>
            <CardTitle>{__("Privacy", "maze-product-filters")}</CardTitle>
          </CardHeader>
          <CardContent className="text-sm">
            <p>{__("The plugin stores nothing about shoppers and makes no calls to other services. Filters and search words are part of the page address.", "maze-product-filters")}</p>
          </CardContent>
        </Card>
      </div>
    </>
  )
}
